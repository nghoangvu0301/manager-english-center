<?php

namespace App\Services;

use Illuminate\Support\Facades\Mail;

class MailService
{
    /**
     * Gửi email
     *
     * @param string $to
     * @param \Illuminate\Mail\Mailable $mailable
     */
    public function sendMail(string $to, $mailable): void
    {
        Mail::to($to)->send($mailable);
    }
}
