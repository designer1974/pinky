<?php
namespace App\Mail;

use App\Models\Alert;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RetourEnStock extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Alert $a) {}

    public function envelope(): Envelope
    {
        $ar = $this->a->lang === 'ar';
        return new Envelope(subject: $this->a->product->name[$ar ? 1 : 0].($ar ? ' متوفر الآن' : ' est disponible'));
    }

    public function content(): Content
    {
        return new Content(view: 'mail.stock');
    }
}
