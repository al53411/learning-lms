<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class NewPasswordController extends Controller
{
    /**
     * Tampilkan halaman input kode verifikasi 6 digit.
     */
    public function showCodeForm(Request $request): View|RedirectResponse
    {
        $email = session('reset_password_email');

        if (!$email) {
            return redirect()
                ->route('password.request')
                ->withErrors(['email' => 'Silakan masukkan email terdaftar Anda terlebih dahulu.']);
        }

        $cooldownRemaining = 0;
        $record = DB::table('password_reset_tokens')->where('email', $email)->first();

        if ($record && $record->created_at) {
            $nextAllowedAt = Carbon::parse($record->created_at)
                ->addSeconds(PasswordResetLinkController::RESEND_COOLDOWN_SECONDS);

            if ($nextAllowedAt->isFuture()) {
                $cooldownRemaining = max(1, (int) now()->diffInSeconds($nextAllowedAt));
            }
        }

        return view('auth.verify-reset-code', [
            'email' => $email,
            'maskedEmail' => $this->maskEmail($email),
            'cooldownRemaining' => $cooldownRemaining,
            'expiresInMinutes' => PasswordResetLinkController::CODE_EXPIRES_MINUTES,
        ]);
    }

    /**
     * Verifikasi kode 6 digit yang dimasukkan pengguna.
     */
    public function verifyCode(Request $request): RedirectResponse
    {
        $email = session('reset_password_email');

        if (!$email) {
            return redirect()
                ->route('password.request')
                ->withErrors(['email' => 'Sesi reset kata sandi telah berakhir. Silakan masukkan email Anda kembali.']);
        }

        $request->merge([
            'code' => preg_replace('/\D/', '', (string) $request->input('code')),
        ]);

        $request->validate([
            'code' => ['required', 'digits:6'],
        ], [
            'code.required' => 'Kode verifikasi wajib diisi.',
            'code.digits' => 'Kode verifikasi harus terdiri dari 6 digit angka.',
        ]);

        $throttleKey = 'reset-code-verify:' . sha1($email . '|' . $request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()->withErrors([
                'code' => "Terlalu banyak percobaan salah. Silakan coba lagi dalam {$seconds} detik.",
            ]);
        }

        $record = DB::table('password_reset_tokens')
            ->where('email', $email)
            ->first();

        if (!$record) {
            return redirect()
                ->route('password.request')
                ->withErrors(['email' => 'Kode verifikasi tidak ditemukan. Silakan kirim ulang kode baru.']);
        }

        $expiresAt = Carbon::parse($record->created_at)
            ->addMinutes(PasswordResetLinkController::CODE_EXPIRES_MINUTES);

        if ($expiresAt->isPast()) {
            return back()->withErrors([
                'code' => 'Kode verifikasi telah kedaluwarsa. Silakan klik "Kirim ulang kode".',
            ]);
        }

        if (!Hash::check($request->code, $record->token)) {
            RateLimiter::hit($throttleKey, 300);

            return back()->withErrors([
                'code' => 'Kode verifikasi yang Anda masukkan salah. Silakan periksa kembali email Anda.',
            ]);
        }

        RateLimiter::clear($throttleKey);

        session([
            'reset_password_verified_email' => $email,
            'reset_password_verified_at' => now()->timestamp,
        ]);

        return redirect()
            ->route('password.new.form')
            ->with('status', 'Kode verifikasi benar. Silakan buat kata sandi baru Anda.');
    }

    /**
     * Tampilkan halaman buat kata sandi baru setelah kode berhasil diverifikasi.
     */
    public function showNewPasswordForm(Request $request): View|RedirectResponse
    {
        $email = $this->getVerifiedEmail();

        if (!$email) {
            return redirect()
                ->route('password.request')
                ->withErrors(['email' => 'Sesi verifikasi kode tidak valid atau telah berakhir. Silakan ulangi proses lupa kata sandi.']);
        }

        return view('auth.reset-password', [
            'mode' => 'code',
            'email' => $email,
            'request' => $request,
        ]);
    }

    /**
     * Simpan kata sandi baru setelah verifikasi kode berhasil.
     */
    public function storeNewPassword(Request $request): RedirectResponse
    {
        $email = $this->getVerifiedEmail();

        if (!$email) {
            return redirect()
                ->route('password.request')
                ->withErrors(['email' => 'Sesi verifikasi kode tidak valid atau telah berakhir. Silakan ulangi proses lupa kata sandi.']);
        }

        $request->validate([
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ], [
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        $user = User::where('email', $email)->first();

        if (!$user) {
            $this->clearResetSession();

            return redirect()
                ->route('password.request')
                ->withErrors(['email' => 'Akun pengguna tidak ditemukan.']);
        }

        $user->forceFill([
            'password' => Hash::make($request->password),
            'remember_token' => Str::random(60),
            'wajib_ganti_sandi' => false,
        ])->save();

        event(new PasswordReset($user));

        DB::table('password_reset_tokens')->where('email', $email)->delete();
        $this->clearResetSession();

        return redirect()
            ->route('login')
            ->with('status', 'Kata sandi berhasil diperbarui. Silakan masuk menggunakan kata sandi baru Anda.');
    }

    /**
     * Display the password reset view (link token fallback).
     */
    public function create(Request $request): View
    {
        return view('auth.reset-password', [
            'mode' => 'token',
            'email' => old('email', $request->email),
            'request' => $request,
        ]);
    }

    /**
     * Handle an incoming new password request (link token fallback).
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ], [
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user) use ($request) {
                $user->forceFill([
                    'password' => Hash::make($request->password),
                    'remember_token' => Str::random(60),
                    'wajib_ganti_sandi' => false,
                ])->save();

                event(new PasswordReset($user));
            }
        );

        return $status == Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', 'Kata sandi berhasil diperbarui. Silakan masuk menggunakan kata sandi baru Anda.')
            : back()->withInput($request->only('email'))
                ->withErrors(['email' => __($status)]);
    }

    /**
     * Ambil email yang sudah lolos verifikasi kode dan belum kedaluwarsa.
     */
    protected function getVerifiedEmail(): ?string
    {
        $email = session('reset_password_verified_email');
        $verifiedAt = session('reset_password_verified_at');

        if (!$email || !$verifiedAt) {
            return null;
        }

        $expiresAt = Carbon::createFromTimestamp((int) $verifiedAt)
            ->addMinutes(PasswordResetLinkController::CODE_EXPIRES_MINUTES);

        if ($expiresAt->isPast()) {
            $this->clearResetSession();

            return null;
        }

        return $email;
    }

    /**
     * Bersihkan seluruh sesi reset kata sandi.
     */
    protected function clearResetSession(): void
    {
        session()->forget([
            'reset_password_email',
            'reset_password_verified_email',
            'reset_password_verified_at',
        ]);
    }

    /**
     * Samarkan sebagian alamat email untuk ditampilkan ke pengguna.
     */
    protected function maskEmail(string $email): string
    {
        if (!str_contains($email, '@')) {
            return $email;
        }

        [$local, $domain] = explode('@', $email, 2);
        $visible = min(2, strlen($local));
        $maskedLocal = substr($local, 0, $visible) . str_repeat('*', max(3, strlen($local) - $visible));

        return $maskedLocal . '@' . $domain;
    }
}
