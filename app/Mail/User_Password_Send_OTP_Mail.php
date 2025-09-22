<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class User_Password_Send_OTP_Mail extends Mailable
{
    use Queueable, SerializesModels;

    public $otp;
    public $applicantName;
    public $expirationMinutes;

    public function __construct($otp, $applicantName = null, $expirationMinutes = 10)
    {
        $this->otp = $otp;
        $this->applicantName = $applicantName;
        $this->expirationMinutes = $expirationMinutes;
    }

    public function build()
    {
        return $this->subject('Code de Vérification - Cellule Fiscale')
            ->view('emails.otp-new')
            ->with([
                'otp' => $this->otp,
                'applicantName' => $this->applicantName,
                'expirationMinutes' => $this->expirationMinutes
            ]);
    }
}
