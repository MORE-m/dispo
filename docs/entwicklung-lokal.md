# Lokale Entwicklung

Voraussetzungen: PHP 8.3 oder neuer (lokal darf 8.4/8.5 sein), Composer 2,
Node.js 22+, MySQL 8 mit InnoDB/utf8mb4 **oder** SQLite für den Schnellstart.

## Kanonische lokale Umgebung (Workspace)

Nach der Konsolidierung vom 2026-10-02 gilt für die **manuelle tägliche Arbeit in
dieser lokalen Einrichtung** (Details: [`entwicklung-lokal-umgebung.md`](entwicklung-lokal-umgebung.md)):

| Rolle | Festlegung |
|---|---|
| Checkout | `dispo-main` auf Branch `main` (tracking `origin/main`) |
| App-Port / URL | **8000** → `http://127.0.0.1:8000` bzw. `http://localhost:8000` |
| Entwicklungs-DB | MySQL **`dispo_mat_core`** (vollständiger MAT-/Katalog-/Preislistenbestand) |
| Storage | `dispo-main/storage/app` (u. a. `private/price-list-imports`) |
| Start | `./scripts/start-dev.sh` (existiert; liest `DB_DATABASE` aus `.env`), `Dispo starten.command` oder `php artisan serve --host=127.0.0.1 --port=8000` |
| Test-MySQL | ausschließlich **`dispo_test`** (`phpunit.mysql.xml` + Bootstrap-Guard + `MysqlTestDatabaseGuard`) |
| Pest/PHPUnit Standard | SQLite `:memory:` (`phpunit.xml`) |
| Playwright/E2E | eigene SQLite-Dateien und Ports – niemals die Dev-DB |

**Stillgelegt (nicht löschen):** Checkout `dispo` und MySQL-DB `dispo` (älterer
3-Inventar-Bestand mit inkompatiblen Inventar-IDs). Alte Arbeitsdaten dort sind
**erhalten**, wurden aber **nicht** nach `dispo_mat_core` übernommen und sind in
der neuen Dev-DB **nicht sichtbar**. Keine Tabellenzusammenführung.

Feature- und Docs-Worktrees nur für aktive oder begründet aufzubewahrende Arbeiten;
verbliebene Worktrees sind **nicht automatisch gefahrlos löschbar**.

## Erstes Setup (vollständige Befehle)

```bash
composer install
cp .env.example .env
php artisan key:generate
```

### Variante A: MySQL (V1-Standard, ADR-002)

Datenbank anlegen, danach in `.env` setzen (keine produktiven Passwörter):

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=dispo_mat_core
DB_USERNAME=root
DB_PASSWORD=
```

Greenfield-Setups dürfen einen eigenen DB-Namen wählen. `.env.example` nennt
weiterhin `dispo` als Vorlage – das ist **kein** automatischer Zeiger der
laufenden Workspace-App; maßgeblich ist die Checkout-`.env`. Im konsolidierten
Workspace ist **`dispo_mat_core`** die Entwicklungsdatenbank – nicht die
stillgelegte DB `dispo`.

```bash
php artisan migrate
```

### Variante B: SQLite (nur lokal)

In `.env`:

```env
DB_CONNECTION=sqlite
DB_DATABASE=database/database.sqlite
```

```bash
mkdir -p database
touch database/database.sqlite
php artisan migrate
```

### Frontend, Build, Browser

```bash
npm ci
npm run build
npx playwright install chromium
```

Entwicklungsserver: `php artisan serve`, `composer run dev` oder
`Dispo starten.command` / `./scripts/start-dev.sh`.
Anwendung: http://localhost:8000 – Health: `/health` und `/up`.

### Sicherer lokaler Start (`Dispo starten.command` / `scripts/start-dev.sh`)

`scripts/start-dev.sh` existiert und ist der dokumentierte Startweg.
`Dispo starten.command` ist nur ein Finder-Wrapper darauf. Der Start prüft
PHP/MySQL, liest `DB_DATABASE` aus `.env` (Workspace: `dispo_mat_core`), führt
`php artisan migrate --force` aus und startet den Dev-Server auf Port **8000**
(oder `DISPO_PORT`). **Keine automatischen Seeder** gegen die maßgebliche
Dev-DB – weder `DevUserSeeder` noch `E2ECalculationSeeder`.

- Migrationsfehler beenden den Start (`set -e`).
- Erfolgreicher Migrations-No-op erlaubt den Start.
- Setup ohne Server: `DISPO_SETUP_ONLY=1 ./scripts/start-dev.sh`
- Lokale Entwicklungsbenutzer **einmalig bewusst** anlegen:

```bash
php artisan db:seed --class=DevUserSeeder --force
```

`DevUserSeeder` setzt per `updateOrCreate` fest definierte `*@example.com`-Konten
(Name, Rolle, Passwort `password`) – deshalb nicht bei jedem Start automatisch.
E2E-Katalog-Seeder laufen **nur** über isolierte Playwright-Configs
(`APP_ENV=testing`, `E2E_SERVER=1`, eigene SQLite-Datei – niemals Dev-DB
`dispo_mat_core` / stillgelegtes `dispo`) und sind fail-closed abgesichert.

Öffentliche Registrierung ist deaktiviert. Benutzer werden administrativ angelegt.
Passwort-Reset nutzt lokal `MAIL_MAILER=log` (`storage/logs`).

Staging-SMTP (SpeedIt): Empfänger-Allowlist über `DISPO_MAIL_RECIPIENT_GUARD` /
`DISPO_MAIL_RECIPIENT_ALLOWLIST` – siehe `docs/betrieb/staging-mail-recipient-guard.md`.
Produktion lässt den Guard auf `off` (Default).

Node.js ist kein Produktionsprozess, nur Asset-Build und CI.

## Alle Prüfungen

Kanonische Frontendformat-/Lintprüfung ist **`npm run check`** (Vite Plus).
Markdown und `.prettierrc.json` sind von der Formatprüfung ausgenommen, damit
Fachdokumente nicht gegen Frontend-Prettier laufen.

```bash
vendor/bin/pint --test
vendor/bin/phpstan analyse --memory-limit=1G
php artisan test
npm run check
npm run types:check
npm run test:unit
npm run build
npx playwright test
composer audit
node scripts/npm-audit-production.mjs
```

**Testuhr (CI-2027):** Pest, Vitest, MySQL-Parallelworker und isolierte E2E-Server
laufen auf dem festen Referenztag 30.12.2026 (`tests/Support/TestClock.php`,
`tests/e2e/helpers/test-clock.ts`), weil die Fixtures auf das Testjahr 2026
ausgerichtet sind. Die Tageszeit läuft weiter. Tests für andere Jahre setzen ihre
Zeit mit `travelTo()` und legen passende Fixtures an. Im Produktcode `now()` statt
`date('Y')` verwenden. Die Uhr greift nur in Tests und unter `APP_ENV=testing` mit
`E2E_SERVER=1`. `DISPO_TEST_DATE=Y-m-d` verschiebt den Referenztag für Diagnoseläufe.

`node scripts/npm-audit-production.mjs` führt `npm audit --omit=dev` aus und wertet
das JSON fail-closed aus: jede Production-Vulnerability lässt den Check fehlschlagen
(keine Allow-List). Historische Ausnahme `GHSA-fc5q-39xc-vjpf` entfiel nach
Advisory-Withdrawal; Details in `docs/readiness/SEC-DEPS-2026-11.md`.

Pest nutzt standardmäßig SQLite in Memory (`phpunit.xml`).
MySQL-Integrationssuite: `vendor/bin/pest --configuration=phpunit.mysql.xml`
(benötigt eine Datenbank `dispo_test` und die Zugangsdaten aus `phpunit.mysql.xml`).

Automatisierte Pest/PHPUnit-Läufe haben drei Schutzebenen gegen versehentliche
Dev-DB-Treffer (`dispo_mat_core` / stillgelegtes `dispo`):

1. **PHPUnit-Konfiguration** – `phpunit.xml` erzwingt SQLite `:memory:`;
   `phpunit.mysql.xml` erzwingt MySQL `dispo_test` (jeweils inkl. leerer `DB_URL`,
   `force="true"`). Äußere Shell-Variablen dürfen die Dev-DB nicht wählen.
2. **Bootstrap-Guard** – `Tests\Support\TestDatabaseBootstrapGuard` in
   `tests/bootstrap.php` **vor** Composer-/Laravel-Autoload (reines PHP, fail-closed
   bei unsicherer `DB_*`/`APP_ENV`/`DB_URL`-Matrix).
3. **Laravel-aware Guard** – `Tests\Support\MysqlTestDatabaseGuard` vor
   `RefreshDatabase` / `DatabaseMigrations` und in MySQL-Parallelworkern
   (prüft konfigurierte und per `select database()` aktive MySQL-DB).

E2E bleibt zusätzlich über `E2EIsolatedEnvironmentGuard` und isolierte
Playwright-Konfigurationen getrennt. **Tests dürfen `dispo_mat_core` weder lesen
noch zurücksetzen.**

## DF-3.3a2β – historische Dispo-Origin-Retention

Kein Schema-Migrationsschritt. Beim Cleanup eines Calc-Effektiv-Snapshots bleiben
legitime Dispo-Origins (`source_configuration_snapshot_id`) erhalten; der Snapshot
wird nicht gelöscht und blockiert Calc-Updates nicht. Tests:

- `ConfigurationSnapshotHistoricalOriginRetentionTest`
- MySQL: `ConfigurationSnapshotHistoricalOriginRetentionMysqlTest`
  (`vendor/bin/pest --configuration=phpunit.mysql.xml --filter=ConfigurationSnapshotHistoricalOriginRetentionMysqlTest`)

## BL-P4-01a – lokale Inbetriebnahme der Preislisten-Migration

Die Migration `2026_09_13_220000_add_year_lock_and_revision_to_price_lists`
erweitert bestehende `price_lists`:

- `year` aus eindeutigem `valid_from` (kein Fallback auf 2026 oder das
  Ausführungsjahr)
- `revision_number` nach Insert-Reihenfolge je Inventar/Jahr (historische
  `version`-Strings bleiben)
- `lock_version` = 1
- Unique Active je Inventar/Jahr

Vorab: `php artisan migrate:status`. Backup der lokalen MySQL-Datenbank
`dispo` erstellen. **Kein** `migrate:fresh` / `refresh` / `reset` / `db:wipe`
gegen `dispo`. `up()` prüft Treiber, `valid_from` und erkennbare
Constraint-Kollisionen **bevor** Schema oder Daten geändert werden; bei
Ablehnung bleiben Altbestand und Schema unverändert. Rollback stellt die
alte Unique `(inventory_id, version)` wieder her, **nachdem** geprüft wurde,
ob sie wiederherstellbar ist und ob der Jahresbezug verlustfrei aus
`valid_from` rekonstruierbar ist (`valid_from` belegt, Jahr 1990–2100,
stimmt mit gespeichertem `year` überein). Neu angelegte Entwürfe mit
`year` und `valid_from = null` verweigern den Rollback kontrolliert –
ohne Active-Indizes, Generated Columns oder Jahres-/Lock-Spalten zu
entfernen und ohne `valid_from` nachträglich zu erfinden. Dasselbe gilt,
wenn dieselbe Versionskennung in zwei Jahren desselben Inventars existiert.
Auf MySQL muss der alte Unique-Index `(inventory_id, version)` erst nach
den neuen Inventar-Indizes entfallen, weil er den FK `inventory_id` stützt.
MySQL-DDL gilt nicht als vollständig durch `DB::transaction` rückrollbar.
Daten werden dabei nicht gelöscht oder umnummeriert.

Die UI darf erst gegen eine migrierte Datenbank als abgenommen gelten.

## BL-P4-01b – Excel-Import

Migration `2026_09_14_120000_create_price_list_imports_table`. Dependency:
`phpoffice/phpspreadsheet` (MIT). Formate: XLSX und XLS; CSV nicht.

Kanonischer Vertrag (kein erfundenes MORE-Layout):

- Spalten `inventory_code`/`inventory`, `hour`, `day_group`, `second_price`, optional `year`
- oder Blattname = Inventar + Spalten ohne Inventarspalte
- Jahr in der UI; Workbook-Jahr falls vorhanden muss übereinstimmen
- Aliase nur dokumentiert: `radio ffn`, `BOLLERWAGEN`
- Import erzeugt Drafts; Aktivierung über bestehenden Lifecycle
- Formeln werden nicht ausgewertet (`formula_not_allowed`)
- Preflight vor Materialisierung: max. 50 MB, 20 Blätter, 5 000 Zeilen/Blatt,
  32 Spalten, 10 000 Datenzeilen gesamt
- Upload zuerst unter `temporary/price-list-imports/`, danach privater Archivpfad

E2E: `npx playwright test -c playwright.blp401b.config.ts` (Port 8018).

## BL-P4-01c – Wizard-Preisjahrwahl

Kein Schema-Migrationsschritt. Payload-Felder:

- `positions.*.price_year` (int)
- `positions.*.expected_price_list_id` (int, Expected-Active zum Renderzeitpunkt)
- Budget: `price_year`, optional `expected_price_list_ids`

`positions.*.price_list_id` ist im HTTP-Payload prohibited (Serverautorität).

**Expected-Token verpflichtend**, wenn der Client ausdrücklich `price_year` für
eine Live-Bindung bzw. einen bewussten Rebind sendet und für Inventar/Jahr eine
aktive Liste existiert. Fehlender Token → 422. Falscher/veralteter Token → 409
(`PriceListSelectionConflictException`). Legacy-Payloads ohne `price_year`
binden weiterhin das aktuelle Jahr ohne Expected-Pflicht. Unveränderte
historische Pins (kein Jahrwechsel) brauchen keinen Live-Expected-Abgleich.

Live-Bindung / Aktivierung – Lock-Reihenfolge (interleaved je Inventar):

```text
Calculation (Calc-Update, lockForUpdate) → je Inventar in aufsteigender ID:
  Inventory → zugehörige PriceLists (Jahre ASC, Listen-IDs ASC)
→ erst danach nicht-lockende Relationen-/Katalog-Reads (MySQL REPEATABLE READ)
```

Keine globale „erst alle Inventare, dann alle Preislisten“-Garantie.
Budget-Propose: Active-Auflösung vor Expected-Map; Missing-Active vor Token-422.

Folgerisiko `BL-P4-02`: Methodenwechsel bei gleichem Inventar/Jahr darf den
historischen Pin nicht über Live-Aktivierung ersetzen. **`BL-P4-02a` (`main`):**
`CatalogResolver::resolveMethodChangeKeepingPriceListPin`; Live-Bind nur neu /
Inventarwechsel / expliziter Jahrwechsel. **`BL-P4-02b` umgesetzt (PR #58):**
Registry `calendar` **released/v1**; echte Wochenmatrix; `fixed_price` weiter **`planned`**.

**Git-Worktree:** Liegt `vendor` per Symlink im Hauptprojekt, setzt
`tests/bootstrap.php` `APP_BASE_PATH` auf das Worktree-Root – sonst fehlen
worktree-spezifische Migrationen (z. B. BL-P4-02b) in Pest/Feature-Tests.

E2E: `npx playwright test -c playwright.blp401c.config.ts` (Port 8019,
DB `database/e2e-bl-p4-01c.sqlite` – niemals Dev-DB `dispo`).

## BL-P4-02a – Average-Pin-Härtung

Kein Schema-Migrationsschritt. Resolver-Pfad:

- reiner Methodenwechsel + gleiches Inventar + gleiches Preisjahr → historischer Pin
- Tests: `PriceListPinOnMethodChangeTest`, `PriceListPinOnMethodChangeMysqlTest`,
  `SpotClassicAverageAcceptanceHardeningTest`
- MySQL: `vendor/bin/pest --configuration=phpunit.mysql.xml --filter=PriceListPinOnMethodChangeMysqlTest`

## BL-P4-02c – Spot-Komponenten

Isolierte Playwright-Suite: `npm run test:e2e:blp402c` (Port **8025**, DB
`database/e2e-bl-p4-02c.sqlite`, Seeder `E2ESpotComponentsSeeder`). Keine Dev-DB
`dispo` migrieren; Worktree-Migrationen nur in Pest/Feature-Tests.

## BL-P4-02e – Tandem / Tridem

Migration `component_profile` auf `advertising_media`, `calculation_positions` und
`dispo_order_positions`. Tests: `TandemTridemCalculationTest`,
`ComponentProfileValidatorTest`, `SpotClassicTandemTridemTest` (+ MySQL); Vitest
`resources/js/lib/spot-components.test.ts`.

E2E: `npm run test:e2e:blp402e` bzw.
`npx playwright test -c playwright.blp402e.config.ts` (Port **8028**, DB
`database/e2e-bl-p4-02e.sqlite`, Seeder `E2ETandemTridemSeeder` – niemals
Dev-DB `dispo`).

## SPT-008 – Dispo Spotplanungs-XLSX

Interner Export der Spotplanung aus Dispo-Snapshots: Blatt `Spotverteilung` (Calendar)
und Blatt `Planungsvorschlag` (Average, unverbindlich). Keine künstliche
Datum-/Stundenverteilung, keine kaufmännischen Spalten, kein REP-007-PDF.
Route: `GET /dispoauftraege/{id}/spotverteilung.xlsx`.

Tests: `SpotDistributionExportBuilderTest`, `SpotDistributionExportFeatureTest`
(+ MySQL); Vitest `dispo-order-spot-distribution-export.test.tsx`.

E2E: `npm run test:e2e:spt008` bzw.
`npx playwright test -c playwright.spt008.config.ts` (Port **8033**, DB
`database/e2e-spt-008.sqlite`, Seeder `E2ESpotDistributionExportSeeder` – niemals
Dev-DB `dispo`).

## DSP-DCP-001 – Abgeleiteter Dispo-Kampagnenzeitraum

Additiver Frozen Zeitraum am Dispoauftrag, getrennt von Calc-Origin-`campaign_period`.
Ableitung in Create/Revision aus Frozen Positionen; Status inkl. `legacy` für Bestand
ohne Backfill. Spätere Rechnungslogik nur bei `complete` – keine Automatik hier.

Tests: `DispoOrderCampaignPeriodDeriverTest` (inkl. OA-TKP Flight),
`DerivedCampaignPeriodFeatureTest` (+ MySQL Average/Calendar),
`PoCalcTkp1d3d2aFlightContractTest`, `DispoOrderCompletionReadinessPeriodStateTest`;
Vitest `resources/js/lib/derived-campaign-period.test.ts`.

E2E: `npm run test:e2e:dspdcp001` bzw.
`npx playwright test -c playwright.dspdcp001.config.ts` (Port **8034**, DB
`database/e2e-derived-campaign-period.sqlite`, Seeder `E2EDerivedCampaignPeriodSeeder`
– niemals Dev-DB `dispo`).

## PO-CALC-TKP-1D3d-4 – OA Playwright Smoke

Isolierter Browser-Smoke für OA-TKP Dispo (Handoff, Snapshot, Ops-Flight,
disposed-Gate, Material, Mixed, HTTP-Store-Negativ). Testdaten nur über
`CalculationWriter` im Seeder – kein HTTP-Persistenz-Bypass.

E2E: `npm run test:e2e:po-calc-tkp-d3d4` bzw.
`npx playwright test -c playwright.po-calc-tkp-d3d4.config.ts` (Port **8073**, DB
`database/e2e-po-calc-tkp-d3d4.sqlite`, Seeder `E2EOaTkpDispoSeeder` – niemals
Dev-DB `dispo`).

## BL-P8-02a – Operativer Statuskern

Operative Statusübergänge bis Disponiert inkl. Wiederöffnung mit Pflichtbegründung.
Append-only Statushistorie `dispo_order_status_events`. Rollen:
Disposition/Admin/Management.

Tests: `DispoOrderStatusTransitionTest`, `DispoOrderOperationalStatusTest`,
`DispoOrderOperationalStatusConcurrencyTest` (MySQL); Vitest
`dispo-order-operational-status-actions.test.tsx`.

E2E: `npm run test:e2e:blp802a` bzw.
`npx playwright test -c playwright.blp802a.config.ts` (Port **8035**, DB
`database/e2e-bl-p8-02a.sqlite`, Seeder `E2EOperationalStatusSeeder` – niemals
Dev-DB `dispo`).

## BL-P8-02c – Kundenbestätigung Ausnahmeweg

Feature-Tests: `DispoOrderCustomerConfirmationExceptionTest` u. a.
Vitest `dispo-order-customer-confirmation-section.test.tsx`,
`dispo-order-approval-actions.test.tsx`, `dispo-order-approval-history.test.tsx`.

E2E: `npm run test:e2e:blp802c` bzw.
`npx playwright test -c playwright.blp802c.config.ts` (Port **8037**, DB
`database/e2e-bl-p8-02c.sqlite`, Seeder `E2ECustomerConfirmationExceptionSeeder` – niemals
gegen die Entwicklungs-DB).

## BL-P8-02e – Completed-Reopen + Storno

Keine neue Tabelle; nutzt `dispo_order_status_events` (`reason`, `is_reopen`).

Services: `DispoOrderCompletedReopenService`, `DispoOrderCancellationService`.
Endpunkte `POST …/wieder-oeffnen` und `POST …/stornieren`.

Tests: `DispoOrderStatusTransitionTest` (02e-Kanten),
`DispoOrderCompletedReopenCancellationTest`,
`DispoOrderCompletedReopenCancellationConcurrencyTest` (MySQL); Vitest
`dispo-order-completed-reopen-section.test.tsx`,
`dispo-order-cancellation-section.test.tsx`.

E2E: `npm run test:e2e:blp802e` bzw.
`npx playwright test -c playwright.blp802e.config.ts` (Port **8039**, DB
`database/e2e-bl-p8-02e.sqlite`, Seeder `E2ECompletedReopenCancellationSeeder` –
niemals Dev-DB `dispo`).

## BL-P9-01a – Upload-Fundament + Kundenbestätigung

Migration `dispo_order_uploads` + Approval-Snapshot-Felder an
`dispo_order_approval_requests`. Service `DispoOrderUploadService`
(Upload/Archiv/Download). Kategorie produktiv: `customer_confirmation`.

Fachliches Limit (UPL-006): **50 MB** pro Datei
(`DispoOrderUploadService::MAX_BYTES`). Die Anwendung setzt `php.ini`
**nicht** selbst; echte Browser-/multipart-Uploads benötigen in der
Runtime/Deployment:

- `upload_max_filesize >= 50M`
- `post_max_size > 50M` (Multipart-Overhead; empfohlen mind. `55M`,
  nicht exakt `50M`)

Ohne diese PHP-Grenzen kann der Upload bereits vor Laravel abgeschnitten
werden, obwohl der Service 50 MB akzeptiert.

Tests: `DispoOrderCustomerConfirmationUploadTest` (inkl. exakt 50 MB /
`MAX_BYTES + 1`), `DispoOrderCustomerConfirmationUploadMysqlTest`
(stale-lock sequentiell + echte parallele Process-Worker Upload-vs-Upload
und Upload-vs-Ausnahme); Vitest `dispo-order-uploads-section.test.tsx`.

E2E: `npm run test:e2e:blp901a` bzw.
`npx playwright test -c playwright.blp901a.config.ts` (Port **8040**, DB
`database/e2e-bl-p9-01a.sqlite`, Seeder `E2ECustomerConfirmationUploadSeeder` –
niemals Dev-DB `dispo`).

Die isolierte 8040-Suite startet den PHP-Built-in-Server direkt mit
`-d upload_max_filesize=50M` und `-d post_max_size=55M` (Helper
`tests/e2e/helpers/run-blp901a-server.sh`), damit UPL-006 bis zur echten
multipart-HTTP-Grenze getestet wird. `php -d … artisan serve` reicht dafür
**nicht**, weil `ServeCommand` die `-d`-Werte nicht an den Child-`php -S`
weitergibt. Port **8000** / normales `artisan serve` bleibt lokal unverändert
von der Entwickler-`php.ini` abhängig.

## BL-P9-01b – Materialuploads + Audio

Erweiterung `DispoOrderUploadService` um Materialupload + Audio-Stream.
Generischer Endpoint `POST /dispoauftraege/{order}/uploads`; Stream
`GET …/uploads/{upload}/stream` (nur `audio_motif`, inline, Range/206).
`customer_confirmation` bleibt Sonderpfad.

Tests: `DispoOrderMaterialUploadTest`, `DispoOrderAudioPlaybackTest`,
`DispoOrderMaterialUploadMysqlTest`; Vitest
`dispo-order-material-upload-section.test.tsx`.

E2E: `npm run test:e2e:blp901b` bzw.
`npx playwright test -c playwright.blp901b.config.ts` (Port **8041**, DB
`database/e2e-bl-p9-01b.sqlite`, Seeder `E2EMaterialAudioUploadSeeder` –
niemals Dev-DB `dispo`). Server-Helper
`tests/e2e/helpers/run-blp901b-server.sh` (gleiche 50M/55M-Runtime wie 9-01a).

## BL-P9-01c – Dynamische Dispo-Datei-Felder

Endpoint `POST /dispoauftraege/{order}/uploads/dynamisches-feld`; UI
`SchemaFileFields` am Dispo-Show; zentrale Uploadliste Kategorie
`dynamic_field`.

Tests: `DispoOrderDynamicFieldUploadTest`; Vitest
`schema-file-fields.test.tsx`, `dispo-order-uploads-section.test.tsx`.

E2E: `npm run test:e2e:blp901c` bzw.
`npx playwright test -c playwright.blp901c.config.ts` (Port **8042**, DB
`database/e2e-bl-p9-01c.sqlite`, Seeder `E2EDynamicFieldUploadSeeder` –
niemals Dev-DB `dispo`). Server-Helper
`tests/e2e/helpers/run-blp901c-server.sh`.

## BL-P8-02d – Rechnung per Ende + Completion

Migrationen: `invoice_end_months` (JSON nullable) auf `dispo_order_positions`;
`is_completion_override` + `completion_override_violations` auf
`dispo_order_status_events`.

Services: `DispoOrderInvoiceEndService`, `DispoOrderCompletionReadiness`,
`DispoOrderCompletionService`. Endpunkte
`PUT …/positionen/{position}/rechnung-per-ende` und
`POST …/abschliessen`.

Tests: `DispoOrderInvoiceEndMonthsTest`, `DispoOrderCompletionTest`,
`DispoOrderCompletionConcurrencyTest` (MySQL); Vitest
`dispo-order-invoice-end-months.test.tsx`,
`dispo-order-completion-section.test.tsx`.

E2E: `npm run test:e2e:blp802d` bzw.
`npx playwright test -c playwright.blp802d.config.ts` (Port **8038**, DB
`database/e2e-bl-p8-02d.sqlite`, Seeder `E2EInvoiceCompletionSeeder` – niemals
Dev-DB `dispo`).

## BL-P8-02b – Rückfrage Vertrieb

Migration `dispo_order_comments` (append-only). Service
`DispoOrderSalesInquiryService` (Ask/Answer). Endpunkte
`POST …/rueckfragen` und `POST …/rueckfragen/{comment}/antwort`.

Tests: `DispoOrderStatusTransitionTest` (SalesInquiry-Kanten),
`DispoOrderSalesInquiryTest`, `DispoOrderSalesInquiryConcurrencyTest` (MySQL);
Vitest `dispo-order-sales-inquiry-actions.test.tsx`.

E2E: `npm run test:e2e:blp802b` bzw.
`npx playwright test -c playwright.blp802b.config.ts` (Port **8036**, DB
`database/e2e-bl-p8-02b.sqlite`, Seeder `E2ESalesInquirySeeder` – niemals
Dev-DB `dispo`).

## BL-P9-02a – Allgemeine Kommentare

Migration `users.can_view_dispo_orders` (Extra-Recht AUTH-007). Typ `general`
in `DispoOrderCommentType`. Service `DispoOrderGeneralCommentService`.
Endpunkt `POST …/kommentare`.

Tests: `DispoOrderGeneralCommentTest`; Vitest Kommunikationshistorie/Formular;
Regression `DispoOrderSalesInquiryTest`.

E2E: `npm run test:e2e:blp902a` bzw.
`npx playwright test -c playwright.blp902a.config.ts` (Port **8043**, DB
`database/e2e-bl-p9-02a.sqlite`, Seeder `E2EGeneralCommentSeeder` – niemals
Dev-DB `dispo` / Port 8000).

## BL-P4-02d – Preisabschluss Festpreis

Migration `pricing_settlement_mode` + `fixed_price_nn` auf `calculation_positions`
und `dispo_order_positions`. Live-Abschluss **`fixed_price`** nur über
`pricing_settlement_mode` (Basis weiter `average`|`calendar`); Registry-Methode
**`fixed_price`** bleibt **`planned`**.

Tests: `SpotClassicFixedPriceSettlementTest` (+ MySQL); Vitest
`resources/js/lib/pricing-settlement.test.ts`,
`resources/js/components/pricing-settlement-section.test.tsx`.

E2E: `npm run test:e2e:blp402d` bzw.
`npx playwright test -c playwright.blp402d.config.ts` (Port **8026**, DB
`database/e2e-bl-p4-02d.sqlite`, Seeder `E2ESpotComponentsSeeder` – niemals
Dev-DB `dispo`).

## BL-P4-02b – Kalenderplaner

Migration `calculation_position_planner_entries` + `planner_entries_snapshot` auf
`dispo_order_positions`. Jahresvertrag im `CatalogResolver` (Kalenderdaten ↔
Preisjahr der Position). Wizard-Katalog `price_list_hours_by_id` (Basisgruppen
`mo_fr`/`sa`/`so`) für die Wochenmatrix. Tests: `CalendarCalculationTest`,
`SpotClassicCalendarCalculationTest`, `SpotClassicCalendarYearContractMysqlTest`,
`BlP402bWithOriginRetentionCompatTest`; Vitest `spot-calendar-planner.test.tsx`,
`pricing-calendar.test.ts`, `dispo-planner-display.test.ts`.

E2E: `npx playwright test -c playwright.blp402b.config.ts` (Port **8022**,
DB `database/e2e-bl-p4-02b.sqlite`, Seeder `E2ECalendarPlannerSeeder` – niemals
Dev-DB `dispo`).

## Produktion (nicht lokal)

- `APP_DEBUG=false`
- `APP_URL` mit `https://`
- `SESSION_SECURE_COOKIE=true`
- Queue: `retry_after` (90) größer als `queue:work --timeout` (45); siehe ADR-003
