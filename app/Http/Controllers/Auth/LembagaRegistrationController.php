<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Berita;
use App\Models\Sekolah;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class LembagaRegistrationController extends Controller
{
    /**
     * Tampilkan halaman pendaftaran lembaga baru.
     */
    public function create(): View
    {
        $googlePending = session('google_pending', []);

        $beritas = collect();
        if (Schema::hasTable('beritas')) {
            $query = Berita::query();

            if (Schema::hasColumn('beritas', 'is_published')) {
                $query->where('is_published', true);
            }

            $beritas = $query->orderByDesc('created_at')
                ->take(5)
                ->get();
        }

        return view('auth.register-lembaga', [
            'googlePending' => is_array($googlePending) ? $googlePending : [],
            'beritas'       => $beritas,
        ]);
    }

    /**
     * Proses pendaftaran lembaga & pembuatan akun Admin / Kepala Sekolah.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            // Data Lembaga / Sekolah
            'npsn'           => ['required', 'numeric', 'digits_between:6,12', 'unique:sekolahs,npsn'],
            'nama_sekolah'   => ['required', 'string', 'max:255'],
            'jenjang'        => ['required', 'in:PAUD,TK,SD,SMP,SMA,SMK'],
            'status'         => ['required', 'in:Negeri,Swasta'],
            'alamat'         => ['required', 'string', 'max:500'],
            'kecamatan'      => ['nullable', 'string', 'max:100'],
            'kabupaten_kota' => ['nullable', 'string', 'max:100'],
            'provinsi'       => ['nullable', 'string', 'max:100'],
            'telepon'        => ['nullable', 'string', 'max:25'],
            'email_sekolah'  => ['nullable', 'email', 'max:255'],

            // Data Akun Penanggung Jawab (Admin / Kepala Sekolah)
            'role'           => ['required', 'in:kepsek,admin_sekolah'],
            'name'           => ['required', 'string', 'max:255'],
            'nip'            => ['nullable', 'string', 'max:50'],
            'email'          => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'password'       => ['required', 'confirmed', Rules\Password::min(8)],
        ], [
            'npsn.required'          => 'NPSN lembaga wajib diisi.',
            'npsn.numeric'           => 'NPSN harus berupa angka.',
            'npsn.digits_between'    => 'NPSN terdiri dari 6 sampai 12 digit angka.',
            'npsn.unique'            => 'NPSN ini sudah terdaftar di sistem. Silakan login atau hubungi SuperAdmin.',
            'nama_sekolah.required'  => 'Nama lembaga / sekolah wajib diisi.',
            'jenjang.required'       => 'Pilih jenjang lembaga.',
            'jenjang.in'             => 'Jenjang lembaga tidak valid.',
            'status.required'        => 'Pilih status lembaga (Negeri/Swasta).',
            'status.in'              => 'Status lembaga tidak valid.',
            'alamat.required'        => 'Alamat lembaga wajib diisi.',
            'email_sekolah.email'    => 'Format email resmi lembaga tidak valid.',
            'role.required'          => 'Pilih peran akun.',
            'role.in'                => 'Peran akun tidak valid.',
            'name.required'          => 'Nama lengkap penanggung jawab wajib diisi.',
            'email.required'         => 'Email akun (disarankan email Google) wajib diisi.',
            'email.email'            => 'Format email akun tidak valid.',
            'email.unique'           => 'Email ini sudah terdaftar. Silakan langsung login.',
            'password.required'      => 'Kata sandi wajib diisi.',
            'password.min'           => 'Kata sandi minimal 8 karakter.',
            'password.confirmed'     => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $googlePending = session('google_pending', []);
        $pendingEmail = strtolower(trim((string) ($googlePending['email'] ?? '')));
        $email = strtolower(trim($validated['email']));
        $isGoogleLinked = $pendingEmail !== '' && $pendingEmail === $email;

        $user = DB::transaction(function () use ($validated, $email, $isGoogleLinked, $googlePending) {
            $sekolahPayload = [
                'npsn'           => $validated['npsn'],
                'nama_sekolah'   => $validated['nama_sekolah'],
                'jenjang'        => $validated['jenjang'],
                'status'         => $validated['status'],
                'alamat'         => $validated['alamat'],
                'kecamatan'      => $validated['kecamatan'] ?? null,
                'kabupaten_kota' => $validated['kabupaten_kota'] ?? null,
                'provinsi'       => $validated['provinsi'] ?? null,
                'telepon'        => $validated['telepon'] ?? null,
                'email'          => ($validated['email_sekolah'] ?? null) ?: $email,
                'nama_kepsek'    => $validated['role'] === 'kepsek' ? $validated['name'] : null,
                'nip_kepsek'     => $validated['role'] === 'kepsek' ? ($validated['nip'] ?? null) : null,
            ];

            if (Schema::hasTable('sekolahs')) {
                $sekolahPayload = collect($sekolahPayload)
                    ->filter(fn ($value, $column) => Schema::hasColumn('sekolahs', $column))
                    ->all();
            }

            $sekolah = Sekolah::create($sekolahPayload);

            $userPayload = [
                'sekolah_id'        => $sekolah->id,
                'name'              => $validated['name'],
                'nip'               => $validated['nip'] ?? null,
                'email'             => $email,
                'password'          => Hash::make($validated['password']),
                'role'              => $validated['role'],
                'wajib_ganti_sandi' => false,
            ];

            if ($isGoogleLinked) {
                if (Schema::hasColumn('users', 'google_id') && !empty($googlePending['google_id'])) {
                    $userPayload['google_id'] = $googlePending['google_id'];
                }
                if (Schema::hasColumn('users', 'avatar') && !empty($googlePending['avatar'])) {
                    $userPayload['avatar'] = $googlePending['avatar'];
                }
                if (Schema::hasColumn('users', 'email_verified_at')) {
                    $userPayload['email_verified_at'] = now();
                }
            }

            if (Schema::hasTable('users')) {
                $userPayload = collect($userPayload)
                    ->filter(fn ($value, $column) => Schema::hasColumn('users', $column))
                    ->all();
            }

            return User::create($userPayload);
        });

        session()->forget('google_pending');

        Auth::login($user, true);
        $request->session()->forget('url.intended');
        $request->session()->regenerate();

        session()->flash('login_success', true);
        session()->flash('user_name', $user->name);
        session()->flash(
            'success',
            "Pendaftaran lembaga {$validated['nama_sekolah']} berhasil! Selamat datang di Portal E-Learning."
        );

        return redirect()->route('admin.dashboard');
    }
}