<?php

namespace App\Services;

class CustomerCodeGenerator
{
    /**
     * Generate a unique customer code from the profile ID.
     *
     * Example: CUS-000001
     */
    public function generate(int $customerProfileId): string
    {
        if ($customerProfileId < 1) {
            throw new \InvalidArgumentException(
                'A valid customer profile ID is required.'
            );
        }

        return 'CUS-' . str_pad(
            (string) $customerProfileId,
            6,
            '0',
            STR_PAD_LEFT
        );
    }
}
