<?php

namespace Database\Seeders;

use App\Models\CommunityPost;
use App\Models\Listing;
use App\Models\ListingImage;
use App\Models\PostComment;
use App\Models\User;
use Database\Seeders\Concerns\SeedsPlantCareCatalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ProductionCatalogSeeder extends Seeder
{
    use SeedsPlantCareCatalog;

    private const LISTING_COUNT = 25;

    private const POST_COUNT = 25;

    public function run(): void
    {
        DB::table('listing_images')->delete();
        DB::table('orders')->delete();
        DB::table('listings')->delete();
        DB::table('post_comments')->delete();
        DB::table('community_posts')->delete();

        $sellers = $this->seedUsers();

        $this->seedListings($sellers->firstWhere('email', config('plantcare.admin_email')), $sellers);
        $this->seedPosts($sellers);
    }

    /**
     * @return Collection<int, User>
     */
    private function seedUsers(): Collection
    {
        $admin = User::query()->firstOrCreate(
            ['email' => config('plantcare.admin_email')],
            ['name' => 'PlantCare Admin', 'password' => 'password'],
        );

        $demo = User::query()->firstOrCreate(
            ['email' => 'user@gmail.com'],
            ['name' => 'Demo User', 'password' => 'password'],
        );

        $users = collect([$admin, $demo]);

        foreach (self::EXTRA_SELLERS as $seller) {
            $users->push(User::query()->firstOrCreate(
                ['email' => $seller['email']],
                ['name' => $seller['name'], 'password' => 'password'],
            ));
        }

        return $users;
    }

    /**
     * @param  Collection<int, User>  $sellers
     */
    private function seedListings(?User $admin, Collection $sellers): void
    {
        if ($admin === null) {
            return;
        }

        $categories = config('plantcare.listing_categories');
        $conditions = config('plantcare.listing_conditions');
        $storeName = (string) config('plantcare.store_name');
        $sellerList = $sellers->values();

        for ($i = 0; $i < self::LISTING_COUNT; $i++) {
            $isStore = $i % 5 === 0;
            $seller = $isStore ? $admin : $sellerList[($i + 1) % $sellerList->count()];
            $category = $categories[$i % count($categories)];
            $condition = $conditions[$i % count($conditions)];
            $titleOptions = self::LISTING_TITLES[$category] ?? self::LISTING_TITLES['Indoor'];
            $title = $titleOptions[$i % count($titleOptions)].' #'.($i + 1);

            $priceRanges = [
                'Indoor' => [350, 4500],
                'Outdoor' => [250, 3200],
                'Seeds' => [80, 450],
                'Pots' => [200, 2800],
                'Tools' => [150, 2200],
            ];
            [$minP, $maxP] = $priceRanges[$category] ?? [200, 2000];
            $price = random_int($minP, $maxP);
            $createdAt = now()->subDays($i % 60)->subHours($i % 24);
            $description = self::LISTING_DESCRIPTIONS[$i % count(self::LISTING_DESCRIPTIONS)];

            $listing = Listing::query()->create([
                'user_id' => $seller->id,
                'title' => $title,
                'description' => $description,
                'price' => $price,
                'currency' => 'BDT',
                'category' => $category,
                'condition' => $condition,
                'quantity' => $isStore ? 5 + ($i % 10) : 1 + ($i % 3),
                'status' => 'active',
                'is_official_store' => $isStore,
                'seller_type' => $isStore ? 'store' : 'user',
                'seller_name' => $isStore ? $storeName : $seller->name,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);

            $imageCount = min(3, count(self::PHOTO_POOL));
            $poolSize = count(self::PHOTO_POOL);

            for ($sort = 0; $sort < $imageCount; $sort++) {
                $photoId = self::PHOTO_POOL[($i + $sort) % $poolSize];
                ListingImage::query()->create([
                    'listing_id' => $listing->id,
                    'url' => $this->unsplashUrl($photoId),
                    'sort_order' => $sort,
                ]);
            }
        }
    }

    /**
     * @param  Collection<int, User>  $authors
     */
    private function seedPosts(Collection $authors): void
    {
        $authorList = $authors->values();
        $now = now();

        for ($i = 0; $i < self::POST_COUNT; $i++) {
            $author = $authorList[$i % $authorList->count()];
            $category = self::POST_CATEGORIES[$i % count(self::POST_CATEGORIES)];
            $createdAt = $now->copy()->subDays($i % 60)->subHours($i % 24);

            $imageUrl = null;
            if ($i % 4 === 0) {
                $photo = self::PHOTO_POOL[$i % count(self::PHOTO_POOL)];
                $imageUrl = $this->unsplashUrl($photo);
            }

            $post = CommunityPost::query()->create([
                'user_id' => $author->id,
                'title' => self::POST_TITLES[$i % count(self::POST_TITLES)],
                'body' => self::POST_BODIES[$i % count(self::POST_BODIES)],
                'category' => $category,
                'image_url' => $imageUrl,
                'status' => 'active',
                'author_name' => $author->name,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);

            $commentTotal = 1 + ($i % 3);
            $commentIds = [];

            for ($c = 0; $c < $commentTotal; $c++) {
                $commentAuthor = $authorList[($i + $c + 1) % $authorList->count()];
                $commentAt = $createdAt->copy()->addHours(2 + ($c * 6));
                $comment = PostComment::query()->create([
                    'community_post_id' => $post->id,
                    'user_id' => $commentAuthor->id,
                    'author_name' => $commentAuthor->name,
                    'body' => self::COMMENT_BODIES[($i + $c) % count(self::COMMENT_BODIES)],
                    'created_at' => $commentAt,
                    'updated_at' => $commentAt,
                ]);
                $commentIds[] = $comment->id;
            }

            if (
                in_array($category, ['Problem', 'Question'], true)
                && $i % 5 === 0
                && $commentIds !== []
            ) {
                $post->update(['accepted_comment_id' => $commentIds[0]]);
            }
        }
    }
}