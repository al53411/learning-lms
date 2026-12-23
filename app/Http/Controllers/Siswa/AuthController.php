<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\Siswa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function showLoginForm()
    {
        if (Auth::guard('siswa')->check()) {
            return redirect()->route('siswa.dashboard');
        }

        return view('siswa.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'nisn'     => 'required|string',
            'password' => 'required|string',
        ], [
            'nisn.required'     => 'NISN wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $nisn = trim($request->nisn);
        $passwordInput = trim($request->password);

        // 1. Cari data siswa berdasarkan NISN
        $siswa = Siswa::where('nisn',$nisn)
            ->orWhereRaw('TRIM(nisn) = ?', [$nisn])
            ->first();

        if (!$siswa) {
            return back()->withErrors([
                'login_error' => 'NISN tidak terdaftar dalam sistem!',
            ])->onlyInput('nisn');
        }

        // 2. Format password standar: NISN + '*'
        $nisnBersih = trim($siswa->nisn);
        $passwordStandar =$nisnBersih . '*';

        // 3. Validasi kecocokan password
        $isPasswordValid = (
            ($passwordInput ===$passwordStandar) ||
            ($passwordInput ===$nisnBersih) ||
            ($siswa->password && Hash::check($passwordInput,$siswa->password)) ||
            ($siswa->password && $passwordInput ===$siswa->password)
        );

        if (!$isPasswordValid) {
            return back()->withErrors([
                'login_error' => 'NISN atau Password salah!',
            ])->onlyInput('nisn');
        }

        // 4. Login-kan siswa menggunakan guard 'siswa' & regenerate session (tanpa blokir perangkat lain)
        Auth::guard('siswa')->login($siswa, true);
        $request->session()->regenerate();$request->session()->forget('url.intended');
        session()->flash('show_welcome_popup', true);

        // 5. Timpa session_token baru agar perangkat yang baru login langsung aktif (auto-takeover)
        if (Schema::hasColumn('siswas', 'session_token')) {
            $tokenSesi = Str::random(60);
            $request->session()->put('siswa_session_token',$tokenSesi);

            DB::table('siswas')
                ->where('id', $siswa->id)
                ->update([
                    'session_token' => $tokenSesi,
                    'updated_at'    => now(),
                ]);
        }

        $request->session()->save();

        return redirect()->route('siswa.dashboard');
    }

    public function logout(Request $request)
    {
        $siswa = Auth::guard('siswa')->user();

        if ($siswa && Schema::hasColumn('siswas', 'session_token')) {
            DB::table('siswas')
                ->where('id', $siswa->id)
                ->update([
                    'session_token'  => null,
                    'remember_token' => null,
                    'updated_at'     => now(),
                ]);
        }

        Auth::guard('siswa')->logout();

        $request->session()->invalidate();$request->session()->regenerateToken();

        return redirect()->route('siswa.login');
    }
}