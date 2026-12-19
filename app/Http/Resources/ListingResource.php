<?php

namespace App\Http\Resources;

use App\Models\Listing;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Listing */
class ListingResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'price' => $this->price,
            'currency' => $this->currency,
            'category' => $this->category,
            'condition' => $this->condition,
            'imageUris' => $this->whenLoaded('images', fn () => $this->images->pluck('url')->values()->all(), []),
            'sellerId' => $this->user?->email ?? '',
            'sellerName' => $this->seller_name,
            'sellerType' => $this->seller_type,
            'isOfficialStore' => $this->is_official_store,
            'plantId' => $this->plant_id,
            'quantity' => $this->quantity,
            'status' => $this->status,
            'createdAt' => $this->created_at?->toIso8601String(),
            'updatedAt' => $this->updated_at?->toIso8601String(),
        ];
    }
}
