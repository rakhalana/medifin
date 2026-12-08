<?php

namespace App\Modules\AiChatbot;

/**
 * Immutable security scope describing the active user's role, allowed PostgreSQL
 * read-only views (`v_ai_*`), and optional tenant IDs for `SET LOCAL` isolation.
 */
final class RoleScope
{
    public const VISITOR = 'visitor';

    public const BUYER = 'buyer';

    public const VENDOR = 'vendor';

    public const ADMIN = 'admin';

    /**
     * @param  list<string>  $allowedViews
     */
    public function __construct(
        public readonly string $scope,
        public readonly array $allowedViews,
        public readonly ?int $userId = null,
        public readonly ?int $shopId = null,
        public readonly int $hourlyRateLimit = 10,
    ) {}
}
