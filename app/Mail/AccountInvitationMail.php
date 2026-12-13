<?php

namespace App\Mail;

use Illuminate\Mail\Mailables\Envelope;

/**
 * Undangan aktivasi akun Kurir atau Teknisi (AC-AD-36.2).
 */
class AccountInvitationMail extends TutorInvitationMail
{
    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Aktivasi akun Edukom');
    }
}
