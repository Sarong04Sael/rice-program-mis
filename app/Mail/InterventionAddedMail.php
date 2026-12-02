<?php

namespace App\Mail;

use App\Models\Intervention;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class InterventionAddedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Intervention $intervention,
    ) {}

    public function envelope(): Envelope
    {
        // Guarded so a historical intervention without a linked farmer can
        // never break the email composition.
        $farmerName = $this->intervention->farmer?->full_name
            ?? ($this->intervention->farmer_id
                ? 'Farmer record #'.$this->intervention->farmer_id
                : 'an unlinked farmer');

        return new Envelope(
            subject: '🌱 New Intervention Added — '.$farmerName,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.intervention-added',
        );
    }
}
