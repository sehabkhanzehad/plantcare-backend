# plantcare-backend

Laravel API for PlantCare (Sanctum auth, marketplace listings, community posts).

## Demo data

`php artisan db:seed` loads production-safe sample catalog data:

- **25** shop listings (plus admin store + demo `user@gmail.com` / `admin@plantcare.app`, password `password`)
- **25** community posts with comments

Re-running the seeder replaces listings, orders, posts, and comments (users are upserted, not wiped).