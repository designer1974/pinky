<?php
namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SuiviCommande extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Order $o) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->o->l('Commande ', 'الطلب ').$this->o->number.' : '.$this->o->statut());
    }

    public function content(): Content
    {
        return new Content(view: 'mail.suivi');
    }
}
