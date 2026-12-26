<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\ResetPasswordCodeMail;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    public const CODE_EXPIRES_MINUTES = 15;
    public const RESEND_COOLDOWN_SECONDS = 60;

    /**
     * Tampilkan halaman input email untuk lupa kata sandi.
     */
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Validasi email terdaftar dan kirim kode verifikasi 6 digit ke email.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email', 'exists:users,email'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.exists' => 'Email tersebut tidak terdaftar dalam sistem.',
        ]);

        $email = strtolower(trim($request->email));
        $user = User::where('email', $email)->firstOrFail();

        $cooldownRemaining = $this->getCooldownRemaining($email);
        if ($cooldownRemaining > 0) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => "Kode baru saja dikirim. Silakan tunggu {$cooldownRemaining} detik sebelum meminta kode lagi."]);
        }

        $sent = $this->generateAndSendCode($email, $user);

        if (!$sent) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Gagal mengirim email kode verifikasi. Silakan coba beberapa saat lagi atau hubungi admin.']);
        }

        session([
            'reset_password_email' => $email,
        ]);
        session()->forget(['reset_password_verified_email', 'reset_password_verified_at']);

        return redirect()
            ->route('password.code.form')
            ->with('status', 'Kode verifikasi 6 digit telah dikirim ke email Anda. Berlaku selama ' . self::CODE_EXPIRES_MINUTES . ' menit.');
    }

    /**
     * Kirim ulang kode verifikasi 6 digit ke email yang tersimpan di sesi.
     */
    public function resend(Request $request): RedirectResponse
    {
        $email = session('reset_password_email');

        if (!$email) {
            return redirect()
                ->route('password.request')
                ->withErrors(['email' => 'Sesi reset kata sandi telah berakhir. Silakan masukkan email Anda kembali.']);
        }

        $user = User::where('email', $email)->first();
        if (!$user) {
            session()->forget(['reset_password_email', 'reset_password_verified_email', 'reset_password_verified_at']);

            return redirect()
                ->route('password.request')
                ->withErrors(['email' => 'Akun dengan email tersebut tidak ditemukan.']);
        }

        $cooldownRemaining = $this->getCooldownRemaining($email);
        if ($cooldownRemaining > 0) {
            return back()->withErrors([
                'code' => "Silakan tunggu {$cooldownRemaining} detik sebelum mengirim ulang kode.",
            ]);
        }

        $sent = $this->generateAndSendCode($email, $user);

        if (!$sent) {
            return back()->withErrors([
                'code' => 'Gagal mengirim ulang kode verifikasi. Silakan coba beberapa saat lagi.',
            ]);
        }

        return back()->with('status', 'Kode verifikasi baru telah dikirim ke email Anda.');
    }

    /**
     * Hitung sisa detik cooldown sebelum boleh kirim kode lagi.
     */
    protected function getCooldownRemaining(string $email): int
    {
        $record = DB::table('password_reset_tokens')
            ->where('email', $email)
            ->first();

        if (!$record || !$record->created_at) {
            return 0;
        }

        $nextAllowedAt = Carbon::parse($record->created_at)->addSeconds(self::RESEND_COOLDOWN_SECONDS);

        if ($nextAllowedAt->isFuture()) {
            return max(1, (int) now()->diffInSeconds($nextAllowedAt));
        }

        return 0;
    }

    /**
     * Buat kode 6 digit acak, simpan hash-nya di database, lalu kirim via email.
     */
    protected function generateAndSendCode(string $email, User $user): bool
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $email],
            [
                'token' => Hash::make($code),
                'created_at' => now(),
            ]
        );

        try {
            Mail::to($user->email)->send(
                new ResetPasswordCodeMail($code, $user->name ?? 'Pengguna', self::CODE_EXPIRES_MINUTES)
            );

            return true;
        } catch (\Throwable $e) {
            Log::error('Gagal mengirim email kode reset password', [
                'email' => $email,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }
}
