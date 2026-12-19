<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $user_id
 * @property string $title
 * @property string $description
 * @property int $price
 * @property string $currency
 * @property string $category
 * @property string $condition
 * @property int $quantity
 * @property string $status
 * @property bool $is_official_store
 * @property string $seller_type
 * @property string $seller_name
 * @property string|null $plant_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'user_id',
    'title',
    'description',
    'price',
    'currency',
    'category',
    'condition',
    'quantity',
    'status',
    'is_official_store',
    'seller_type',
    'seller_name',
    'plant_id',
])]
class Listing extends Model
{
    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'quantity' => 'integer',
            'is_official_store' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ListingImage::class)->orderBy('sort_order');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
