<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StorePostCommentRequest;
use App\Http\Resources\PostCommentResource;
use App\Models\CommunityPost;
use App\Models\PostComment;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PostCommentController extends Controller
{
    public function index(CommunityPost $post): AnonymousResourceCollection
    {
        if ($post->status !== 'active') {
            abort(404);
        }

        $comments = $post->comments()
            ->with('user')
            ->orderBy('created_at')
            ->get();

        return PostCommentResource::collection($comments);
    }

    public function store(StorePostCommentRequest $request, CommunityPost $post): JsonResponse
    {
        if ($post->status !== 'active') {
            abort(404);
        }

        /** @var User $user */
        $user = $request->user();

        $comment = PostComment::query()->create([
            'community_post_id' => $post->id,
            'user_id' => $user->id,
            'author_name' => $user->name,
            'body' => $request->string('body')->value(),
        ]);

        $comment->load('user');

        return (new PostCommentResource($comment))
            ->response()
            ->setStatusCode(201);
    }
}