<?php
namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class NouveauMotDePasse extends Mailable
{
    public function __construct(public string $lien, public bool $ar) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->ar ? 'كلمة مرور جديدة' : 'Nouveau mot de passe');
    }

    public function content(): Content
    {
        return new Content(view: 'mail.motdepasse');
    }
}
