<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\UploadListingImageRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;

class ListingImageController extends Controller
{
    public function store(UploadListingImageRequest $request): JsonResponse
    {
        $path = $request->file('image')->store('listings', 'public');
        $url = Storage::disk('public')->url($path);

        return response()->json(['url' => $url], 201);
    }
}
