<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;

class RendezvousMail extends Mailable
{
    public $rdv;

    public $notification;

    public array $cabinet;

    public function __construct($rdv, array $notification, array $cabinet)
    {
        $this->rdv = $rdv;
        $this->notification = $notification;
        $this->cabinet = $cabinet;
    }

    public function build()
    {
        $fromAddress = config('mail.from.address');
        $replyToAddress = $this->cabinet['email'] ?? null;

        $mail = $this->subject($this->notification['subject'])
            ->view('emails.rdv');

        if ($fromAddress) {
            $mail->from($fromAddress, $this->cabinet['nom']);
        }

        if ($replyToAddress) {
            $mail->replyTo($replyToAddress, $this->cabinet['nom']);
        }

        return $mail;
    }
}
