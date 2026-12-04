<?php

namespace App\Mail;

use App\Models\HealthCard;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Tells the card holder what happened to the Health Card request: approved / rejected / revoked. */
class HealthCardStatusMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public HealthCard $card, public string $event, public string $name)
    {
    }

    public function envelope(): Envelope
    {
        $subject = [
            'approved' => 'আপনার Health Card অনুমোদিত হয়েছে',
            'rejected' => 'আপনার Health Card অনুরোধ গ্রহণ করা হয়নি',
            'revoked' => 'আপনার Health Card বাতিল করা হয়েছে',
        ][$this->event] ?? 'Health Card';

        return new Envelope(subject: $subject . ' - ' . config('app.name'));
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.health-card-status',
            with: ['cardUrl' => route('patient.health.card')],
        );
    }
}
