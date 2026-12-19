<?php

namespace App\Http\Resources;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Order */
class OrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'listingId' => (string) $this->listing_id,
            'title' => $this->title,
            'price' => $this->price,
            'currency' => $this->currency,
            'imageUri' => $this->image_url,
            'sellerName' => $this->seller_name,
            'buyerId' => $this->buyer?->email ?? '',
            'buyerName' => $this->buyer?->name ?? '',
            'buyerEmail' => $this->buyer?->email ?? '',
            'status' => $this->status,
            'placedAt' => $this->placed_at->toIso8601String(),
        ];
    }
}
