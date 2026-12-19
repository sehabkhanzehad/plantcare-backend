<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreListingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'price' => ['required', 'integer', 'min:1'],
            'currency' => ['sometimes', 'string', 'size:3'],
            'category' => ['required', 'string', Rule::in(config('plantcare.listing_categories'))],
            'condition' => ['required', 'string', Rule::in(config('plantcare.listing_conditions'))],
            'quantity' => ['sometimes', 'integer', 'min:1', 'max:999'],
            'image_urls' => ['required', 'array', 'min:1', 'max:8'],
            'image_urls.*' => ['required', 'url', 'max:2048'],
            'plant_id' => ['nullable', 'string', 'max:64'],
            'is_official_store' => ['sometimes', 'boolean'],
        ];
    }
}
