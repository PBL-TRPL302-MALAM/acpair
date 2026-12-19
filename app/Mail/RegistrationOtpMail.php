<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RegistrationOtpMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $otpCode,
        public readonly int $ttlMinutes = 5,
        public readonly string $role = 'pelanggan',
        public readonly string $purpose = 'register',
    ) {
    }

    public function envelope(): Envelope
    {
        $subject = $this->purpose === 'reset_pin'
            ? 'Kode Verifikasi Reset PIN AcPair'
            : 'Kode Verifikasi OTP AcPair';

        return new Envelope(
            subject: $subject,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.registration-otp',
        );
    }
}
