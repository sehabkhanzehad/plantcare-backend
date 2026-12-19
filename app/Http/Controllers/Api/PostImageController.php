<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\UploadPostImageRequest;
use Illuminate\Http\JsonResponse;

class PostImageController extends Controller
{
    public function store(UploadPostImageRequest $request): JsonResponse
    {
        $path = $request->file('image')->store('posts', 'public');
        $url = url('storage/'.$path);

        return response()->json(['url' => $url], 201);
    }
}