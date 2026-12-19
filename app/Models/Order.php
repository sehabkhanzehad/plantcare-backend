<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $listing_id
 * @property int $buyer_user_id
 * @property string $title
 * @property int $price
 * @property string $currency
 * @property string|null $image_url
 * @property string $seller_name
 * @property string $status
 * @property Carbon $placed_at
 */
#[Fillable([
    'listing_id',
    'buyer_user_id',
    'title',
    'price',
    'currency',
    'image_url',
    'seller_name',
    'status',
    'placed_at',
])]
class Order extends Model
{
    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'placed_at' => 'datetime',
        ];
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_user_id');
    }
}
