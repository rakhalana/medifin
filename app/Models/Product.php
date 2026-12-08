<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Medical device product belonging to a vendor shop.
 *
 * Note: `unit_price` always stores pre-tax IDR integers (VAT is calculated separately).
 */
class Product extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'shop_id',
        'category_id',
        'brand_id',
        'unit_id',
        'product_code',
        'name',
        'description',
        'unit_price',
        'stock',
        'image_disk',
        'image_path',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'unit_price' => 'integer',
            'stock' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Scope query to publicly visible products belonging to approved shops.
     *
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query
            ->where('products.is_active', true)
            ->whereHas('shop', fn (Builder $shopQuery) => $shopQuery->where('status', Shop::STATUS_APPROVED))
            ->whereHas('category', fn (Builder $catQuery) => $catQuery->where('is_active', true));
    }

    /**
     * @return BelongsTo<Shop, $this>
     */
    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return BelongsTo<Brand, $this>
     */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    /**
     * @return BelongsTo<Unit, $this>
     */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    /**
     * Resolve displayable image URL supporting bundled assets, local public disk, and S3 (Neon Object Storage).
     */
    public function getImageUrlAttribute(): string
    {
        if (! $this->image_path) {
            return asset('images/products/default-device.svg');
        }

        if (str_starts_with($this->image_path, 'http://') || str_starts_with($this->image_path, 'https://')) {
            return $this->image_path;
        }

        if ($this->image_disk === 'asset') {
            return asset($this->image_path);
        }

        $disk = $this->image_disk ?: (string) config('medifin.public_disk', 'public');

        if ($disk === 's3') {
            if (filled(config('filesystems.disks.s3.url'))) {
                return Storage::disk('s3')->url($this->image_path);
            }

            try {
                return Storage::disk('s3')->temporaryUrl($this->image_path, now()->addMinutes(30));
            } catch (Throwable) {
                return Storage::disk('s3')->url($this->image_path);
            }
        }

        return Storage::disk($disk)->url($this->image_path);
    }
}
