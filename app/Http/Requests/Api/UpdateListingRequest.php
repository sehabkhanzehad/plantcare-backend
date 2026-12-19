<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateListingRequest extends FormRequest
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
            'title' => ['sometimes', 'string', 'max:255'],
            'description' => ['sometimes', 'string', 'max:5000'],
            'price' => ['sometimes', 'integer', 'min:1'],
            'currency' => ['sometimes', 'string', 'size:3'],
            'category' => ['sometimes', 'string', Rule::in(config('plantcare.listing_categories'))],
            'condition' => ['sometimes', 'string', Rule::in(config('plantcare.listing_conditions'))],
            'quantity' => ['sometimes', 'integer', 'min:0', 'max:999'],
            'status' => ['sometimes', 'string', Rule::in(['active', 'sold', 'removed'])],
            'image_urls' => ['sometimes', 'array', 'min:1', 'max:8'],
            'image_urls.*' => ['required', 'url', 'max:2048'],
        ];
    }
}
