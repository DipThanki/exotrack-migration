<?php

namespace App\Mail;

use App\Models\PasswordResetOtp;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PasswordResetOtpMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $otp;
    public string $email;
    public int $expirationMinutes;
    public ?string $applicantName;

    /**
     * Create a new message instance.
     */
    public function __construct(string $email, string $otp, int $expirationMinutes = 10, ?string $applicantName = null)
    {
        $this->email = $email;
        $this->otp = $otp;
        $this->expirationMinutes = $expirationMinutes;
        $this->applicantName = $applicantName;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Code de Vérification - Cellule Fiscale',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.otp-new',
            with: [
                'otp' => $this->otp,
                'email' => $this->email,
                'expirationMinutes' => $this->expirationMinutes,
                'applicantName' => $this->applicantName,
                'appName' => 'Cellule Fiscale'
            ]
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
