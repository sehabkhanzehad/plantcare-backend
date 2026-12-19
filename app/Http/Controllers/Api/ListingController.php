<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreListingRequest;
use App\Http\Requests\Api\UpdateListingRequest;
use App\Http\Resources\ListingResource;
use App\Http\Resources\OrderResource;
use App\Models\Listing;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ListingController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = min(50, max(1, (int) $request->query('per_page', 24)));
        $status = $request->query('status', 'active');
        $seller = $request->query('seller', 'all');

        $query = Listing::query()
            ->with(['images', 'user'])
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->when($request->filled('category'), fn ($q) => $q->where('category', $request->string('category')))
            ->when($seller === 'store', fn ($q) => $q->where('is_official_store', true))
            ->when($seller === 'users', fn ($q) => $q->where('is_official_store', false))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%'.$request->string('q').'%';
                $q->where(function ($inner) use ($term) {
                    $inner->where('title', 'like', $term)
                        ->orWhere('description', 'like', $term)
                        ->orWhere('seller_name', 'like', $term)
                        ->orWhere('category', 'like', $term);
                });
            })
            ->orderByDesc('created_at');

        return ListingResource::collection($query->paginate($perPage));
    }

    public function show(Listing $listing): ListingResource
    {
        $listing->load(['images', 'user']);

        return new ListingResource($listing);
    }

    public function store(StoreListingRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $isOfficial = $request->boolean('is_official_store') && $user->role() === 'admin';

        if ($request->boolean('is_official_store') && $user->role() !== 'admin') {
            return response()->json(['message' => 'Only admins can create store listings.'], 403);
        }

        $listing = DB::transaction(function () use ($request, $user, $isOfficial) {
            $listing = Listing::query()->create([
                'user_id' => $user->id,
                'title' => $request->string('title')->value(),
                'description' => $request->string('description')->value(),
                'price' => $request->integer('price'),
                'currency' => $request->string('currency')->value() ?: 'BDT',
                'category' => $request->string('category')->value(),
                'condition' => $request->string('condition')->value(),
                'quantity' => $request->integer('quantity', 1),
                'status' => 'active',
                'is_official_store' => $isOfficial,
                'seller_type' => $isOfficial ? 'store' : 'user',
                'seller_name' => $isOfficial ? (string) config('plantcare.store_name') : $user->name,
                'plant_id' => $request->input('plant_id'),
            ]);

            $this->syncImages($listing, $request->input('image_urls', []));

            return $listing;
        });

        $listing->load(['images', 'user']);

        return (new ListingResource($listing))->response()->setStatusCode(201);
    }

    public function update(UpdateListingRequest $request, Listing $listing): ListingResource|JsonResponse
    {
        Gate::authorize('update', $listing);

        DB::transaction(function () use ($request, $listing) {
            $listing->fill($request->safe()->except(['image_urls']));
            $listing->save();

            if ($request->has('image_urls')) {
                $this->syncImages($listing, $request->input('image_urls', []));
            }
        });

        $listing->load(['images', 'user']);

        return new ListingResource($listing);
    }

    public function destroy(Request $request, Listing $listing): JsonResponse
    {
        Gate::authorize('delete', $listing);

        $listing->update(['status' => 'removed']);

        return response()->json(['message' => 'Listing removed']);
    }

    public function purchase(Request $request, Listing $listing): JsonResponse
    {
        Gate::authorize('purchase', $listing);

        /** @var User $user */
        $user = $request->user();

        $result = DB::transaction(function () use ($listing, $user) {
            $locked = Listing::query()->lockForUpdate()->find($listing->id);
            if ($locked === null || $locked->status !== 'active' || $locked->quantity < 1) {
                return null;
            }

            $locked->load(['images', 'user']);
            $imageUrl = $locked->images->first()?->url;

            $order = Order::query()->create([
                'listing_id' => $locked->id,
                'buyer_user_id' => $user->id,
                'title' => $locked->title,
                'price' => $locked->price,
                'currency' => $locked->currency,
                'image_url' => $imageUrl,
                'seller_name' => $locked->seller_name,
                'status' => 'placed',
                'placed_at' => now(),
            ]);

            $nextQuantity = $locked->quantity - 1;
            $locked->update([
                'quantity' => $nextQuantity,
                'status' => $nextQuantity <= 0 ? 'sold' : $locked->status,
            ]);

            $order->load('buyer');

            return $order;
        });

        if ($result === null) {
            return response()->json(['message' => 'This listing is no longer available.'], 422);
        }

        return response()->json([
            'order' => new OrderResource($result),
            'orderId' => (string) $result->id,
        ], 201);
    }

    public function myListings(Request $request): AnonymousResourceCollection
    {
        /** @var User $user */
        $user = $request->user();

        $query = Listing::query()
            ->with(['images', 'user'])
            ->where('status', '!=', 'removed')
            ->where(function ($q) use ($user) {
                $q->where('user_id', $user->id);
                if ($user->role() === 'admin') {
                    $q->orWhere('is_official_store', true);
                }
            })
            ->orderByDesc('created_at');

        return ListingResource::collection($query->paginate(50));
    }

    public function myOrders(Request $request): AnonymousResourceCollection
    {
        /** @var User $user */
        $user = $request->user();

        $orders = Order::query()
            ->with('buyer')
            ->where('buyer_user_id', $user->id)
            ->orderByDesc('placed_at')
            ->paginate(50);

        return OrderResource::collection($orders);
    }

    /**
     * @param  list<string>  $urls
     */
    private function syncImages(Listing $listing, array $urls): void
    {
        $listing->images()->delete();
        foreach (array_values($urls) as $index => $url) {
            $listing->images()->create([
                'url' => $url,
                'sort_order' => $index,
            ]);
        }
    }
}
