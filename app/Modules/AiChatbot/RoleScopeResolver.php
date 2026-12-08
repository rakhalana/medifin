<?php

namespace App\Modules\AiChatbot;

use App\Models\User;

/**
 * Resolves the authoritative Text-to-SQL data scope for the current authenticated or guest user.
 *
 * Unapproved vendors (pending/rejected/suspended) receive only public `visitor` catalog scope.
 */
class RoleScopeResolver
{
    /**
     * Resolve the authoritative AI Chatbot RoleScope for the given user or guest.
     */
    public function resolve(?User $user): RoleScope
    {
        if ($user === null || ! $user->is_active) {
            return new RoleScope(
                scope: RoleScope::VISITOR,
                allowedViews: ['v_ai_public_products', 'v_ai_public_shops'],
                hourlyRateLimit: max(1, (int) config('medifin.ai.rate_limits.visitor_per_hour', 10)),
            );
        }

        if ($user->isAdmin()) {
            return new RoleScope(
                scope: RoleScope::ADMIN,
                allowedViews: [
                    'v_ai_admin_shops',
                    'v_ai_admin_products',
                    'v_ai_admin_orders',
                    'v_ai_admin_monthly_summary',
                    'v_ai_admin_master_counts',
                ],
                userId: $user->id,
                hourlyRateLimit: max(1, (int) config('medifin.ai.rate_limits.admin_per_hour', 40)),
            );
        }

        if ($user->isVendor()) {
            $shop = $user->shop()->first();
            if ($shop !== null && $shop->isApproved()) {
                return new RoleScope(
                    scope: RoleScope::VENDOR,
                    allowedViews: [
                        'v_ai_vendor_products',
                        'v_ai_vendor_orders',
                        'v_ai_vendor_monthly_summary',
                    ],
                    userId: $user->id,
                    shopId: $shop->id,
                    hourlyRateLimit: max(1, (int) config('medifin.ai.rate_limits.vendor_per_hour', 40)),
                );
            }

            return new RoleScope(
                scope: RoleScope::VISITOR,
                allowedViews: ['v_ai_public_products', 'v_ai_public_shops'],
                userId: $user->id,
                hourlyRateLimit: max(1, (int) config('medifin.ai.rate_limits.visitor_per_hour', 10)),
            );
        }

        return new RoleScope(
            scope: RoleScope::BUYER,
            allowedViews: [
                'v_ai_public_products',
                'v_ai_public_shops',
                'v_ai_buyer_orders',
                'v_ai_buyer_order_items',
            ],
            userId: $user->id,
            hourlyRateLimit: max(1, (int) config('medifin.ai.rate_limits.buyer_per_hour', 20)),
        );
    }
}
