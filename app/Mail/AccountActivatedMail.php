<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AccountActivatedMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $userName;
    public string $userEmail;
    public string $roleLabel;
    public ?string $sekolahName;
    public string $loginUrl;

    public function __construct(
        string $userName,
        string $userEmail,
        string $roleLabel,
        ?string $sekolahName = null,
        ?string $loginUrl = null
    ) {
        $this->userName = $userName;
        $this->userEmail = $userEmail;
        $this->roleLabel = $roleLabel;
        $this->sekolahName = $sekolahName;
        $this->loginUrl = $loginUrl ?? route('login');
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Akun Anda Sudah Aktif — ' . config('app.name', 'Portal E-Learning'),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.account-activated',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
