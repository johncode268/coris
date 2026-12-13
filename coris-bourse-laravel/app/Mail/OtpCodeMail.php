<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OtpCodeMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $code,
        public readonly string $purpose,
        public readonly string $locale = 'fr',
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->locale === 'en'
                ? 'Your CORIS BOURSE verification code'
                : 'Votre code de vérification CORIS BOURSE',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.otp-code',
            with: [
                'code' => $this->code,
                'purpose' => $this->purpose,
                'locale' => $this->locale,
            ],
        );
    }
}
