<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Validates case-insensitive uniqueness on a database column (prevents mixed-case PostgreSQL duplicates).
 */
class UniqueIgnoreCase implements ValidationRule
{
    public function __construct(
        private readonly string $table,
        private readonly string $column,
        private readonly int|string|null $ignoreId = null,
    ) {}

    /**
     * Run the case-insensitive uniqueness validation rule.
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) && ! is_numeric($value)) {
            return;
        }

        $normalized = Str::lower(trim((string) $value));
        $query = DB::table($this->table)
            ->whereRaw("LOWER({$this->column}) = ?", [$normalized]);

        if ($this->ignoreId !== null) {
            $query->where('id', '!=', $this->ignoreId);
        }

        if ($query->exists()) {
            $fail('validation.unique')->translate();
        }
    }
}
