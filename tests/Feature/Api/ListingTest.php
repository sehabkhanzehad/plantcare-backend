<?php

use App\Models\Listing;
use App\Models\ListingImage;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

test('listings index returns paginated active listings', function () {
    $seller = User::factory()->create();
    $listing = Listing::query()->create([
        'user_id' => $seller->id,
        'title' => 'Test Monstera',
        'description' => 'Beautiful plant',
        'price' => 500,
        'currency' => 'BDT',
        'category' => 'Indoor',
        'condition' => 'Healthy',
        'quantity' => 2,
        'status' => 'active',
        'is_official_store' => false,
        'seller_type' => 'user',
        'seller_name' => $seller->name,
    ]);
    ListingImage::query()->create([
        'listing_id' => $listing->id,
        'url' => 'https://images.unsplash.com/photo-1',
        'sort_order' => 0,
    ]);

    $response = $this->getJson('/api/listings?per_page=10');

    $response
        ->assertOk()
        ->assertJsonStructure([
            'data' => [['id', 'title', 'imageUris', 'sellerId']],
            'meta' => ['current_page', 'last_page', 'total'],
        ])
        ->assertJsonPath('data.0.title', 'Test Monstera');
});

test('authenticated user can create listing with image urls', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $response = $this->postJson('/api/listings', [
        'title' => 'My pothos',
        'description' => 'Healthy cutting',
        'price' => 400,
        'category' => 'Indoor',
        'condition' => 'Healthy',
        'quantity' => 1,
        'image_urls' => [
            'https://images.unsplash.com/photo-test-1',
            'https://images.unsplash.com/photo-test-2',
        ],
    ]);

    $response->assertCreated()->assertJsonPath('data.imageUris', [
        'https://images.unsplash.com/photo-test-1',
        'https://images.unsplash.com/photo-test-2',
    ]);

    $this->assertDatabaseHas('listings', ['title' => 'My pothos', 'user_id' => $user->id]);
});

test('non owner cannot update listing', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $listing = Listing::query()->create([
        'user_id' => $owner->id,
        'title' => 'Owned',
        'description' => 'Test',
        'price' => 100,
        'currency' => 'BDT',
        'category' => 'Indoor',
        'condition' => 'Healthy',
        'quantity' => 1,
        'status' => 'active',
        'is_official_store' => false,
        'seller_type' => 'user',
        'seller_name' => $owner->name,
    ]);

    Sanctum::actingAs($other);

    $this->patchJson("/api/listings/{$listing->id}", ['title' => 'Hacked'])->assertForbidden();
});

test('purchase decrements quantity and creates order', function () {
    $seller = User::factory()->create();
    $buyer = User::factory()->create();
    $listing = Listing::query()->create([
        'user_id' => $seller->id,
        'title' => 'Buy me',
        'description' => 'Nice',
        'price' => 300,
        'currency' => 'BDT',
        'category' => 'Indoor',
        'condition' => 'Healthy',
        'quantity' => 2,
        'status' => 'active',
        'is_official_store' => false,
        'seller_type' => 'user',
        'seller_name' => $seller->name,
    ]);
    ListingImage::query()->create([
        'listing_id' => $listing->id,
        'url' => 'https://example.com/img.jpg',
        'sort_order' => 0,
    ]);

    Sanctum::actingAs($buyer);

    $this->postJson("/api/listings/{$listing->id}/purchase")
        ->assertCreated()
        ->assertJsonStructure(['orderId', 'order']);

    expect($listing->fresh()->quantity)->toBe(1);
    $this->assertDatabaseHas('orders', ['listing_id' => $listing->id, 'buyer_user_id' => $buyer->id]);
});

test('listing image upload requires authentication', function () {
    Storage::fake('public');
    $file = UploadedFile::fake()->image('plant.jpg');

    $this->postJson('/api/listing-images', ['image' => $file])->assertUnauthorized();
});

test('authenticated user can upload listing image', function () {
    Storage::fake('public');
    $user = User::factory()->create();
    Sanctum::actingAs($user);
    $file = UploadedFile::fake()->image('plant.jpg');

    $response = $this->post('/api/listing-images', ['image' => $file], [
        'Accept' => 'application/json',
    ]);

    $response->assertCreated()->assertJsonStructure(['url']);
});
