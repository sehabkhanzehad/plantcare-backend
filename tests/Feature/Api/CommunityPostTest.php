<?php

use App\Models\CommunityPost;
use App\Models\PostComment;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

test('posts index returns paginated posts with comment count', function () {
    $author = User::factory()->create();
    $post = CommunityPost::query()->create([
        'user_id' => $author->id,
        'title' => 'Yellow Monstera leaves',
        'body' => 'Help needed',
        'category' => 'Problem',
        'status' => 'active',
        'author_name' => $author->name,
    ]);
    PostComment::query()->create([
        'community_post_id' => $post->id,
        'user_id' => $author->id,
        'author_name' => $author->name,
        'body' => 'Try less water',
    ]);

    $response = $this->getJson('/api/posts?per_page=10');

    $response
        ->assertOk()
        ->assertJsonStructure([
            'data' => [['id', 'title', 'authorId', 'commentCount']],
            'meta' => ['current_page', 'last_page', 'total'],
        ])
        ->assertJsonPath('data.0.title', 'Yellow Monstera leaves')
        ->assertJsonPath('data.0.commentCount', 1);
});

test('posts index filters by resolution solved', function () {
    $author = User::factory()->create();
    $solved = CommunityPost::query()->create([
        'user_id' => $author->id,
        'title' => 'Solved post',
        'body' => 'Body',
        'category' => 'Question',
        'status' => 'active',
        'author_name' => $author->name,
        'accepted_comment_id' => 1,
    ]);
    CommunityPost::query()->create([
        'user_id' => $author->id,
        'title' => 'Open post',
        'body' => 'Body',
        'category' => 'Tip',
        'status' => 'active',
        'author_name' => $author->name,
    ]);

    $response = $this->getJson('/api/posts?resolution=solved');

    $response->assertOk();
    expect(collect($response->json('data'))->pluck('title')->all())->toBe(['Solved post']);
    expect($solved->id)->toBeInt();
});

test('authenticated user can create post', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $response = $this->postJson('/api/posts', [
        'title' => 'New tip',
        'body' => 'Water in the morning',
        'category' => 'Tip',
    ]);

    $response->assertCreated()->assertJsonPath('data.title', 'New tip');
    $this->assertDatabaseHas('community_posts', ['title' => 'New tip', 'user_id' => $user->id]);
});

test('user can comment on post', function () {
    $author = User::factory()->create();
    $commenter = User::factory()->create();
    $post = CommunityPost::query()->create([
        'user_id' => $author->id,
        'title' => 'Question',
        'body' => 'How often?',
        'category' => 'Question',
        'status' => 'active',
        'author_name' => $author->name,
    ]);

    Sanctum::actingAs($commenter);

    $response = $this->postJson("/api/posts/{$post->id}/comments", [
        'body' => 'Once a week works for me',
    ]);

    $response->assertCreated()->assertJsonPath('data.body', 'Once a week works for me');
});

test('non owner cannot accept answer', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $post = CommunityPost::query()->create([
        'user_id' => $owner->id,
        'title' => 'Q',
        'body' => 'B',
        'category' => 'Question',
        'status' => 'active',
        'author_name' => $owner->name,
    ]);
    $comment = PostComment::query()->create([
        'community_post_id' => $post->id,
        'user_id' => $other->id,
        'author_name' => $other->name,
        'body' => 'Answer',
    ]);

    Sanctum::actingAs($other);

    $this->postJson("/api/posts/{$post->id}/accept-comment", [
        'commentId' => (string) $comment->id,
    ])->assertForbidden();
});

test('owner cannot accept comment from another post', function () {
    $owner = User::factory()->create();
    $post = CommunityPost::query()->create([
        'user_id' => $owner->id,
        'title' => 'Q',
        'body' => 'B',
        'category' => 'Question',
        'status' => 'active',
        'author_name' => $owner->name,
    ]);
    $otherPost = CommunityPost::query()->create([
        'user_id' => $owner->id,
        'title' => 'Other',
        'body' => 'B',
        'category' => 'Tip',
        'status' => 'active',
        'author_name' => $owner->name,
    ]);
    $foreignComment = PostComment::query()->create([
        'community_post_id' => $otherPost->id,
        'user_id' => $owner->id,
        'author_name' => $owner->name,
        'body' => 'Wrong post',
    ]);

    Sanctum::actingAs($owner);

    $this->postJson("/api/posts/{$post->id}/accept-comment", [
        'commentId' => (string) $foreignComment->id,
    ])->assertNotFound();
});

test('post image upload requires auth', function () {
    Storage::fake('public');
    $file = UploadedFile::fake()->image('plant.jpg');

    $this->postJson('/api/post-images', ['image' => $file])->assertUnauthorized();
});