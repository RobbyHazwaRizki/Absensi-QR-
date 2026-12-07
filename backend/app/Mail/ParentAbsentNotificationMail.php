<?php

namespace App\Mail;

use App\Models\Student;
use Carbon\CarbonInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ParentAbsentNotificationMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly Student $student,
        public readonly CarbonInterface $date,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "[AbsensiQR] Pemberitahuan Ketidakhadiran — {$this->student->name}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.parent-absent',
            with: [
                'student' => $this->student,
                'dateStr' => $this->date->translatedFormat('l, d F Y'),
            ],
        );
    }
}
