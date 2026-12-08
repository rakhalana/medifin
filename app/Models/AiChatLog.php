<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Audit record of every AI Text-to-SQL chatbot request and validation outcome.
 */
class AiChatLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'role_scope',
        'question',
        'provider',
        'model',
        'generated_sql',
        'status',
        'row_count',
        'duration_ms',
        'ip_address',
        'created_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'row_count' => 'integer',
            'duration_ms' => 'integer',
            'created_at' => 'datetime',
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
