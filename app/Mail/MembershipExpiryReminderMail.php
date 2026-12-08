<?php

namespace App\Mail;

use App\Models\CustomerMembership;
use App\Models\MembershipEmailReminder;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class MembershipExpiryReminderMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public string $customerName;

    public string $tierName;

    public string $expiryDate;

    public string $reminderMessage;

    public string $emailHeading;

    public string $emailSubject;

    public bool $isExpired;

    public function __construct(
        public CustomerMembership $membership,
        public string $reminderType
    ) {
        $this->membership->loadMissing([
            'user',
            'membershipTier',
        ]);

        $this->customerName = $this->membership->user?->name
            ?? 'Valued Customer';

        $this->tierName = $this->membership->membershipTier?->name
            ?? 'Membership';

        $this->expiryDate = $this->membership->expires_at
            ? $this->membership->expires_at->format('d M Y, h:i A')
            : 'N/A';

        $this->isExpired = (
            $this->reminderType === MembershipEmailReminder::TYPE_EXPIRED
        );

        $this->emailHeading = $this->isExpired
            ? 'Your Membership Has Expired'
            : 'Your Membership Is Expiring Soon';

        $this->emailSubject = $this->getSubject();

        $this->reminderMessage = $this->getMessage();
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->emailSubject,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.memberships.expiry-reminder',
            with: [
                'customerName' => $this->customerName,
                'tierName' => $this->tierName,
                'expiryDate' => $this->expiryDate,
                'emailHeading' => $this->emailHeading,
                'reminderMessage' => $this->reminderMessage,
                'isExpired' => $this->isExpired,
            ],
        );
    }

    private function getSubject(): string
    {
        return match ($this->reminderType) {
            MembershipEmailReminder::TYPE_7_DAYS =>
            'Your membership expires in 7 days',

            MembershipEmailReminder::TYPE_3_DAYS =>
            'Your membership expires in 3 days',

            MembershipEmailReminder::TYPE_1_DAY =>
            'Your membership expires tomorrow',

            MembershipEmailReminder::TYPE_12_HOURS =>
            'Your membership expires in 12 hours',

            MembershipEmailReminder::TYPE_EXPIRED =>
            'Your membership has expired',

            default =>
            'Membership expiry notification',
        };
    }

    private function getMessage(): string
    {
        return match ($this->reminderType) {
            MembershipEmailReminder::TYPE_7_DAYS =>
            'Your membership will expire in 7 days. Renew your membership to continue enjoying your membership benefits.',

            MembershipEmailReminder::TYPE_3_DAYS =>
            'Your membership will expire in 3 days. Please renew before the expiry date to avoid interruption of your benefits.',

            MembershipEmailReminder::TYPE_1_DAY =>
            'Your membership will expire tomorrow. Renew now to continue enjoying your membership benefits.',

            MembershipEmailReminder::TYPE_12_HOURS =>
            'Your membership will expire in approximately 12 hours. Please renew before it expires.',

            MembershipEmailReminder::TYPE_EXPIRED =>
            'Your membership has expired. Your membership benefits are no longer available. Contact us or visit your account to learn about renewal options.',

            default =>
            'This is a notification regarding your membership status.',
        };
    }
}
