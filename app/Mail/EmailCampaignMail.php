<?php

namespace App\Mail;

use App\Models\EmailCampaign;
use App\Models\EmailCampaignRecipient;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\URL;

class EmailCampaignMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public string $customerName;

    public string $unsubscribeUrl;

    public function __construct(
        public EmailCampaign $campaign,
        public EmailCampaignRecipient $recipient
    ) {
        $this->customerName = $recipient->user?->name
            ?? 'Valued Customer';

        $this->unsubscribeUrl = URL::signedRoute(
            'email-campaigns.unsubscribe',
            ['recipient' => $recipient->id]
        );
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->campaign->subject
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.campaigns.campaign',
            with: [
                'campaign' => $this->campaign,
                'customerName' => $this->customerName,
                'unsubscribeUrl' => $this->unsubscribeUrl,
            ]
        );
    }
}
