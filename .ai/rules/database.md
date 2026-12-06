---
paths:
  - 'database/**'
---

# Database

## Never run migrate:fresh on the dev database
NEVER run `php artisan migrate:fresh` (or `migrate:refresh`) against a local dev database — it drops ALL tables including real users and catalog data, and there is no automated backup. To apply new migrations use `php artisan migrate`; to seed, run the specific seeder class (e.g. `db:seed --class=ShopSeeder`). The schema is a single squashed `create_catalog_tables` migration plus the Laravel users/cache/jobs migrations.
