<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RegistrationThankYouMail extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    public string $customerName;

    public string $profileUrl;

    public function __construct(public User $user)
    {
        $this->customerName = $this->user->name ?: 'Valued Customer';

        $this->profileUrl = route('profile.edit');

        $this->onQueue('emails');
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Welcome to PriceTag – Complete Your Membership Preference',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.auth.registration-thank-you',
            with: [
                'customerName' => $this->customerName,
                'profileUrl' => $this->profileUrl,
            ],
        );
    }
}
