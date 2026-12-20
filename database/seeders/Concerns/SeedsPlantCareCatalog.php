<?php

namespace Database\Seeders\Concerns;

trait SeedsPlantCareCatalog
{
    /** @var list<string> */
    protected const PHOTO_POOL = [
        'photo-1614594975525-e45190c55d0b',
        'photo-1416879595882-3373a0480b5b',
        'photo-1485955900006-10f4d324d2a0a',
        'photo-1593482892290-f54927ae2c78',
        'photo-1585320806297-9794b3e4eeae',
        'photo-1464226184884-fa280b87c399',
        'photo-1501004318641-b39e6451bec6',
        'photo-1593691509543-c55fb32e5cee',
        'photo-1466692476868-aef1dfb1e735',
        'photo-1459411550354-6ebbf8dfd6d7',
        'photo-1518531933037-91b2f5f229cc',
        'photo-1520412267301-56607a338a22',
        'photo-1545241047-70869a89a523',
        'photo-1556228578-8c89f6d2816a',
        'photo-1563563807-567206f7c0f3',
        'photo-1600418668497-02aa4bcefc1c',
        'photo-1623276799801-6c262c9a1217',
        'photo-1682390153930-b0fbf37c47ff',
    ];

    /** @var array<string, list<string>> */
    protected const LISTING_TITLES = [
        'Indoor' => ['Monstera deliciosa', 'Snake plant', 'Pothos golden', 'ZZ plant', 'Peace lily'],
        'Outdoor' => ['Rose bush', 'Lavender pot', 'Tomato seedling', 'Hydrangea', 'Garden fern'],
        'Seeds' => ['Basil seeds', 'Mint seeds', 'Cherry tomato seeds', 'Wildflower mix', 'Chili pepper seeds'],
        'Pots' => ['Terracotta set', 'Ceramic planter', 'Self-watering pot', 'Hanging basket', 'Concrete bowl'],
        'Tools' => ['Pruning shears', 'Misting bottle', 'Soil scoop', 'Moisture meter', 'Repotting mat'],
    ];

    /** @var list<string> */
    protected const POST_CATEGORIES = ['Problem', 'Tip', 'Question'];

    /** @var list<array{name: string, email: string}> */
    protected const EXTRA_SELLERS = [
        ['name' => 'Riya Plants', 'email' => 'seller1@plantcare.app'],
        ['name' => 'Green Corner BD', 'email' => 'seller2@plantcare.app'],
        ['name' => 'Leaf & Soil', 'email' => 'seller3@plantcare.app'],
        ['name' => 'Urban Jungle', 'email' => 'seller4@plantcare.app'],
    ];

    /** @var list<string> */
    protected const LISTING_DESCRIPTIONS = [
        'Healthy plant from a smoke-free home. Pickup or local meetup available.',
        'Well cared for and ready for a new spot. Includes care tips on request.',
        'Grown with bright indirect light and a steady watering routine.',
        'Perfect for beginners. Ships with potting mix notes and watering guide.',
        'Limited quantity. Photos are recent and show the actual item.',
    ];

    /** @var list<string> */
    protected const POST_TITLES = [
        'Yellow leaves on my monstera — overwatering?',
        'Best fertilizer schedule for pothos indoors',
        'How often should I mist calatheas?',
        'Snake plant soil mix suggestions',
        'When to repot a zz plant in winter',
        'Spider mites on fiddle leaf — what worked for you',
        'Beginner-friendly plants for low light offices',
        'Propagation success with philodendron cuttings',
    ];

    /** @var list<string> */
    protected const POST_BODIES = [
        'Noticed a few lower leaves turning yellow after I moved it closer to the window. Water about once a week.',
        'Trying to keep growth steady without burning the roots. Open to product tips or DIY options.',
        'Humidity in my flat is pretty low. Misting helps for a few hours but leaves crisp by evening.',
        'Repotted last month but growth stalled. Using a well-draining mix with extra perlite.',
    ];

    /** @var list<string> */
    protected const COMMENT_BODIES = [
        'Try letting the top inch of soil dry before the next watering.',
        'A diluted liquid fertilizer every 4–6 weeks in spring and summer helps a lot.',
        'I group humidity-loving plants together and run a small tray of water nearby.',
        'Check the undersides of leaves weekly — early pests are much easier to manage.',
        'Bright indirect light and a consistent schedule made the biggest difference for me.',
    ];

    protected function unsplashUrl(string $photoId): string
    {
        return "https://images.unsplash.com/{$photoId}?auto=format&fit=crop&w=800&q=80";
    }
}