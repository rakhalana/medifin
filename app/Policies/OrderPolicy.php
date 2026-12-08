<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

/**
 * Ownership and role-based authorization policy for Orders (prevents IDOR/BOLA).
 */
class OrderPolicy
{
    /**
     * Determine whether the user can view the order or download its PDF report.
     */
    public function view(User $user, Order $order): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isBuyer()) {
            return $order->user_id === $user->id;
        }

        if ($user->isVendor()) {
            return $user->shop !== null && $order->shop_id === $user->shop->id;
        }

        return false;
    }

    /**
     * Determine whether the user can cancel the order (buyer owner only, pre-shipment checked in service).
     */
    public function cancel(User $user, Order $order): bool
    {
        return $user->isBuyer() && $order->user_id === $user->id;
    }

    /**
     * Determine whether the user can trigger resending the PDF shopping report email.
     */
    public function resendReport(User $user, Order $order): bool
    {
        return $user->isAdmin() || ($user->isBuyer() && $order->user_id === $user->id);
    }
}
