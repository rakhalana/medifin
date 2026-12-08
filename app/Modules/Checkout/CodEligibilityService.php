<?php

namespace App\Modules\Checkout;

use App\Models\PaymentMethod;

/**
 * Authoritative checker for Postpaid (Cash on Delivery / COD) eligibility.
 *
 * Per LSP Brief Sections 3.1.4 & 7.6, COD is allowed strictly when the shipping city
 * matches the vendor shop's city and the platform COD payment method is active.
 */
class CodEligibilityService
{
    /**
     * Check whether COD city matching passes between the given shop city ID and shipping city ID.
     */
    public function isEligible(?int $shopCityId, ?int $shippingCityId): bool
    {
        if ($shopCityId === null || $shippingCityId === null) {
            return false;
        }

        return $shopCityId > 0 && $shopCityId === $shippingCityId;
    }

    /**
     * Determine whether at least one Postpaid COD payment method is currently enabled by Admin.
     */
    public function isCodMethodEnabled(): bool
    {
        return PaymentMethod::query()
            ->where('type', PaymentMethod::TYPE_POSTPAID_COD)
            ->where('is_active', true)
            ->exists();
    }
}
