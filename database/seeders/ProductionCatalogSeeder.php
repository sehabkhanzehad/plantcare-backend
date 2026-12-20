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

    private const EXTRA_USER_COUNT = 4;

    public function run(): void
    {
        DB::table('listing_images')->delete();
        DB::table('orders')->delete();
        DB::table('listings')->delete();
        DB::table('post_comments')->delete();
        DB::table('community_posts')->delete();

        $admin = User::query()->firstOrCreate(
            ['email' => config('plantcare.admin_email')],
            ['name' => 'PlantCare Admin', 'password' => 'password'],
        );

        $demo = User::query()->firstOrCreate(
            ['email' => 'user@gmail.com'],
            ['name' => 'Demo User', 'password' => 'password'],
        );

        $extraUsers = User::factory()->count(self::EXTRA_USER_COUNT)->create();
        $sellers = collect([$admin, $demo, ...$extraUsers->all()]);
        $authors = $sellers;

        $this->seedListings($admin, $sellers);
        $this->seedPosts($authors);
    }

    /**
     * @param  Collection<int, User>  $sellers
     */
    private function seedListings(User $admin, Collection $sellers): void
    {
        $categories = config('plantcare.listing_categories');
        $conditions = config('plantcare.listing_conditions');
        $storeName = (string) config('plantcare.store_name');

        for ($i = 0; $i < self::LISTING_COUNT; $i++) {
            $isStore = $i % 5 === 0;
            $seller = $isStore ? $admin : $sellers->random();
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
            $createdAt = now()->subDays(random_int(0, 60))->subHours(random_int(0, 23));

            $listing = Listing::query()->create([
                'user_id' => $seller->id,
                'title' => $title,
                'description' => fake()->paragraph(2),
                'price' => $price,
                'currency' => 'BDT',
                'category' => $category,
                'condition' => $condition,
                'quantity' => $isStore ? random_int(3, 15) : random_int(1, 3),
                'status' => 'active',
                'is_official_store' => $isStore,
                'seller_type' => $isStore ? 'store' : 'user',
                'seller_name' => $isStore ? $storeName : $seller->name,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);

            $pool = self::PHOTO_POOL;
            shuffle($pool);
            $imageCount = min(3, count($pool));

            foreach (array_slice($pool, 0, $imageCount) as $sort => $photoId) {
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
        $now = now();

        for ($i = 0; $i < self::POST_COUNT; $i++) {
            $author = $authors->random();
            $category = self::POST_CATEGORIES[$i % count(self::POST_CATEGORIES)];
            $createdAt = $now->copy()->subDays(random_int(0, 60))->subHours(random_int(0, 23));

            $imageUrl = null;
            if ($i % 4 === 0) {
                $photo = self::PHOTO_POOL[$i % count(self::PHOTO_POOL)];
                $imageUrl = $this->unsplashUrl($photo);
            }

            $post = CommunityPost::query()->create([
                'user_id' => $author->id,
                'title' => fake()->sentence(random_int(4, 8)),
                'body' => fake()->paragraph(random_int(2, 3)),
                'category' => $category,
                'image_url' => $imageUrl,
                'status' => 'active',
                'author_name' => $author->name,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);

            $commentTotal = random_int(1, 3);
            $commentIds = [];

            for ($c = 0; $c < $commentTotal; $c++) {
                $commentAuthor = $authors->random();
                $commentAt = $createdAt->copy()->addMinutes(random_int(30, 60 * 48));
                $comment = PostComment::query()->create([
                    'community_post_id' => $post->id,
                    'user_id' => $commentAuthor->id,
                    'author_name' => $commentAuthor->name,
                    'body' => fake()->sentence(random_int(8, 18)),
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