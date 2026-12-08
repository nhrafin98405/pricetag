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
                'validity_months' => 2,
                'sort_order' => 1,
            ],
            [
                'name' => 'Gold',
                'slug' => 'gold',
                'validity_months' => 6,
                'sort_order' => 2,
            ],
            [
                'name' => 'Platinum',
                'slug' => 'platinum',
                'validity_months' => 12,
                'sort_order' => 3,
            ],
        ];

        foreach ($tiers as $tier) {
            $membershipTier = MembershipTier::withTrashed()
                ->firstOrNew([
                    'slug' => $tier['slug'],
                ]);

            // Create default tier with initial configuration.
            if (! $membershipTier->exists) {
                $membershipTier->fill([
                    'name' => $tier['name'],
                    'description' => null,
                    'benefits' => [],
                    'discount_type' => null,
                    'discount_value' => null,
                    'maximum_discount_amount' => null,
                    'validity_months' => $tier['validity_months'],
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

            // Restore soft-deleted default tier without overwriting its configuration.
            if ($membershipTier->trashed()) {
                $membershipTier->restore();
            }
        }
    }
}