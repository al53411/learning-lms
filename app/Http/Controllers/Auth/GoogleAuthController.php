<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class GoogleAuthController extends Controller
{
    /**
     * Role yang diizinkan masuk melalui Google Login.
     */
    private const ALLOWED_ROLES = [
        'superadmin',
        'admin',
        'admin_sekolah',
        'kepsek',
        'proktor',
        'guru',
        'korektor',
    ];

    /**
     * Arahkan pengguna ke halaman otentikasi Google.
     */
    public function redirect(): RedirectResponse
    {
        $clientId = config('services.google.client_id');
        $clientSecret = config('services.google.client_secret');
        $redirectUri = $this->resolveRedirectUri();

        if (empty($clientId) || empty($clientSecret)) {
            return redirect()->route('login')->withErrors([
                'login' => 'Login menggunakan Google belum dikonfigurasi oleh administrator. Silakan isi GOOGLE_CLIENT_ID dan GOOGLE_CLIENT_SECRET pada file .env.',
            ]);
        }

        $state = Str::random(40);
        session()->put('google_oauth_state', $state);

        $query = http_build_query([
            'client_id' => $clientId,
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'prompt' => 'select_account',
            'access_type' => 'online',
        ]);

        return redirect()->away('https://accounts.google.com/o/oauth2/v2/auth?' . $query);
    }

    /**
     * Tangani callback OAuth 2.0 dari Google.
     */
    public function callback(Request $request): RedirectResponse
    {
        if ($request->filled('error')) {
            return redirect()->route('login')->withErrors([
                'login' => 'Login Google dibatalkan atau ditolak. Silakan coba kembali.',
            ]);
        }

        $expectedState = session()->pull('google_oauth_state');
        $incomingState = (string) $request->query('state', '');

        if (empty($expectedState) || !hash_equals($expectedState, $incomingState)) {
            return redirect()->route('login')->withErrors([
                'login' => 'Sesi login Google tidak valid atau telah berakhir. Silakan ulangi proses login.',
            ]);
        }

        $code = $request->query('code');
        if (empty($code)) {
            return redirect()->route('login')->withErrors([
                'login' => 'Kode otorisasi dari Google tidak ditemukan.',
            ]);
        }

        $tokenResponse = Http::asForm()->timeout(15)->post('https://oauth2.googleapis.com/token', [
            'code' => $code,
            'client_id' => config('services.google.client_id'),
            'client_secret' => config('services.google.client_secret'),
            'redirect_uri' => $this->resolveRedirectUri(),
            'grant_type' => 'authorization_code',
        ]);

        if (!$tokenResponse->successful() || empty($tokenResponse->json('access_token'))) {
            return redirect()->route('login')->withErrors([
                'login' => 'Gagal menukar kode autentikasi dengan Google. Pastikan konfigurasi OAuth sudah benar.',
            ]);
        }

        $profileResponse = Http::withToken($tokenResponse->json('access_token'))
            ->timeout(15)
            ->get('https://www.googleapis.com/oauth2/v3/userinfo');

        if (!$profileResponse->successful()) {
            return redirect()->route('login')->withErrors([
                'login' => 'Gagal mengambil profil akun dari Google. Silakan coba lagi.',
            ]);
        }

        $googleUser = $profileResponse->json();
        $email = strtolower(trim((string) ($googleUser['email'] ?? '')));
        $googleId = (string) ($googleUser['sub'] ?? '');
        $name = trim((string) ($googleUser['name'] ?? ''));
        $avatar = (string) ($googleUser['picture'] ?? '');
        $emailVerified = (bool) ($googleUser['email_verified'] ?? false);

        if ($email === '' || !$emailVerified) {
            return redirect()->route('login')->withErrors([
                'login' => 'Email Google Anda belum terverifikasi. Gunakan akun Google yang sudah terverifikasi.',
            ]);
        }

        $hasGoogleId = Schema::hasColumn('users', 'google_id');
        $hasAvatar = Schema::hasColumn('users', 'avatar');

        $userQuery = User::with('guru');
        if ($hasGoogleId && $googleId !== '') {
            $user = $userQuery
                ->where('google_id', $googleId)
                ->orWhereRaw('LOWER(email) = ?', [$email])
                ->first();
        } else {
            $user = $userQuery->whereRaw('LOWER(email) = ?', [$email])->first();
        }

        if (!$user) {
            session()->put('google_pending', [
                'email' => $email,
                'name' => $name,
                'google_id' => $googleId,
                'avatar' => $avatar,
            ]);

            return redirect()->route('login')
                ->with('google_unregistered_email', $email)
                ->withErrors([
                    'login' => "Email Google ({$email}) belum terdaftar di sistem. Jika lembaga Anda belum memiliki akun, silakan daftar lembaga baru atau hubungi SuperAdmin / Admin Sekolah.",
                ]);
        }

        $role = strtolower(trim((string) ($user->role ?? '')));
        if (!in_array($role, self::ALLOWED_ROLES, true)) {
            return redirect()->route('login')->withErrors([
                'login' => 'Role akun Anda tidak diizinkan untuk login melalui halaman ini.',
            ]);
        }

        if (
            Schema::hasColumn('users', 'is_active')
            && $user->is_active === false
            && !in_array($role, ['superadmin', 'super_admin'], true)
        ) {
            return redirect()->route('login')->withErrors([
                'login' => 'Akun Anda belum diaktifkan. Silakan tunggu konfirmasi dari Superadmin. Kami akan mengirimkan email pemberitahuan setelah akun Anda aktif.',
            ]);
        }

        // Tautkan google_id dan avatar jika kolom tersedia
        $updates = [];
        if ($hasGoogleId && $googleId !== '' && $user->google_id !== $googleId) {
            $updates['google_id'] = $googleId;
        }
        if ($hasAvatar && $avatar !== '' && $user->avatar !== $avatar) {
            $updates['avatar'] = $avatar;
        }
        if (Schema::hasColumn('users', 'email_verified_at') && empty($user->email_verified_at)) {
            $updates['email_verified_at'] = now();
        }
        if (!empty($updates)) {
            $user->forceFill($updates)->save();
        }

        session()->forget('google_pending');

        Auth::login($user, true);
        $request->session()->forget('url.intended');
        $request->session()->regenerate();

        session()->flash('login_success', true);
        session()->flash('user_name', $user->guru->nama_lengkap ?? $user->name ?? 'Pengguna');

        return $this->redirectByRole($user, $role);
    }

    /**
     * Tentukan redirect URI absolut yang konsisten.
     */
    private function resolveRedirectUri(): string
    {
        $configured = config('services.google.redirect');
        if (!empty($configured) && str_starts_with($configured, 'http')) {
            return $configured;
        }

        return route('auth.google.callback');
    }

    /**
     * Redirect pengguna ke dashboard sesuai role.
     */
    private function redirectByRole(User $user, string $role): RedirectResponse
    {
        if ($role === 'superadmin') {
            return redirect('/superadmin/dashboard');
        }

        if (in_array($role, ['admin', 'admin_sekolah', 'kepsek', 'proktor'], true)) {
            return redirect('/admin/dashboard');
        }

        $isKorektor = ($role === 'korektor')
            || Guru::where('user_id', $user->id)
                ->where('jenis_guru', 'korektor')
                ->exists();

        if ($isKorektor && Route::has('korektor.dashboard')) {
            return redirect()->route('korektor.dashboard');
        }

        if ($role === 'guru') {
            return redirect('/guru/dashboard');
        }

        return redirect('/dashboard');
    }
}
