# plantcare-backend

Laravel API for PlantCare (Sanctum auth, marketplace listings, community posts).

## Demo data

`php artisan db:seed` loads production-safe sample catalog data:

- **25** shop listings and **25** community posts with comments
- **6** users (no Faker required — works with `composer install --no-dev`):
  - `admin@plantcare.app` / `user@gmail.com` — password `password`
  - `seller1@plantcare.app` … `seller4@plantcare.app` — password `password` (demo sellers only)

Re-running the seeder replaces listings, orders, posts, and comments (users are upserted, not wiped).