<?php

namespace App\Http\Controllers;

use App\Models\CustomerProfile;
use App\Models\EmailCampaignRecipient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EmailCampaignUnsubscribeController extends Controller
{
    /**
     * Show the unsubscribe confirmation page.
     *
     * GET requests never change the customer's subscription.
     */
    public function show(EmailCampaignRecipient $recipient)
    {
        $profile = $recipient->user_id
            ? CustomerProfile::withTrashed()
            ->where('user_id', $recipient->user_id)
            ->first()
            : null;

        $alreadyUnsubscribed = ! $profile
            || ! $profile->marketing_email_opt_in;

        return response()->view('emails.campaigns.unsubscribe', [
            'recipient' => $recipient,
            'alreadyUnsubscribed' => $alreadyUnsubscribed,
        ]);
    }

    /**
     * Process the customer's unsubscribe confirmation.
     */
    public function unsubscribe(
        Request $request,
        EmailCampaignRecipient $recipient
    ) {
        DB::transaction(function () use ($recipient) {
            $lockedRecipient = EmailCampaignRecipient::query()
                ->whereKey($recipient->id)
                ->lockForUpdate()
                ->first();

            if (! $lockedRecipient) {
                abort(404);
            }

            $userId = $lockedRecipient->user_id;

            if ($userId) {
                $profile = CustomerProfile::withTrashed()
                    ->where('user_id', $userId)
                    ->lockForUpdate()
                    ->first();

                if ($profile) {
                    $profile->update([
                        'marketing_email_opt_in' => false,
                        'marketing_email_unsubscribed_at' =>
                        $profile->marketing_email_unsubscribed_at ?? now(),
                    ]);
                }

                // Stop all pending and queued promotional emails
                // belonging to this customer across campaigns.
                EmailCampaignRecipient::query()
                    ->where('user_id', $userId)
                    ->whereIn('status', [
                        EmailCampaignRecipient::STATUS_PENDING,
                        EmailCampaignRecipient::STATUS_QUEUED,
                    ])
                    ->update([
                        'status' => EmailCampaignRecipient::STATUS_SKIPPED,
                        'last_error' => 'Customer unsubscribed from promotional emails.',
                        'updated_at' => now(),
                    ]);
            } else {
                // Account may no longer exist. Preserve the delivery
                // history and stop this recipient if not yet delivered.
                $lockedRecipient->update([
                    'status' => EmailCampaignRecipient::STATUS_SKIPPED,
                    'last_error' => 'Customer account is no longer available.',
                ]);
            }
        }, 3);

        return response()->view('emails.campaigns.unsubscribe', [
            'recipient' => $recipient->fresh(),
            'alreadyUnsubscribed' => false,
            'unsubscribed' => true,
        ]);
    }
}
