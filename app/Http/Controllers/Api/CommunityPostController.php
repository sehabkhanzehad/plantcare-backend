<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\AcceptPostCommentRequest;
use App\Http\Requests\Api\StoreCommunityPostRequest;
use App\Http\Requests\Api\UpdateCommunityPostRequest;
use App\Http\Resources\CommunityPostResource;
use App\Models\CommunityPost;
use App\Models\PostComment;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class CommunityPostController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = min(50, max(1, (int) $request->query('per_page', 20)));
        $resolution = $request->query('resolution', 'all');

        $query = CommunityPost::query()
            ->with(['user', 'acceptedComment'])
            ->withCount('comments')
            ->where('status', 'active')
            ->when($request->filled('category'), fn ($q) => $q->where('category', $request->string('category')))
            ->when($resolution === 'solved', fn ($q) => $q->whereNotNull('accepted_comment_id'))
            ->when($resolution === 'open', fn ($q) => $q->whereNull('accepted_comment_id'))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%'.$request->string('q').'%';
                $q->where(function ($inner) use ($term) {
                    $inner->where('title', 'like', $term)
                        ->orWhere('body', 'like', $term)
                        ->orWhere('author_name', 'like', $term)
                        ->orWhere('category', 'like', $term);
                });
            })
            ->orderByDesc('created_at');

        return CommunityPostResource::collection($query->paginate($perPage));
    }

    public function show(CommunityPost $post): CommunityPostResource
    {
        if ($post->status !== 'active') {
            abort(404);
        }

        $post->load(['user', 'acceptedComment'])->loadCount('comments');

        return new CommunityPostResource($post);
    }

    public function store(StoreCommunityPostRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $post = CommunityPost::query()->create([
            'user_id' => $user->id,
            'title' => $request->string('title')->value(),
            'body' => $request->string('body')->value(),
            'category' => $request->string('category')->value(),
            'image_url' => $request->input('image_url'),
            'status' => 'active',
            'author_name' => $user->name,
        ]);

        $post->load(['user', 'acceptedComment'])->loadCount('comments');

        return (new CommunityPostResource($post))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateCommunityPostRequest $request, CommunityPost $post): CommunityPostResource
    {
        Gate::authorize('update', $post);

        $post->fill($request->only(['title', 'body', 'category', 'image_url']));
        $post->save();
        $post->load(['user', 'acceptedComment'])->loadCount('comments');

        return new CommunityPostResource($post);
    }

    public function destroy(CommunityPost $post): JsonResponse
    {
        Gate::authorize('delete', $post);

        $post->update(['status' => 'removed']);

        return response()->json(['message' => 'Post removed.']);
    }

    public function report(Request $request, CommunityPost $post): JsonResponse
    {
        if ($post->status !== 'active') {
            abort(404);
        }

        $post->update(['reported_at' => now()]);

        return response()->json(['message' => 'Post reported.']);
    }

    public function acceptComment(AcceptPostCommentRequest $request, CommunityPost $post): CommunityPostResource
    {
        Gate::authorize('acceptAnswer', $post);

        $commentId = (int) $request->string('commentId')->value();
        $comment = PostComment::query()
            ->where('community_post_id', $post->id)
            ->whereKey($commentId)
            ->firstOrFail();

        $post->update(['accepted_comment_id' => $comment->id]);
        $post->load(['user', 'acceptedComment'])->loadCount('comments');

        return new CommunityPostResource($post);
    }
}