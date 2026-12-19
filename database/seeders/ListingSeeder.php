<?php

namespace Database\Seeders;

use App\Models\Listing;
use App\Models\ListingImage;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ListingSeeder extends Seeder
{
    /** Unsplash photo paths (plants, pots, tools, seeds). */
    private const PHOTO_POOL = [
        'photo-1614594975525-e45190c55d0b',
        'photo-1416879595882-3373a0480b5b',
        'photo-1485955900006-10f4d324d2a0a',
        'photo-1593482892290-f54927ae2c78',
        'photo-1585320806297-9794b3e4eeae',
        'photo-1464226184884-fa280b87c399',
        'photo-1501004318641-b39e6451bec6',
        'photo-1593691509543-c55fb32e5cee',
        'photo-1485955900006-10f4d324d411',
        'photo-1466692476868-aef1dfb1e735',
        'photo-1459411550354-6ebbf8dfd6d7',
        'photo-1509428707120-9f3e5028f06e',
        'photo-1518531933037-91b2f5f229cc',
        'photo-1520412267301-56607a338a22',
        'photo-1523340285184-64b339c251f5',
        'photo-1530789256588-582c481c54f2',
        'photo-1545241047-70869a89a523',
        'photo-1550572017-edd226b36659',
        'photo-1556228578-8c89f6d2816a',
        'photo-1563563807-567206f7c0f3',
        'photo-1572688484439-313a61227e0c',
        'photo-1582793982799-8ca46409b310',
        'photo-1585320806297-9794b3e4eeae',
        'photo-1592150621744-aca7b61ac9f5',
        'photo-1594736797933-d0f26cfc5967',
        'photo-1600418668497-02aa4bcefc1c',
        'photo-1608231741391-66f1d8a5c5b9',
        'photo-1611262588024-d12430b6aeee',
        'photo-1623276799801-6c262c9a1217',
        'photo-1632207691142-33eeaa20f7a5',
        'photo-1644452183276-8b5ebb8d8142',
        'photo-1654318035076-f27470480d9c',
        'photo-1662365974229-40e6aeac7609',
        'photo-1672572190281-0294dd20e472',
        'photo-1682390153930-b0fbf37c47ff',
        'photo-1694277156871-cb3db29b8baf',
        'photo-1696452032330-8fbd1332c8fd',
        'photo-1703513891446-50dbe7c7ea79',
        'photo-1710291095058-ad105115ec77',
        'photo-1720378046312-4d9b64e0f6a7',
        'photo-1721948346118-45a933f2fe4b',
        'photo-1731354996477-4a1e5c666e32',
    ];

    private const TITLES = [
        'Indoor' => ['Monstera deliciosa', 'Snake plant', 'Pothos golden', 'ZZ plant', 'Peace lily', 'Rubber plant', 'Fiddle leaf fig', 'Philodendron brasil'],
        'Outdoor' => ['Rose bush', 'Lavender pot', 'Tomato seedling', 'Hydrangea', 'Garden fern', 'Citrus sapling', 'Hostas cluster', 'Sunflower kit'],
        'Seeds' => ['Basil seeds', 'Mint seeds', 'Cherry tomato seeds', 'Wildflower mix', 'Chili pepper seeds', 'Parsley pack', 'Cilantro heirloom', 'Microgreens mix'],
        'Pots' => ['Terracotta set', 'Ceramic planter', 'Self-watering pot', 'Hanging basket', 'Concrete bowl', 'Glazed orchid pot', 'Bamboo planter', 'Mini succulent pots'],
        'Tools' => ['Pruning shears', 'Misting bottle', 'Soil scoop', 'Moisture meter', 'Repotting mat', 'Plant stakes', 'Organic potting mix', 'Grow light bulb'],
    ];

    public function run(): void
    {
        if (! app()->environment('local') && ! env('SEED_SHOP_DEMO', false)) {
            return;
        }

        DB::table('listing_images')->delete();
        DB::table('orders')->delete();
        DB::table('listings')->delete();

        $admin = User::query()->firstOrCreate(
            ['email' => config('plantcare.admin_email')],
            ['name' => 'PlantCare Admin', 'password' => 'password'],
        );

        $sellers = User::factory()->count(12)->create();
        $sellers->push(User::query()->firstOrCreate(
            ['email' => 'user@gmail.com'],
            ['name' => 'Demo User', 'password' => 'password'],
        ));

        $categories = config('plantcare.listing_categories');
        $conditions = config('plantcare.listing_conditions');
        $storeName = (string) config('plantcare.store_name');
        $now = now()->timestamp;

        for ($i = 0; $i < 300; $i++) {
            $isStore = $i % 7 === 0;
            $seller = $isStore ? $admin : $sellers->random();
            $category = $categories[array_rand($categories)];
            $condition = $conditions[array_rand($conditions)];
            $titleBase = self::TITLES[$category][array_rand(self::TITLES[$category])];
            $title = $titleBase.' #'.($i + 1);

            $priceRanges = [
                'Indoor' => [350, 4500],
                'Outdoor' => [250, 3200],
                'Seeds' => [80, 450],
                'Pots' => [200, 2800],
                'Tools' => [150, 2200],
            ];
            [$minP, $maxP] = $priceRanges[$category];
            $price = random_int($minP, $maxP);

            $createdAt = now()->subDays(random_int(0, 90))->subHours(random_int(0, 23));

            $listing = Listing::query()->create([
                'user_id' => $seller->id,
                'title' => $title,
                'description' => fake()->paragraph(2),
                'price' => $price,
                'currency' => 'BDT',
                'category' => $category,
                'condition' => $condition,
                'quantity' => $isStore ? random_int(3, 25) : random_int(1, 4),
                'status' => 'active',
                'is_official_store' => $isStore,
                'seller_type' => $isStore ? 'store' : 'user',
                'seller_name' => $isStore ? $storeName : $seller->name,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);

            $imageCount = random_int(2, 4);
            $pool = self::PHOTO_POOL;
            shuffle($pool);
            $picked = array_slice($pool, 0, $imageCount);

            foreach ($picked as $sort => $photoId) {
                ListingImage::query()->create([
                    'listing_id' => $listing->id,
                    'url' => $this->unsplashUrl($photoId),
                    'sort_order' => $sort,
                ]);
            }
        }
    }

    private function unsplashUrl(string $photoId): string
    {
        return "https://images.unsplash.com/{$photoId}?auto=format&fit=crop&w=800&q=80";
    }
}
