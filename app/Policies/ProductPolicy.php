<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\User;

/**
 * Ownership and role-based authorization policy for Products (prevents cross-vendor IDOR).
 */
class ProductPolicy
{
    /**
     * Determine whether the user can view product management listings.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || ($user->isVendor() && $user->shop?->isApproved() === true);
    }

    /**
     * Determine whether the user can create new products.
     */
    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    /**
     * Determine whether the user can update the specified product.
     */
    public function update(User $user, Product $product): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isVendor()
            && $user->shop !== null
            && $user->shop->isApproved()
            && $product->shop_id === $user->shop->id;
    }

    /**
     * Determine whether the user can soft-delete the specified product.
     */
    public function delete(User $user, Product $product): bool
    {
        return $this->update($user, $product);
    }
}
