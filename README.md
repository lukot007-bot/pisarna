# Pisarna

Spletna aplikacija za Foto in video storitve, Luka Kotnik s.p.: računi z UPN QR, naročniki, cenik,
kasneje evidenca dela in obračun PRO PLUS, ponudbe in uvoz iz Google koledarja.

- Laravel 13, PHP 8.3+, SQLite, Blade + Alpine, Tailwind
- Namestitev na deljeni cPanel hosting: glej `docs/NAMESTITEV.md`

## Razvoj

```bash
composer install && npm install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite && php artisan migrate
php artisan pisarna:user
npm run dev & php artisan serve
```

Testi: `vendor/bin/pest`
