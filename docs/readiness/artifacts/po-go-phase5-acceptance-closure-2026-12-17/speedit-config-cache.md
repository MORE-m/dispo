# Speedit-Staging – Cache-/Deployment-Vertrag

## Verbot

`php artisan config:cache` über SSH-Pfade unter `/www/...` **nicht** ausführen.
Ursache: `open_basedir` erlaubt typischerweise nur den Home-Document-Root (`/home/users/[STAGING_USER]/www`); gecachte Pfade mit `/www` → leere HTTP 500.

## Geprüfter hostkompatibler Ablauf

1. Code/rsync in den erlaubten Document-Root unter `/home/users/[STAGING_USER]/www/...` (Staging-App-Pfad).
2. `composer install --no-dev` im App-Root.
3. `php artisan migrate --force` nur mit GO.
4. Cache: `php artisan optimize:clear` (oder gezielt `config:clear` / `route:clear` / `view:clear`).
5. **Kein** `config:cache`, solange der Host open_basedir `/www` vs. Home-Pfad nicht vereinheitlicht.
6. Healthcheck HTTP 200 auf Login/Dashboard.

## Rollback bei 500 nach Cache

`php artisan optimize:clear` im korrekten Home-Pfad; ggf. `bootstrap/cache/config.php` entfernen.
