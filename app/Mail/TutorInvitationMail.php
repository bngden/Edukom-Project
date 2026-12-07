<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Undangan aktivasi akun Tentor (AC-AD-05.2).
 */
class TutorInvitationMail extends Mailable
{
    public function __construct(public string $tutorName, public string $url) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Aktivasi akun Tentor Edukom');
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.tutor-invitation', with: [
            'expiresInDays' => intdiv((int) config('auth.passwords.invitations.expire'), 1440),
        ]);
    }
}
