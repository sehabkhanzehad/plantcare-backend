<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\UploadListingImageRequest;
use Illuminate\Http\JsonResponse;

class ListingImageController extends Controller
{
    public function store(UploadListingImageRequest $request): JsonResponse
    {
        $path = $request->file('image')->store('listings', 'public');
        $url = url('storage/'.$path);

        return response()->json(['url' => $url], 201);
    }
}
