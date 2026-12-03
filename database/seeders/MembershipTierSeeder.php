<?php

namespace Database\Seeders;

use App\Models\MembershipTier;
use Illuminate\Database\Seeder;

class MembershipTierSeeder extends Seeder
{
    public function run(): void
    {
        $tiers = [
            [
                'name' => 'Silver',
                'slug' => 'silver',
                'sort_order' => 1,
            ],
            [
                'name' => 'Gold',
                'slug' => 'gold',
                'sort_order' => 2,
            ],
            [
                'name' => 'Platinum',
                'slug' => 'platinum',
                'sort_order' => 3,
            ],
        ];

        foreach ($tiers as $tier) {
            $membershipTier = MembershipTier::withTrashed()
                ->firstOrNew([
                    'slug' => $tier['slug'],
                ]);

            // Create only if the tier does not exist.
            if (! $membershipTier->exists) {
                $membershipTier->fill([
                    'name' => $tier['name'],
                    'description' => null,
                    'benefits' => [],
                    'discount_type' => null,
                    'discount_value' => null,
                    'maximum_discount_amount' => null,
                    'validity_days' => null,
                    'upgrade_method' => MembershipTier::UPGRADE_BOTH,
                    'minimum_purchase_amount' => null,
                    'minimum_completed_orders' => null,
                    'criteria_match' => MembershipTier::CRITERIA_ANY,
                    'status' => true,
                    'sort_order' => $tier['sort_order'],
                ]);

                $membershipTier->save();

                continue;
            }

            // Restore an existing soft-deleted default tier.
            if ($membershipTier->trashed()) {
                $membershipTier->restore();
            }
        }
    }
}
