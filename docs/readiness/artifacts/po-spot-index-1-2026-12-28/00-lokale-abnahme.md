# PO-SPOT-INDEX-1 – lokale technische Abnahme

Stand: 29.12.2026  
Branch: `feat/po-spot-index-1`  
Lokale DB: `dispo_mat_core`  
Backup vor Migration: `local-backups/po-spot-index-1-20261228-120433/dispo_mat_core.sql`  
Backup vor Review-Korrektur: `local-backups/po-spot-index-1-final-review-20261229/dispo_mat_core.sql`

Final Review: [`01-final-review.md`](01-final-review.md). Historischer Pin nur für `spot_classic`.

## Migration lokal

- Aktive Standardstaffel 2026 v1: 1–15 = 110; 16–24 = 105; 25–34 = 100; ab 35 = 95.
- Keine operative Staffel 2027 angelegt.
- Kalkulationspositionen 18–21 (`spot_classic`, 30 s, Index 100) sind auf Staffel 1 gepinnt.
- OA/Social/Free-Position bleiben ohne Staffelpin.
- 12 ältere Dispo-`spot_classic`-Positionen bleiben ungepinnt, weil `price_lists.year` leer ist oder Länge/Index nicht zweifelsfrei zur Initialstaffel passen. Gespeicherte Indexwerte wurden nicht rekonstruiert.

## Browser

Admin `admin@example.com`:

- Übersicht zeigt Preisjahr 2026 aktiv und 2027 fehlend.
- Aktive Staffel 2026 ist schreibgeschützt.
- Kopie als Entwurf v2, Prüfung „Die Staffel ist aktivierbar.“, danach ungenutzter Entwurf gelöscht. Aktive v1 blieb unverändert.

Vertrieb `sales@example.com`:

- `/administration/spotlaengenindex` → HTTP 403.
- K-2026-00010: `Spotlängenindex: 100 · Preisjahr 2026 · Standardstaffel · Version 1 · Länge 30 s`, Brutto 12.000,00 € bei 40,0000 €/s × 30 s × 1,00 × 10.
- Längenänderung auf 15 s ohne Speichern: Index 110, Brutto 6.600,00 €.
- Jahrwechsel auf 2027 ohne Speichern: verständliche Fehlermeldung, Bruttoausgangswert `–`, keine Nullberechnung.
- Social-Media-Kalkulation K-2026-00014 bleibt ohne Staffel kalkulierbar (334,00 €).

Screenshots: `screenshots/`.

## Automatisierte Nachweise

- SQLite `php artisan test --compact` (früherer lokaler Lauf): 3045 Tests, 2910 passed, 135 skipped, 2 risky.
- PO-SPOT-INDEX-1 fokussiert SQLite und MariaDB `dispo_test`: 40/40 passed.
- CI-Run [`52316472014`](https://github.com/MORE-m/dispo/actions/runs/52316472014) auf `6feaaac2`:
  - `ci` PASS; Pest 2909 passed, 137 skipped, 2 risky; BL-P4-01c 3/3 passed
  - `mysql` PASS; Pest 3043 passed, 2 skipped, 3 risky
  - `e2e-spt008` PASS
- Pint, PHPStan, `npm run check`, Vitest, `types:check`: im CI-Job `ci` enthalten und PASS.

## Nicht gespeichert / nicht aktiviert

- Keine 2027-Staffel aktiviert.
- Längen- und Jahrwechsel in der Browserprüfung nicht gespeichert.
- Lokale Backups sind nicht Teil des Pull Requests.
