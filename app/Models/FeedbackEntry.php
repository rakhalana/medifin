<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Unified guest book entry (visitor) and product/platform feedback (buyer).
 */
class FeedbackEntry extends Model
{
    public const TYPE_GUESTBOOK = 'guestbook';

    public const TYPE_FEEDBACK = 'feedback';

    protected $fillable = [
        'user_id',
        'type',
        'author_name',
        'author_email',
        'rating',
        'message',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rating' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
