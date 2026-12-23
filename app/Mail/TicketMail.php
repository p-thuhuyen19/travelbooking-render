<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Vé điện tử gửi cho khách. $legs: mỗi lượt đi/về kèm các vé và ảnh QR. */
class TicketMail extends Mailable
{
    public function __construct(public object $order, public array $legs)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Vé điện tử '.$this->order->MaTraCuu.' · '.$this->legs[0]['from'].' đi '.$this->legs[0]['to'].' · '.$this->legs[0]['date']);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.ticket', text: 'emails.ticket-text');
    }
}
