<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\UploadPostImageRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;

class PostImageController extends Controller
{
    public function store(UploadPostImageRequest $request): JsonResponse
    {
        $path = $request->file('image')->store('posts', 'public');
        $url = Storage::disk('public')->url($path);

        return response()->json(['url' => $url], 201);
    }
}