<?php

namespace App\Models;

use App\Enums\ProductUnit;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

#[Fillable([
    'category_id', 'grade_id', 'vendor_id', 'name', 'slug', 'description', 'price',
    'stock_quantity', 'pack_size', 'unit', 'weight_kg', 'is_active', 'is_featured',
])]
class Product extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'stock_quantity' => 'integer',
            'pack_size' => 'decimal:2',
            'unit' => ProductUnit::class,
            'weight_kg' => 'decimal:3',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
        ];
    }

    /**
     * e.g. "4 L", "1 Kg", "500 ml", "1 pcs".
     */
    public function getQuantityLabelAttribute(): string
    {
        $size = rtrim(rtrim((string) $this->pack_size, '0'), '.') ?: '0';

        return trim($size.' '.($this->unit?->shortLabel() ?? ''));
    }

    protected static function booted(): void
    {
        static::creating(function (Product $product): void {
            if (empty($product->slug)) {
                $product->slug = Str::slug($product->name);
            }
        });

        // Soft delete keeps order history (FK RESTRICT). Clear carts so shoppers don't keep dead items.
        static::deleting(function (Product $product): void {
            if ($product->isForceDeleting()) {
                return;
            }

            $product->cartItems()->delete();
            $product->is_active = false;
            // Free slug so a new product can reuse the same name/slug.
            $product->slug = $product->slug.'__deleted_'.$product->id;
        });
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function grade(): BelongsTo
    {
        return $this->belongsTo(Grade::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('sort_order')->orderBy('id');
    }

    public function defaultVariant(): ?ProductVariant
    {
        if ($this->relationLoaded('variants')) {
            return $this->variants->firstWhere('is_default', true) ?? $this->variants->first();
        }

        return $this->variants()->orderByDesc('is_default')->orderBy('sort_order')->first();
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'vendor_id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    public function primaryImage(): HasMany
    {
        return $this->hasMany(ProductImage::class)->where('is_primary', true);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function cartItems(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    public function primaryListingImage(): ?ProductImage
    {
        if (! $this->relationLoaded('images')) {
            $this->load('images');
        }

        return $this->images->firstWhere('is_primary', true) ?? $this->images->first();
    }
}
