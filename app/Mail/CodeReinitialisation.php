<?php

namespace App\Mail;

use App\Http\Controllers\Api\PasswordResetController;
use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** E-mail contenant le code à 6 chiffres pour choisir un nouveau mot de passe. */
class CodeReinitialisation extends Mailable
{
    public function __construct(public User $user, public string $code) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Bubo Spents : votre code {$this->code}");
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.code-reinitialisation',
            text: 'mail.code-reinitialisation-texte',
            with: ['validite' => PasswordResetController::VALIDITE],
        );
    }
}
