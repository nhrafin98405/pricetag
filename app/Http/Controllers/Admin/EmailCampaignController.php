<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessEmailCampaignJob;
use App\Models\EmailCampaign;
use App\Models\EmailCampaignRecipient;
use App\Models\MembershipTier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EmailCampaignController extends Controller
{
    /**
     * Display all email campaigns.
     */
    public function index(Request $request): View
    {
        $campaigns = EmailCampaign::query()
            ->with(['membershipTier', 'creator'])
            ->withCount('recipients')
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim($request->search);

                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('subject', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('type'), function ($query) use ($request) {
                $query->where('type', $request->type);
            })
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('status', $request->status);
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $statistics = [
            'total' => EmailCampaign::count(),

            'draft' => EmailCampaign::where(
                'status',
                EmailCampaign::STATUS_DRAFT
            )->count(),

            'scheduled' => EmailCampaign::where(
                'status',
                EmailCampaign::STATUS_SCHEDULED
            )->count(),

            'sent' => EmailCampaign::where(
                'status',
                EmailCampaign::STATUS_SENT
            )->count(),
        ];

        return view('admin.email-campaigns.index', compact(
            'campaigns',
            'statistics'
        ));
    }


    /**
     * Show campaign creation form.
     */
    public function create(): View
    {
        $emailCampaign = new EmailCampaign();

        $tiers = MembershipTier::query()
            ->where('status', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return view('admin.email-campaigns.create', compact(
            'emailCampaign',
            'tiers'
        ));
    }

    /**
     * Store a new campaign.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedData($request);

        $data['created_by'] = auth()->id();

        $data['status'] = ! empty($data['scheduled_at'])
            ? EmailCampaign::STATUS_SCHEDULED
            : EmailCampaign::STATUS_DRAFT;

        if ($request->hasFile('banner_image')) {
            $data['banner_image'] = $request->file('banner_image')
                ->store('email-campaigns', 'public');
        }

        EmailCampaign::create($data);

        return redirect()
            ->route('admin.email-campaigns.index')
            ->with('success', 'Email campaign created successfully.');
    }

    /**
     * Show campaign edit form.
     */
    public function edit(EmailCampaign $emailCampaign): View|RedirectResponse
    {
        if (! $this->canBeEdited($emailCampaign)) {
            return redirect()
                ->route('admin.email-campaigns.index')
                ->with('error', 'This campaign can no longer be edited.');
        }

        $tiers = MembershipTier::query()
            ->where('status', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return view('admin.email-campaigns.edit', compact(
            'emailCampaign',
            'tiers'
        ));
    }

    /**
     * Update an existing campaign.
     */
    public function update(
        Request $request,
        EmailCampaign $emailCampaign
    ): RedirectResponse {
        if (! $this->canBeEdited($emailCampaign)) {
            return redirect()
                ->route('admin.email-campaigns.index')
                ->with('error', 'This campaign can no longer be edited.');
        }

        $data = $this->validatedData($request, $emailCampaign->id);

        $oldImage = $emailCampaign->banner_image;

        if ($request->hasFile('banner_image')) {
            $data['banner_image'] = $request->file('banner_image')
                ->store('email-campaigns', 'public');
        }

        if ($request->boolean('remove_banner_image')) {
            $data['banner_image'] = null;
        }

        $data['status'] = ! empty($data['scheduled_at'])
            ? EmailCampaign::STATUS_SCHEDULED
            : EmailCampaign::STATUS_DRAFT;

        $emailCampaign->update($data);

        if (
            $oldImage &&
            $oldImage !== $emailCampaign->banner_image
        ) {
            Storage::disk('public')->delete($oldImage);
        }

        return redirect()
            ->route('admin.email-campaigns.index')
            ->with('success', 'Email campaign updated successfully.');
    }

    /**
     * Delete a draft campaign without recipients.
     */
    public function destroy(
        EmailCampaign $emailCampaign
    ): RedirectResponse {
        if ($emailCampaign->status !== EmailCampaign::STATUS_DRAFT) {
            return back()->with(
                'error',
                'Only draft campaigns can be deleted.'
            );
        }

        if ($emailCampaign->recipients()->exists()) {
            return back()->with(
                'error',
                'A campaign with recipient records cannot be deleted.'
            );
        }

        $image = $emailCampaign->banner_image;

        $emailCampaign->delete();

        if ($image) {
            Storage::disk('public')->delete($image);
        }

        return redirect()
            ->route('admin.email-campaigns.index')
            ->with('success', 'Email campaign deleted successfully.');
    }

    /**
     * Dispatch a draft or scheduled campaign immediately.
     */
    public function sendNow(
        EmailCampaign $emailCampaign
    ): RedirectResponse {
        $dispatched = DB::transaction(function () use ($emailCampaign) {
            $campaign = EmailCampaign::query()
                ->lockForUpdate()
                ->findOrFail($emailCampaign->id);

            if (! in_array($campaign->status, [
                EmailCampaign::STATUS_DRAFT,
                EmailCampaign::STATUS_SCHEDULED,
            ], true)) {
                return false;
            }

            $campaign->update([
                'status' => EmailCampaign::STATUS_QUEUED,
                'scheduled_at' => null,
                'started_at' => null,
                'completed_at' => null,
            ]);

            ProcessEmailCampaignJob::dispatch($campaign->id)
                ->onQueue('emails')
                ->afterCommit();

            return true;
        }, 3);

        if (! $dispatched) {
            return back()->with(
                'error',
                'This campaign cannot be dispatched in its current status.'
            );
        }

        return back()->with(
            'success',
            'Campaign has been added to the email queue.'
        );
    }

    /**
     * Cancel a campaign.
     */
    public function cancel(
        EmailCampaign $emailCampaign
    ): RedirectResponse {
        $cancelled = DB::transaction(function () use ($emailCampaign) {
            $campaign = EmailCampaign::query()
                ->lockForUpdate()
                ->findOrFail($emailCampaign->id);

            if (! in_array($campaign->status, [
                EmailCampaign::STATUS_DRAFT,
                EmailCampaign::STATUS_SCHEDULED,
                EmailCampaign::STATUS_QUEUED,
                EmailCampaign::STATUS_PROCESSING,
            ], true)) {
                return false;
            }

            // Stop recipients that have not started sending.
            $campaign->recipients()
                ->whereIn('status', [
                    EmailCampaignRecipient::STATUS_PENDING,
                    EmailCampaignRecipient::STATUS_QUEUED,
                ])
                ->update([
                    'status' => EmailCampaignRecipient::STATUS_SKIPPED,
                    'last_error' => 'Campaign was cancelled by an administrator.',
                    'updated_at' => now(),
                ]);

            // Already-sending recipients are intentionally untouched.
            $counts = $campaign->recipients()
                ->selectRaw("
                    COUNT(*) as total,
                    SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END) as sent,
                    SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed
                ")
                ->first();

            $campaign->update([
                'status' => EmailCampaign::STATUS_CANCELLED,
                'completed_at' => now(),
                'total_recipients' => (int) ($counts->total ?? 0),
                'sent_count' => (int) ($counts->sent ?? 0),
                'failed_count' => (int) ($counts->failed ?? 0),
            ]);

            return true;
        }, 3);

        if (! $cancelled) {
            return back()->with(
                'error',
                'This campaign cannot be cancelled.'
            );
        }

        return back()->with(
            'success',
            'Campaign cancelled successfully.'
        );
    }

    /**
     * Display campaign recipients.
     */
    public function recipients(
        Request $request,
        EmailCampaign $emailCampaign
    ): View {
        $recipients = $emailCampaign->recipients()
            ->with('user')
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim($request->search);

                $query->where(function ($q) use ($search) {
                    $q->where('email', 'like', "%{$search}%")
                        ->orWhereHas('user', function ($userQuery) use ($search) {
                            $userQuery->where('name', 'like', "%{$search}%");
                        });
                });
            })
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('status', $request->status);
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.email-campaigns.recipients', compact(
            'emailCampaign',
            'recipients'
        ));
    }

    /**
     * Validate campaign form data.
     */
    private function validatedData(
        Request $request,
        ?int $campaignId = null
    ): array {
        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:150',
            ],

            'type' => [
                'required',
                Rule::in([
                    EmailCampaign::TYPE_WEBSITE_UPDATE,
                    EmailCampaign::TYPE_OFFER,
                ]),
            ],

            'subject' => [
                'required',
                'string',
                'max:255',
            ],

            'body' => [
                'required',
                'string',
                'max:50000',
            ],

            'banner_image' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],

            'cta_label' => [
                'nullable',
                'string',
                'max:100',
            ],

            'cta_url' => [
                'nullable',
                'url:http,https',
                'max:2000',
            ],

            'target_type' => [
                'required',
                Rule::in([
                    EmailCampaign::TARGET_ALL_MEMBERS,
                    EmailCampaign::TARGET_TIER,
                ]),
            ],

            'membership_tier_id' => [
                'nullable',
                'required_if:target_type,tier',
                'integer',
                Rule::exists('membership_tiers', 'id')
                    ->where('status', true)
                    ->whereNull('deleted_at'),
            ],

            'scheduled_at' => [
                'nullable',
                'date',
                'after:now',
            ],

            'remove_banner_image' => [
                'nullable',
                'boolean',
            ],
        ]);

        /*
         * Normalize optional scheduled_at.
         *
         * Laravel excludes absent nullable fields from validated data.
         * Explicitly setting null prevents undefined array key errors
         * when creating or updating draft campaigns.
         */
        $data['scheduled_at'] = $data['scheduled_at'] ?? null;

        /*
         * All-members campaigns must not retain a specific tier.
         */
        if ($data['target_type'] === EmailCampaign::TARGET_ALL_MEMBERS) {
            $data['membership_tier_id'] = null;
        }

        unset($data['remove_banner_image']);

        return $data;
    }

    /**
     * Check whether campaign is editable.
     */
    private function canBeEdited(EmailCampaign $campaign): bool
    {
        return in_array($campaign->status, [
            EmailCampaign::STATUS_DRAFT,
            EmailCampaign::STATUS_SCHEDULED,
        ], true);
    }
}
