<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'login'    => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'login.required'    => 'Email atau NIP wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $loginInput = trim($request->input('login'));
        $password   = $request->input('password');

        $user = null;

        if (str_contains($loginInput, '@')) {
            $user = User::with('guru')
                ->whereRaw('LOWER(email) = ?', [strtolower($loginInput)])
                ->first();
        } else {
            $user = User::with('guru')
                ->where(function ($query) use ($loginInput) {
                    $query->where('nip', $loginInput)
                        ->orWhereHas('guru', function ($guruQuery) use ($loginInput) {
                            $guruQuery->where('nip', $loginInput)->orWhere('nik', $loginInput);
                        });
                })
                ->first();

            if (!$user) {
                $user = User::with('guru')
                    ->where('email', 'LIKE', $loginInput . '@%')
                    ->first();
            }
        }

        if ($user && Hash::check($password, $user->password)) {
            $role = strtolower(trim((string) ($user->role ?? '')));

            if (
                Schema::hasColumn('users', 'is_active')
                && $user->is_active === false
                && !in_array($role, ['superadmin', 'super_admin'], true)
            ) {
                return back()->withErrors([
                    'login' => 'Akun Anda belum diaktifkan. Silakan tunggu konfirmasi dari Superadmin. Kami akan mengirimkan email pemberitahuan setelah akun Anda aktif.',
                ])->onlyInput('login');
            }

            Auth::login($user, $request->boolean('remember'));

            $request->session()->forget('url.intended');
            $request->session()->regenerate();

            session()->flash('login_success', true);
            session()->flash('user_name', $user->guru->nama_lengkap ?? $user->name ?? $user->nama ?? 'Pengguna');

            return match ($role) {
                'superadmin'                 => redirect('/superadmin/dashboard'),
                'admin', 'admin_sekolah',
                'kepsek', 'proktor'          => redirect('/admin/dashboard'),
                'guru'                       => redirect('/guru/dashboard'),
                default                      => redirect('/dashboard'),
            };
        }

        return back()->withErrors([
            'login' => 'NIP/Email atau kata sandi yang Anda masukkan salah.',
        ])->onlyInput('login');
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
