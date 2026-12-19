<?php

namespace Database\Seeders;

use App\Models\CommunityPost;
use App\Models\PostComment;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CommunitySeeder extends Seeder
{
    private const PHOTOS = [
        'photo-1614594975525-e45190c55d0b',
        'photo-1416879595882-3373a0480b5b',
        'photo-1593482892290-f54927ae2c78',
        'photo-1466692476868-aef1dfb1e735',
        'photo-1518531933037-91b2f5f229cc',
        'photo-1654318035076-f27470480d9c',
    ];

    /** @var list<string> */
    private const CATEGORIES = ['Problem', 'Tip', 'Question'];

    public function run(): void
    {
        if (! app()->environment('local') && ! env('SEED_COMMUNITY_DEMO', false)) {
            return;
        }

        DB::table('post_comments')->delete();
        DB::table('community_posts')->delete();

        $demo = User::query()->firstOrCreate(
            ['email' => 'user@gmail.com'],
            ['name' => 'Demo User', 'password' => 'password'],
        );

        $sellers = User::factory()->count(12)->create();
        $authors = collect([$demo, ...$sellers->all()]);

        $postCount = random_int(80, 120);
        $now = now();

        for ($i = 0; $i < $postCount; $i++) {
            $author = $authors->random();
            $category = self::CATEGORIES[array_rand(self::CATEGORIES)];
            $createdAt = $now->copy()->subDays(random_int(0, 90))->subHours(random_int(0, 23));

            $imageUrl = null;
            if (random_int(1, 100) <= 30) {
                $photo = self::PHOTOS[array_rand(self::PHOTOS)];
                $imageUrl = "https://images.unsplash.com/{$photo}?auto=format&fit=crop&w=800&q=80";
            }

            $post = CommunityPost::query()->create([
                'user_id' => $author->id,
                'title' => fake()->sentence(random_int(4, 8)),
                'body' => fake()->paragraph(random_int(2, 4)),
                'category' => $category,
                'image_url' => $imageUrl,
                'status' => 'active',
                'author_name' => $author->name,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);

            $commentTotal = random_int(1, 5);
            $commentIds = [];

            for ($c = 0; $c < $commentTotal; $c++) {
                $commentAuthor = $authors->random();
                $commentAt = $createdAt->copy()->addMinutes(random_int(30, 60 * 72));
                $comment = PostComment::query()->create([
                    'community_post_id' => $post->id,
                    'user_id' => $commentAuthor->id,
                    'author_name' => $commentAuthor->name,
                    'body' => fake()->sentence(random_int(8, 20)),
                    'created_at' => $commentAt,
                    'updated_at' => $commentAt,
                ]);
                $commentIds[] = $comment->id;
            }

            if (
                in_array($category, ['Problem', 'Question'], true)
                && random_int(1, 100) <= 25
                && $commentIds !== []
            ) {
                $post->update(['accepted_comment_id' => $commentIds[array_rand($commentIds)]]);
            }
        }
    }
}