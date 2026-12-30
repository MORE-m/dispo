# Test- und Abnahmekatalog

## Strategie

Die fachliche Mindestabnahme besteht aus den Szenarien `AT-01` bis `AT-31`.
**PO-STD-V2 (12.11.2026):** `AT-28`–`AT-31` bleiben als **Regression** für die
bereits vorhandene Standardoffer-Funktionalität erhalten; der vollständige
Produktumfang Standardangebote ist **V2** und keine V1-Abnahmevoraussetzung.
Zusätzlich benötigt jede Umsetzung:

- Unit-Tests für Formeln, Regelauswertung und Statusentscheidungen,
- Integrationstests für Datenbank, Snapshots, Importe und Jobs,
- Feature-/HTTP-Tests für Berechtigungen und vollständige Nutzerabläufe,
- Exporttests für PDF, Excel und CSV,
- Regressionstests für jeden behobenen fachlichen Fehler.

Tests verwenden feste Preis- und Zeitdaten. Aktuelles Datum, Zeitzone und
Zufallswerte werden kontrolliert, damit Ergebnisse reproduzierbar bleiben.

### BL-P4-01a (ohne Excel-Import)

Zusätzlich zu `AT-21` (Import) gelten für den Lifecycle-Slice:

- höchstens eine Active je Inventar/Jahr; mehrere Drafts/Archive zulässig
- Jahresdefault = aktive Liste des aktuellen Kalenderjahres `Europe/Berlin`
- fehlende aktuelle Jahresliste ohne stillen Fallback
- historische Positionen bleiben an der gepinnten `price_list_id`
- Budget-Fingerprint unterscheidet gleiche Versionsstrings verschiedener Listen
- **PO-PRI-HOURS-1:** Stunden je Tagesgruppe unabhängig; fehlende Basiszeile =
  nicht buchbar (nicht 0); Aktivierung mit mind. einem Basispreis; Mo–Sa/Mo–So
  nur bei vollständigen Abhängigkeiten; keine 24×3-Pflicht
- isolierte Playwright-Suite `playwright.blp401a.config.ts` (Port 8017)

### BL-P4-01b (Excel-Import)

- Upload XLSX/XLS → strukturelle Prüfung → Preview → Bestätigung → neue Drafts
- keine Auto-Aktivierung; Aktivierung nur über BL-P4-01a-Lifecycle
- kanonischer Spaltenvertrag; inventarauflösung Code/Name + dokumentierte Aliase
- Formeln fail-closed (`formula_not_allowed`); Preflight vor Materialisierung
- atomar je Importlauf (mehrere Inventare möglich, keine Teilübernahme; Confirm-Audit in derselben Transaktion)
- Importdatei privat (temp→Archiv), Report JSON auditierbar
- isolierte Playwright-Suite `playwright.blp401b.config.ts` (Port 8018)

### BL-P4-01c (Wizard-Jahreswahl / PO-PRI-YEAR-1)

- Default = aktuelles Kalenderjahr `Europe/Berlin`; Folgejahr nur bei Active
- Rebind nur bei tatsächlichem Jahrwechsel + bewusstem Speichern
- historische Pins stabil (archiviert / neuere Active desselben Jahres)
- kein stiller Fallback; fehlende Active fail-closed; kein Preis 0
- `expected_price_list_id` → HTTP 409 bei Active-Wechsel zwischen Render und Save
- Budget denselben Jahresvertrag; keine gemischten Jahre im Vorschlag
- isolierte Playwright-Suite `playwright.blp401c.config.ts` (Port 8019)

### BL-P4-02a (Average-Abnahme + Pin bei Methodenwechsel)

- reiner Methodenwechsel bei gleichem Inventar/Preisjahr behält `price_list_id`/`price_list_version`
- Neubindung nur: neue Position, Inventarwechsel, expliziter Jahrwechsel (01c-Vertrag)
- AT-01/03/23/24 gezielt gehärtet (auf `main`, PR #56)
- Feature: `PriceListPinOnMethodChangeTest`, `SpotClassicAverageAcceptanceHardeningTest`
- MySQL: `PriceListPinOnMethodChangeMysqlTest` (`phpunit.mysql.xml`)

### BL-P4-02e (Tandem / Tridem / SPT-012)

- **Auf `main` (PR #61), getestet und manuell abgenommen**
- Werbemittel mit **`component_profile`** `tandem` bzw. `tridem`; Positions-Freeze Calc + Dispo
- Tandem: exakt Hauptspot + Reminder; Tridem: Hauptspot + zwei Reminder (`sort` 1–3; UI „Reminder 1/2“)
- Strategie verbindlich **`shared_total_length`**; **`individual`** → 422
- Rechenbeispiele (Average, Ø-Sekundenpreis 2,00): Tandem 10 Einheiten, 20+10 s, Index 100 → **600,00**;
  Tridem 10 Einheiten, 20+10+10 s, Index 95 → **760,00**; **keine** ×2/×3 auf Spotanzahl
- Buchungsmenge = Tandem-/Tridem-Einheiten; abgeleitete Ausstrahlungen (×2/×3) nur Anzeige
- Average + Calendar + Festpreis-Abschluss (02d) kompatibel; Allonge-Regression ohne Profil unverändert
- Unit: `TandemTridemCalculationTest`, `ComponentProfileValidatorTest`
- Feature: `SpotClassicTandemTridemTest`; MySQL: `SpotClassicTandemTridemMysqlTest`
- Vitest: `spot-components.test.ts`
- E2E: `playwright.blp402e.config.ts` (Port **8028**, Seeder `E2ETandemTridemSeeder`)
- **SPT-012 erledigt**; SPT-013 teilweise (Abbinder bewusst zurückgestellt); `fixed_price` planned;
  **SPT-008 Dateiexport** umgesetzt + manuell abgenommen (PR #68);
  `BL-P4-02` insgesamt teilweise (Rest: Abbinder, operative Blockplanung)

### SPT-008 (Dispo Spotplanungs-XLSX)

- Interner synchroner Download `GET …/spotverteilung.xlsx` (Autorisierung = Dispo-Leserecht)
- Workbook mit genau zwei Blättern: `Spotverteilung` (Calendar) und `Planungsvorschlag` (Average)
- Daten nur aus eingefrorenen Snapshots (`planner_entries_snapshot` / `time_ranges_snapshot`,
  Komponenten/Profil); keine Live-Neuberechnung, keine Preislisten, keine kaufmännischen Spalten
- Calendar: eine Zeile je belegter Zelle (`spot_count ≥ 1`); Average: eine Zeile je gespeichertem
  Zeitraum; keine künstliche Datum-/Stundenverteilung; Unverbindlichkeitshinweis auf Blatt 2
- Leere Blätter bleiben mit verständlichem Hinweis stehen; Export möglich wenn Calendar oder Average exportierbar
- Dateiname `<Dispoauftragsnummer>_Spotplanung.xlsx`
- Audit `dispo_order.spot_planning.exported` nur bei erfolgreicher Auslieferung (Counts je Blatt)
- Unit/Feature/MySQL: `SpotDistributionExport*`; Vitest: `dispo-order-spot-distribution-export.test.tsx`
- E2E: `npm run test:e2e:spt008` (`playwright.spt008.config.ts`, Port **8033**,
  Seeder `E2ESpotDistributionExportSeeder`)
- Status: **umgesetzt / automatisiert getestet / manuell abgenommen** (PR #68);
  Harness-Härtung PR **#79** (`781ac3bf…`, CI `36125623121` SUCCESS); Diagnose PR **#78** closed unmerged;
  REP-007 Dispo-PDF und operative Blockplanung **nicht** enthalten

### DSP-DCP-001 (Abgeleiteter Dispo-Kampagnenzeitraum)

- Additiv getrennt von Calc-Origin-`campaign_period` (unverändert kopiert, read-only)
- Spalten an `dispo_orders`: `derived_campaign_period_start|end|status|at|snapshot`
- Quellen: Calendar=`planner_entries_snapshot` (`spot_count≥1`); Average/Nicht-Calendar=
  `position_flight_period` nur bei `period_open=false` und vollständigem Zeitraum;
  `time_ranges_snapshot` **nie** als Kalenderdaten
- **OA-TKP** (`spot_method=tkp` / Engine `oa_tkp`): derselbe Non-Calendar-Flight-Pfad
  für Calc-Origin/Handoff/Derived (**D3d-2a**). `period_open=true` bleibt für Derived erlaubt.
- **FD-D3d-2-01 / D3d-2b-1:** zusätzlicher **operativer** Flight
  (`operational_flight_start`/`end` an `dispo_order_positions`), getrennt vom Snapshot.
  Pflicht vor `disposed` je OA-TKP-Media-Position; hartes Gate vor `completed`
  (nicht durch `forceComplete` übersteuerbar). Kein Prefill.
- **D3d-2b-2:** React-Show-UI `DispoOrderOperationalFlightEditor`; Snapshot
  unveränderlich; Übernahme aus gültigem Handoff nur in Edit-Felder; Speichern
  über PUT `operativer-flight`. Vitest: `dispo-order-operational-flight*.test.*`
- **D3d-3a:** OA nutzt bestehenden auftragsbezogenen Materialworkflow; keine
  Spotproduktion; kein Material-Completion-Gate. Tests:
  `PoCalcTkp1d3d3aMaterialCompletionContractTest`
- **D3d-4:** isolierter OA Playwright-Smoke
  (`npm run test:e2e:po-calc-tkp-d3d4`, Port **8073**,
  `playwright.po-calc-tkp-d3d4.config.ts`, Seeder `E2EOaTkpDispoSeeder`).
  Persistenz testseitig über `CalculationWriter`; HTTP Store bleibt 422.
  Abdeckt: Handoff, Snapshot, Ops-Flight Adopt/Save, disposed-Gate,
  Material ohne Statuswechsel, Mixed, Rechte/409. Kein D4-Release.
- **D4b-1:** Save-UI an Registry-Release-Signal
  (`oa_tkp_http_mutation_allowed` = `allowsHttpMutation()`). Capability allein
  öffnet Speichern nicht. Produktive Registry bleibt planned; HTTP Store 422.
  Tests: `PoCalcTkp1d4b1SaveReleaseGateTest`, Vitest `isOaTkpSaveBlocked`.
  Dok: `docs/readiness/PO-CALC-TKP-1D4b1-auftrag-2026-10-27.md`.
- **D4b-2:** Positive HTTP Create/Update über reguläre Controller, Release nur
  per Test-Fake. Abdeckt: Create/Update/Repricing, Lock 422, Expected-Token 409
  (Rebind), Method-Switch Spot↔OA verboten, Mixed Spot+OA, 403, Planned-422,
  Preisliste/Plattform/Allokation/`native_ad`/Budget/SO fail-closed.
  Tests: `PoCalcTkp1d4b2HttpCreateUpdateTest`. Produktive Persistenz geschlossen;
  echte Stammdaten fehlen; D4d offen.
  Dok: `docs/readiness/PO-CALC-TKP-1D4b2-auftrag-2026-10-27.md`.
- **D4c-1:** Go-live-Stammdaten-Readiness + leere Importvorlagen (41 Paare,
  2026/2027, keine erfundenen TKPs). Domain-Importer vorhanden; CLI fehlt → D4c-2.
  Dok: `docs/readiness/PO-CALC-TKP-1D4c1-auftrag-2026-10-27.md`,
  `docs/readiness/import-templates/`.
- **D4c-2:** Sichere Artisan-Import-CLI über bestehende Importer + atomare
  Activate/Archive (`OaTkpPriceListActivationService`, MySQL-`GET_LOCK`).
  Draft-only Preislisten-Import; keine Überschreibung von active/archived;
  Activate nur explizit (`--archive-previous` für Vorgänger). Kein HTTP,
  kein produktiver Import, kein Registry-Flip. Tests:
  `PoCalcTkp1d4c2ImportCliTest`, `PoCalcTkp1d4c2ActivateConcurrencyMysqlTest`.
  Dok: `docs/readiness/PO-CALC-TKP-1D4c2-auftrag-2026-10-27.md`.
- **D4c-3:** Fachliche Abnahmematrix 41×2026/2027; 0 belegte Listen-/Mindest-TKPs;
  Plattformen/Targetings offen. Dok:
  `docs/readiness/PO-CALC-TKP-1D4c3-auftrag-2026-10-28.md` (PR #195).
- **D4c-4a:** Targeting-Stammdatum `minimum_tkp_surcharge` (Default 0) + Import;
  Listen-Aufschlag unverändert. Selection-Snapshot damals OUT. Tests:
  `PoCalcTkp1d4c4aTargetingMinimumImportTest`,
  `PoCalcTkp1d4c4aMysqlSchemaTest`. Registry planned.
  Dok: `docs/readiness/PO-CALC-TKP-1D4c4a-auftrag-2026-10-28.md`.
- **D4c-4b (FD-D4c-4b):** Gesamt-Mindest-TKP –
  `final < effective_minimum` → Sonderfreigabe (Gleichheit ok);
  Basis unter Grundminimum allein nicht. Snapshots getrennt
  (`price_list_minimum_tkp_snapshot`, `minimum_tkp_surcharge_snapshot`).
  Tests: `OaTkpNormalEngineTest` (D4c4b-*), `PoCalcTkp1d4c4bEffectiveMinimumTest`,
  Assessor-Legacy vs. Neu in `PoCalcTkp1c1UnderMinApprovalTest`,
  Preview-Fall-8 in `PoCalcTkp1d2aDataContractTest`. Registry planned.
  Dok: `docs/readiness/PO-CALC-TKP-1D4c4b-auftrag-2026-10-28.md`.
- **D4c-4c:** OA Admin-Backend (JSON) Preislisten/Targetings/Plattformen;
  Rechte **Admin-only** (`manage-oa-tkp-master-data`, Management auch lesend 403);
  Draft→Validate→Activate/Archive; Audit; Active/Archived unveränderlich;
  Activate-Vollständigkeit **gemeinsam** Admin+CLI über `ActivationService`
  (aktive InventoryMediumRules, fail-closed ohne Rules).
  Tests: `PoCalcTkp1d4c4cAdminBackendTest` (inkl. Management-403),
  `PoCalcTkp1d4c2ImportCliTest` (incomplete/no-rules),
  `OaTkpPriceListYearLockReentrantTest`; Concurrency
  `PoCalcTkp1d4c2ActivateConcurrencyMysqlTest`. Keine UI. Registry planned.
  Dok: `docs/readiness/PO-CALC-TKP-1D4c4c-auftrag-2026-10-29.md`.
- **D4c-4d:** OA Admin-UI (Inertia) Hub + Preislisten/Targetings/Plattformen;
  Menü nur Admin; Draft-Matrix editierbar, Active/Archived read-only;
  Unsaved-Warnung; Validate + Activate mit Dry-Run/Archiv-Hinweis;
  JSON-Vertrag 4c unverändert (`expectsJson`). Tests:
  `PoCalcTkp1d4c4dAdminUiTest`, Vitest `oa-tkp-admin.test.ts`,
  Regression `PoCalcTkp1d4c4cAdminBackendTest`. Registry planned.
  Dok: `docs/readiness/PO-CALC-TKP-1D4c4d-auftrag-2026-10-29.md`.
- **D4c-4j-1:** `oa_platform_medium_rules` + Helper `OaPlatformMediumRules`
  (ohne Writer-Enforce). Tests: `PoCalcTkp1d4c4j1PlatformMediumRulesTest`
  (SQLite + MySQL). Registry planned. Dok:
  `docs/readiness/PO-CALC-TKP-1D4c4j1-auftrag-2026-10-31.md`.
- **D4c-4j-2/3:** Admin-Matrix Plattform × Kernmedium (GET/PUT, `revision_token`,
  409, Soft-Deactivate, Audit, DELETE 405, Inertia/Hub). Tests:
  `PoCalcTkp1d4c4j2PlatformMediumRuleAdminTest` (SQLite + MySQL),
  Regression `PoCalcTkp1d4c4dAdminUiTest`, Vitest `oa-tkp-admin.test.ts`.
  Kein Resolver-Enforce, Registry planned. Dok:
  `docs/readiness/PO-CALC-TKP-1D4c4j23-auftrag-2026-11-03.md`.
- **D4c-4j-4a:** Lieferdatei auf `main` (PR #208); lokal auf `dispo_mat_core`
  Schema 4j-1 + drei inaktive Plattformen (`spotify`/`youtube`/`deezer`).
  Rules damals 0; keine Aktivierung. Dok:
  `docs/readiness/PO-CALC-TKP-1D4c4j4a-auftrag-2026-11-04.md`.
- **D4c-4j-4b:** lokal auf `dispo_mat_core` nach PR #209: drei aktive Midroll-Rules
  + Aktivierung Spotify/YouTube/Deezer via Admin-HTTP; Stream-/Influencer 0;
  4j-5 damals gesperrt; Registry planned. Dok:
  `docs/readiness/PO-CALC-TKP-1D4c4j4b-auftrag-2026-11-04.md`.
- **D4c-4j-KORR:** V1 ohne Endnutzer-Plattformauswahl; Midroll = Bundle; OA-005/006
  Future; 4j-5 alter Zuschnitt verworfen. Dok:
  `docs/readiness/PO-CALC-TKP-1D4c4j-korr-po-vertrag-plattformmodell-v1-2026-11-05.md`.
- **KORR-1…4 erledigt** (Stand 09.11.2026): Vertrag, Readiness, Runtime ohne
  Plattformpflicht (PR #216), E2E fünf Medien (PR #217, CI `42394888095`
  success).
- **D4d ABGESCHLOSSEN** (10.11.2026): Registry `oa_tkp×tkp` = released/v1;
  PRE-3 Listen active; WIRE/UI-WIRE/REL/E2E auf `main` (#224/#225/#226);
  Post-Merge-CI #226 `42895484827` success inkl. isoliertem Step
  `Browser PO-CALC-TKP-1D4d-E2E release smoke` (Port **8075**, eigene SQLite,
  Guard gegen `dispo_mat_core`). Signale Capability=false /
  Preview+Mutation true; Midroll 80/20, DMP→105, Freeze `oa_tkp/tkp/v1`;
  kein +15. **OA-003 Festpreis: ABGESCHLOSSEN (12.11.2026)** – PO-Vertrag
  (`docs/entscheidungen/PO-CALC-TKP-OA003-fixed-price.md`); OA003-1 #230
  Settlement/Approval, OA003-2 #231 Backend, OA003-3 #232 Wizard-UI (Vitest),
  OA003-4 #233 Fixed-Price-Browser-Smoke
  (`playwright.po-calc-tkp-oa003-4-e2e.config.ts`, Port 8078, 6 Tests; Merge
  `573c1c330abc0ebeba4a38747cc6d90ee67d685f`); Post-Merge-CI `43220059401`
  success inkl. OA003-4-Browser-Step. **NATIVE-1 Foundation (12.11.2026):**
  generisches `free_position`-Fundament (Kind, Registry planned,
  `FreePositionEngine`, `CommercialPricingCalculator`); Unit-/Foundation-
  Tests A–G + OA-/Spot-Regression. **Native-Ad weiterhin nicht buchbar**;
  Pair nicht released; Podcast-Rule OUT. **NATIVE-3 Wizard-UI (13.11.2026):**
  Vitest `free-position-wizard.test.ts` (Detection, `free_price`-Payload ohne
  `media_gross`/Spot-/OA-Felder, Rabatte erhalten, Hydration `free_price`/
  `media_gross`, Free↔Spot/TKP-Cleanup, Preview-Sperre) und
  `free-position-editor.test.tsx`; Feature `FreePositionWizardPropsTest`
  (`free_price` in Edit-Props, Pair ohne Fake planned); Browser-Smoke
  `po-free-position-native-3.spec.ts` (isoliert: Editor ohne
  Spot/OA-Felder, sichtbares Free-Preisjahr, 5000 + 10 % → N/N 4500, Save/Reload, Update 7000 + AE,
  ungültiger Preis); CI-Step in `tests.yml`. Pair weiter planned.
  **NATIVE-4 Dispo/Freeze (13.11.2026):** Unit `DispoPositionMethodClassifierTest`
  (Free AND-only; free×average/spot×free/free×tkp/oa×free inkonsistent;
  neutrale Meldung); Feature `FreePositionDispoIntegrationTest` (Hauptfall
  5000/10 %/20 %/15 % AE → 500/900/540/3060 eingefroren; Mixed Spot+Free,
  OA Normal+Free, OA Fixed+Free, Spot+OA+Free mit Reihenfolge; Teilübernahme
  nur Free; historische Stabilität nach Live-Änderung inkl. Show-Props;
  `planning_responsibility_key=redaktion`; Partial-Freeze und Wrong-Pair
  fail-closed ohne Dispo; Adoption-Liste; Produktionszeile für Free
  abgelehnt); Vitest `dispo-position-method-classification`,
  `dispo-order-adoption-display`, `dispo-order-oa-show-display` („Freie
  Preisposition“ ohne Spots/Länge); Browser-Smoke
  `po-free-position-native-4.spec.ts` (isoliert Port 8080: Free speichern →
  Dispo-Create-Detail → Übernahme → Show-Meta + DB-Freeze); CI-Step in
  `tests.yml`. Pair weiter planned.
  **NATIVE-2 Writer/HTTP (13.11.2026):**
  Feature-Tests `tests/Feature/Calculation/FreePosition/` (Writer: Hauptfall
  5000/4500/3600/540/3060, Flags/AE aus, Rate-Approval, Mixed Spot+Free /
  OA Normal+Free / OA Fixed+Free / Spot+OA+Free mit Reihenfolge,
  Header-only, 5000→7000, Methodenwechsel, Budget negativ; HTTP: Preview/
  Create/Update/Reload mit Registry-Fake, ohne Fake blockiert, `free_price`
  Pflicht/ungültig/Fremdfeld, native_ad→free_position→persist;
  StandardOffer negativ) + Unit `FreePositionWriterPositionResolverTest`.
  Registry-CATALOG war planned bis NATIVE-5. **NATIVE-5 Release (14.11.2026):**
  Registry `free_position×free_position` = released/v1; Datenmigration Native-Ad
  Free-Position + Podcast-Rule; MORE-Kombi Online Audio OUT; Browser-Smoke
  `po-free-position-native-5.spec.ts` (Port 8080, kein Fake); operativ auf
  `dispo_mat_core` nach Merge #245 + Migration (15.11.2026). **V1 Budget:** Spot-only
  (PO-OA-BUDGET-V2). **Future:** Plattform / OA-005/006. **V2:** Standardangebote
  (PO-STD-V2); OA-/Free-/Mixed-Budget (PO-OA-BUDGET-V2).
  Historische Go/No-Go/OA004-DEC bleiben Beleg. Dok:
  `docs/readiness/PO-OA-NATIVE-1-readiness-2026-11-12.md`,
  `docs/readiness/PO-CALC-TKP-1D4d-E2E-readiness-2026-11-10.md`,
  `docs/readiness/PO-CALC-TKP-1D4d-go-no-go-2026-11-09.md`,
  `docs/readiness/PO-CALC-TKP-1D4d-OA004-po-entscheidung-2026-11-09.md`,
  `docs/readiness/PO-CALC-TKP-OA003-fixed-price-readiness-2026-11-11.md`.
- Status: `complete|partial|open|legacy`; Legacy = Bestand ohne Backfill
- Freeze in Create/Revision-TX nach Positions-Snapshots + Dyn-Feld-Capture; keine Live-Neuberechnung
- Konflikt Calc↔Derived: Create erlaubt; UI-Hinweis
- Completion (BL-P8-02d + D3d-2b): **sechs** Checks
  (`required_fields`, `open_sales_inquiry`, `invoice_end_months`,
  `oa_operational_flight`, `customer_confirmation`, `approvals`); Positions-`open`
  überspringt Invoice-Ende; `invalid` blockiert – methodenagnostisch (auch für
  `tkp`); OA-Ops-Flight zusätzlich hart; **kein** Material-Gate
- Spätere Rechnungslogik nur bei `complete` vorbereitet – **keine** Rechnungsautomatik
- Unit/Feature/MySQL: `*CampaignPeriod*`; OA: `PoCalcTkp1d3d2aFlightContractTest`,
  `PoCalcTkp1d3d2b1OperationalFlightTest`, `PoCalcTkp1d3d3aMaterialCompletionContractTest`,
  `OperationalFlightContractTest`,
  `DispoOrderCompletionReadinessPeriodStateTest`; Vitest: `derived-campaign-period.test.ts`
- E2E: `npm run test:e2e:dspdcp001` (`playwright.dspdcp001.config.ts`, Port **8034**,
  Seeder `E2EDerivedCampaignPeriodSeeder`)
- Merge: PR **#69** auf `main` (`7f0ea7b…`)
- Abbinder / Kundenexport aus Kalkulation: **bewusst nicht**
- Manuelle Abnahme: laut PR #69-Body und verfügbarer Repo-Dokumentation **noch offen**

### BL-P8-02a (Operativer Statuskern / PO-BLP802A-1)

- Erlaubte Kanten: `at_disposition`→`in_progress`; `in_progress`↔Material fehlt/erhalten;
  `in_progress`/`material_received`→`disposed`; Wiederöffnung `disposed`→`in_progress`
  mit Pflichtbegründung
- Rollen: Disposition/Admin/Management JA; Vertrieb/Produktmanagement NEIN
- `lock_version` + 409; append-only `dispo_order_status_events` + Audit
- Vier-Augen / Draft-Edit / SPT-008 / DSP-DCP unverändert
- Unit: Transition-Matrix; Feature: Rechte/Lock/Reopen; MySQL-Concurrency;
  Vitest Actions; E2E `npm run test:e2e:blp802a` (Port **8035**)
- Manuelle Abnahme: **erfolgreich** (PR #71)
- `BL-P8-02` insgesamt **teilweise**

### BL-P8-02c (Kundenbestätigung Ausnahmeweg / PO-BLP802C-1)

- Draft: Checkbox + Pflichtgrund; Clear entfernt Grund; Rollen Sales/Admin/GF
- Submit ohne Ausnahme → 422; mit Ausnahme → Snapshot im ApprovalRequest
- Approve ohne Acknowledgement → 422; mit Acknowledgement → `at_disposition`
- Reject ohne Acknowledgement möglich; Special Approval ebenfalls Ack-Pflicht
- Revision erbt Ausnahme nicht; Locking 409
- Unit/Feature/MySQL/Vitest; E2E `npm run test:e2e:blp802c` (Port **8037**)
- AT-16 nach manueller Abnahme erfüllbar; UPL-001 **vollständig** über BL-P9-01a (A∨B)

### BL-P8-02e (Completed-Reopen + Storno / PO-BLP802E-1)

- Completed-Reopen: nur Admin/Management, `completed → in_progress`, Pflichtgrund
- Storno → `cancelled`: Disposition/Admin/Management; erlaubte Quellen; terminal
- Feature/MySQL/Vitest; E2E `npm run test:e2e:blp802e` (Port **8039**)
- Merge PR **#77** (`5a8543dc…`); manuelle Abnahme **SUCCESS**; AT-19 / STA-004 / STA-005 erfüllt
- `BL-P8-02` **ERLEDIGT** (UPL-001 via BL-P9-01a)

### BL-P9-01a (Upload-Fundament + Kundenbestätigung / PO-BLP901A-1)

- Upload `customer_confirmation` im Draft; Submit A∨B (Upload oder Ausnahme)
- Rollen Upload: Sales/Admin/Management; Archiv: Admin; Download: Dispo-Leserecht
- Kein Hard-Delete; 50 MB; MIME-Blockliste (keine enge PDF-Whitelist)
- Approval-Snapshot Upload-Metadaten; zentrale Liste
- Feature/MySQL/Vitest; E2E `npm run test:e2e:blp901a` (Port **8040**)
- PR **#80** MERGED (`3ba505735…`); Post-Merge CI `36152091905` SUCCESS
- Manuelle Abnahme: **SUCCESS** (Feature-HEAD `7674a401…`)
- UPL-001 **ERFÜLLT**; UPL-005 Kundenbestätigungs-Pfad **ERFÜLLT**; UPL-006 **ERFÜLLT**
  (echter 50-MB-HTTP-Nachweis; MySQL-Concurrency)
- UPL-004 teilweise (Dyn-Feld-Dateien offen); UPL-007 folgt BL-P9-01b; `BL-P9-01` teilweise

### BL-P9-01b (Materialuploads + Audio / PO-BLP901B-1)

- Generischer Materialupload für feste Kategorien; Audio MP3/WAV + Stream/Range
- Rollen Upload: Sales/Disposition/Admin/Management; PM NEIN; Archiv: Admin
- Statusmatrix laut PO-BLP901B-1; keine Freigabeinvalidierung; kein Status-Automatismus
- Feature/MySQL/Vitest; E2E `npm run test:e2e:blp901b` (Port **8041**)
- PR **#82**; Feature-HEAD `0adacb3c4a83f8b763a83b51916c4e5342a68623`;
  CI Run `36182337813` SUCCESS
- Manuelle Abnahme: **SUCCESS** (Port **8041** / `e2e-bl-p9-01b.sqlite`;
  Smoke + echte abspielbare MP3 filesamples sample1, play/seek)
- UPL-007 **ERFÜLLT**; UPL-005 feste Kategorien **ERFÜLLT**; UPL-006 weiter;
  UPL-004 teilweise (Dyn-Feld-Dateien → BL-P9-01c); `BL-P9-01` teilweise

### BL-P9-01c (Dyn-Feld-Dateien / PO-BLP901C-1)

- Dynamisches Datei-Feld am Dispoauftrag; Upload erscheint in zentraler Liste als
  „Dynamisches Feld“ mit Feldlabel (+ Positionsbezug)
- Ersetzen: zwei Zeilen (eine archiviert); Admin-Archiv: Feld leer, Eintrag archiviert
- Rollen Upload wie 9-01b; ProductManagement POST **403**; gesperrter Status **422**
- Feature/MySQL/Vitest; E2E `npm run test:e2e:blp901c` (Port **8042**,
  `E2EDynamicFieldUploadSeeder`)
- PR **#86** MERGED (`68cc87569ec2f71822dd253f83e14e262a3255db`); Post-Merge
  CI Run `36249359170` SUCCESS
- Smoke-HEAD (historisch) `114a23371ccb563dd50c7037c5846523078a1a68`
  (≡ pre-rewrite `f1140a6…`, CI `36240049854`)
- Feature-HEAD (historisch, Merge-Quelle) `1afe9048a8ecc54ef595013cc69d253ea08709a0`
  (Abnahme-CI zuvor `525faab…` / Run `36244779460`)
- Browser-Smoke Port **8042** / `e2e-bl-p9-01c.sqlite`: **BESTANDEN** (Fälle 1–7)
  - Fixes im Smoke: Pflicht-UI für `file` ausgeblendet; Blockliste um
    `application/vnd.microsoft.portable-executable` ergänzt
- Formale PO-Abnahme: **ERFOLGREICH** (manuell abgenommen)
- UPL-004 **ERFÜLLT**; `BL-P9-01` **ERLEDIGT**

### BL-P8-02b (Rückfrage Vertrieb / PO-BLP802B-1)

- Ask-Kanten: `at_disposition|in_progress|material_missing|material_received` → `sales_inquiry`
- Answer-Kante: `sales_inquiry` → `at_disposition` (aktiv; kein Auto-Restore)
- Rollen Ask: Disposition/Admin/Management; Answer: Sales/Admin/Management;
  PM weder Ask noch Answer; Disposition nicht Answer; Sales nicht Ask
- Pflichtnotiz `question`/`answer` (trim, max 2000); stale lock 409
- Append-only `dispo_order_comments` (CMT-003; CMT-002 für diese Typen);
  StatusEvents + Audit atomar; ein offener Zyklus
- UI: Ask/Answer-Dialoge + Kommunikationshistorie; allgemeine Comment-UI folgt BL-P9-02a
- **Nicht** enthalten damals: CMT-001, NOT-001/NOT-002, Uploads, Completed/Cancelled
- Unit/Feature/MySQL/Vitest; E2E `npm run test:e2e:blp802b` (Port **8036**)
- Manuelle Abnahme: **noch offen** (separater Browsertest)
- `BL-P8-02` insgesamt **teilweise**

### BL-P9-02a (allgemeine Kommentare / PO-BLP902A-1)

- Typ `general` in `dispo_order_comments`; Create `POST …/kommentare`
- Rollen: Dispo-View (Admin/Sales/Disposition/Management); PM nur mit
  `can_view_dispo_orders`; Gast/PM ohne Flag 401/403
- Schreiben in allen 11 Statusen; kein Status-/Lock-/Freigabe-Effekt
- Textlimit 2000; CMT-002 Unveränderbarkeit; Audit `dispo_order.comment.created`
- Gemischte Historie mit Rückfrage/Antwort
- **Nicht** enthalten: NOT-001/NOT-002, Outbox, Mail, In-App
- Feature `DispoOrderGeneralCommentTest`; Vitest Historie/Formular;
  E2E `npm run test:e2e:blp902a` (Port **8043**, `e2e-bl-p9-02a.sqlite`)

### BL-P9-02d (Freigabe-Mails / PO-APPROVAL-NOTIFY-1)

- Approve/Reject → Outbox in Fach-TX; Empfänger `submitted_by_id`
- Regular/Special; Label im `event_label`; keine Begründung in Payload/Mail
- Suppress-Audit; Outbox-Write-Fail rollt Entscheidung; SMTP-Fail nicht
- Delivery-Whitelist erweitert; Ask/Answer unverändert
- Feature `DispoOrderApprovalOutboxTest`; isolierter Mail-Fake-Smoke
- **Nicht** enthalten: Submit, Invalidierung, Admin-Outbox-UI, In-App

### BL-P4-02d (Preisabschluss Festpreis / N/N)

- **Auf `main` (PR #60), getestet und manuell abgenommen**
- Positionsfeld **`pricing_settlement_mode`**: `normal` (Rabatt-/AE-Pipeline) oder
  `fixed_price` (vereinbarter N/N-Endbetrag); Basis bleibt **`average`** oder **`calendar`**
- Registry-Methode **`fixed_price`** weiter **`planned`** – **nicht** der live wählbare Weg
- Festpreis: Mediabrutto aus gewählter Basis; kein Forward-Rabatt/AE auf den Fest-N/N;
  AE rückwärts aus dem Festpreis; N/N-Endinvest unverändert; effektiver Payfaktor und
  Positionsabschlag rückwärts; `fixed_price_nn` = `nn_invest`
- Wechsel `fixed_price` → `normal`: `fixed_price_nn` wird geleert; Rabattpipeline greift wieder
- Pin-Vertrag **02a** bei Abschluss-/Basiswechsel unverändert
- Budget-Vorschlag übernehmen: Abschluss zurück auf **`normal`**
- Dispo-Snapshot/-Anzeige: `pricing_settlement_mode`, `fixed_price_nn`
- Feature: `SpotClassicFixedPriceSettlementTest`; MySQL: `SpotClassicFixedPriceSettlementMysqlTest`
- Vitest: `pricing-settlement.test.ts`, `pricing-settlement-section.test.tsx`
- E2E: `playwright.blp402d.config.ts` (Port **8026**, Seeder `E2ESpotComponentsSeeder`)
- `BL-P4-02` insgesamt weiter teilweise offen (Abbinder SPT-013, operative Blockplanung; SPT-008 abgenommen; Tandem/Tridem siehe **02e**)

### BL-P4-02c (Spot-Komponenten / AT-04)

- Abnahme **AT-04** (Hauptspot + Allonge) **umgesetzt und manuell abgenommen** (PR #59):
  beide Strategien, Average + Calendar, Preview=Store, Freeze/Admin-Stabilität,
  Dispo-Snapshot; spotgewichteter Durchschnittspreis; Komponenten-Payload
  absent/`null`/`[]`; Strategie-Mismatch 422; kanonische Labels; Admin-`lock_version`/409;
  Calendar-Einträge bleiben beim kompatiblen Inventar-/Strategiewechsel erhalten
- Unit-/Feature-/MySQL-/Vitest-/Playwright (`playwright.blp402c.config.ts`, Port 8025)
- SPT-012 siehe **BL-P4-02e**; SPT-013 nur teilweise (Abbinder offen); SPT-014 Hauptspot/Allonge umgesetzt;
  SPT-015 unverändert; `fixed_price` planned; SPT-008 Export umgesetzt + manuell abgenommen (PR #68); `BL-P4-02` insgesamt teilweise

### BL-P4-02b (Kalenderplaner / AT-02)

- Abnahme **AT-02** mit `SPT-005`–`SPT-007` (+ Anzeige-Teil `SPT-008`): **Wochenmatrix**
  Mo–So × Preisstunden; Datum bestimmt Tagesgruppe; jede Zelle `(Datum, Stunde)` mit
  eigener Spotanzahl und Stundenpreis; Mo–Fr/Sa/So korrekt (nur Basisgruppen, keine
  abgeleiteten `mo_sa`/`mo_so`)
- Jahresvertrag: Kalenderdaten müssen zum Preisjahr der gepinnten Liste passen; gemischte Jahre fail-closed; UI zeigt Preisjahr und Hinweis auf getrennte Positionen
- Wochen-/Monatsnavigation + „Aktuelle Woche“; Einträge außerhalb der sichtbaren Woche bleiben im React-State (`SPT-007`)
- Methode `calendar`: keine parallelen Average-`time_ranges`; leere/0-Zellen entfernen den Eintrag
- Registry-Freigabe `spot_classic`/`calendar` **released/v1** (`BL-P4-02b` umgesetzt, PR #58); `fixed_price` weiter `planned`
- Persistenz/Roundtrip `planner_entries`; Dispo übernimmt `planner_entries_snapshot`; Show/Create-Dialog lesbare Anzeige (chronologisch unverändert)
- Dispo-Export der Verteilung (`SPT-008` Export) in eigenem Slice umgesetzt (siehe Abschnitt SPT-008);
  **nicht** Teil von PR #58
- Kompatibel mit Origin-Retention (PR #57): kein AT-04-/Festpreis-Claim
- Unit: `CalendarCalculationTest`
- Feature: `SpotClassicCalendarCalculationTest` (inkl. `price_list_hours_by_id` in Wizard-Props), `SpotClassicCalendarYearContractMysqlTest`, `BlP402bWithOriginRetentionCompatTest`
- Vitest: `spot-calendar-planner.test.tsx`, `pricing-calendar.test.ts`, `dispo-planner-display.test.ts`
- isolierte Playwright-Suite `playwright.blp402b.config.ts` (Port **8022**, DB `database/e2e-bl-p4-02b.sqlite`)

## Mindestabnahme

| ID | Betroffene Anforderungen | Szenario | Erwartung |
|---|---|---|---|
| AT-01 | SPT-001–SPT-004, SPT-009, PRI-006 | Mo–Fr, zwei Preiszeiträume mit eigener Spotanzahl | Jeder Zeitraum separat; Summe der Zeitraumssummen; Index und Rundung unverändert |
| AT-02 | SPT-005–SPT-007 (+ Anzeige SPT-008) | Planer über Mo–Fr, Samstag und Sonntag | Datum bestimmt Tagesgruppe; jede Zelle nutzt richtigen Stundenpreis; ein Preisjahr je Position |
| AT-03 | SPT-009, SPT-010 | Single-Spots mit 46 s und 100 s | 46 s erzeugt nur Hinweis; beide berechenbar mit dem Index der gültigen Jahresstaffel (2026: 95) |
| AT-04 | SPT-012–SPT-014 | Hauptspot plus Allonge | Komponenten sichtbar; je Regel einzeln oder über Gesamtlänge gerechnet |
| AT-05 | SWF-001–SWF-005 | Trailer 20 s, +30 %, Zeitfenster | Sekundenpreis × 20 × 1,30; kein Spotlängenindex |
| AT-06 | COM-001–COM-004 | 10 % und danach 5 % Positionsrabatt, optional 10 % Auftrag | 14,5 % bzw. 23,05 % effektiv; Grenze gegen kumulierten Nachlass; keine Addition zu 15 % |
| AT-07 | COM-005–COM-008 | 15 % AE mit AE-fähigen und nicht AE-fähigen Zeilen | AE nach Rabatt ausschließlich auf AE-fähiger Basis |
| AT-08 | OA-005–OA-009 | Zwei Plattformen, Pre-/In-Stream und Targeting | Detailmengen ergeben Gesamtmenge; Targeting additiv; Invest korrekt (**V1 / 4j-KORR:** Plattformteil = Future; Abnahme ohne Plattformauswahl nach KORR-3/4) |
| AT-09 | OA-001–OA-003 | Unter effektivem Mindest-TKP (D4c-4b: Final-TKP gegen Grundminimum plus Targeting-Mindestaufschläge); OA-003 Festpreis zusätzlich immer Sonderfreigabe | Speichern möglich; Sonderfreigabe vor Disposition. Normal-TKP V1 released (D4d). **OA-003 ABGESCHLOSSEN (12.11.2026).** **NATIVE-5** operativ (15.11.2026). **V1 Budget:** Spot-only; OA-Budget = **V2** (PO-OA-BUDGET-V2, kein V1-Blocker). **Future:** Plattform / OA-005/006. **V2:** Standardangebote (PO-STD-V2); OA-/Free-/Mixed-Budget; fail-closed OA-TKP in Standardangeboten und Budget bleibt |
| AT-10 | SOC-001–SOC-006 | Paket aus Story, Reel und Booster | Unterpositionen und Medien-/Boostertrennung; initial kein Rabatt/AE |
| AT-11 | PRO-001–PRO-007, PRO-01–PRO-09 | Produktion mit Menge 0; Listenpreis, Listenabweichung, individueller Preis ohne Liste; alle freigegebenen Profile; Standardangebote mit Produktion | Preislistenbezug; Überschreibung nur mit Begründung/Freigabe; individuelle Preise ohne Liste nicht rabatt-/AE-fähig; Free-Position-Preisjahr bleibt gespeichert; Media bleibt kalkulierbar |
| AT-12 | AUTH-004, AUTH-005 | Ersteller versucht eigene Freigabe | Server blockiert; andere berechtigte Person kann freigeben |
| AT-13 | APR-004 | PO-AT13-CC-1: aktive CC archivieren bei `at_disposition` (Preis-Edit am genehmigten Dispo weiter außerhalb) | Status `draft`; voller Freigabezyklus erneut; Approval-Historie bleibt; Audit mit Akteur/Ursache/`approval_request_id` |
| AT-14 | VER-001–VER-007 | Admin ändert Feldname und Preis | Alter Vorgang unverändert; neuer Vorgang verwendet neue Version |
| AT-15 | DSP-001–DSP-003 | Position zweimal in getrennte Dispoaufträge übernehmen | Kennzeichnung, erneute Auswahl und unabhängige Snapshots |
| AT-16 | UPL-001–UPL-003 | Kein Upload, aber Ausnahme | Ausnahmegrund Pflicht und ausdrücklich mitfreigegeben (BL-P8-02c; automatisiert + manuell abgenommen). Uploadweg A über BL-P9-01a umgesetzt und manuell abgenommen (PR #80) |
| AT-17 | STA-002, CMT-003 | Dispo stellt Rückfrage, Vertrieb antwortet | Pflichtnotizen, Historie und aktive Rückkehr zu Liegt bei Disposition |
| AT-18 | STA-006, INV-003 | Rechnungsmonat fehlt | Abschluss blockiert; Admin-Override nur mit Begründung und Audit (BL-P8-02d; automatisiert + manuell abgenommen, PR #76) |
| AT-19 | STA-004, STA-005 | Storno nach Abschluss | Nur berechtigt und mit Begründung; Historie vollständig (BL-P8-02e; automatisiert + manuell abgenommen, PR #77) |
| AT-20 | AUD-001–AUD-004 | Änderung, Download, Export und Kommentar | Aktionen protokolliert; reine Ansicht nicht protokolliert |
| AT-21 | PRI-001–PRI-006 | Fehlerhafte Preisimportdatei | Vorschau und Fehlerbericht; keine Teilaktivierung |
| AT-22 | AUTH-001, STA-003 | Disposition versucht Rabatt zu ändern | Server blockiert; Rückfrage an Vertrieb bleibt möglich |
| AT-23 | CAL-001, CAL-005 | 10 Spot Classic Radio Hamburg und 5 ROCK ANTENNE Hamburg, abweichende Längen/Stunden/Rabatte | Eine Kalkulation; Live-Gesamtsumme; Positionen separat editierbar |
| AT-24 | SPT-015 | Standardlänge vorbelegt, dann abweichende Sekunden | Feld sichtbar und frei; Preis und Dispo-Snapshot nutzen die tatsächliche Länge |
| AT-25 | BUD-003–BUD-006 | Zielbudget N/N, zwei Sender, gleich verteilen | Deterministischer Spot-Mehrsender-Vorschlag ohne bestehendes Senderverhältnis; editierbar. V1 Spot-only (PO-OA-BUDGET-V2) |
| AT-26 | BUD-007 | Zielbudget, das sich nicht ganzzahlig teilt | Ganzzahlige Spotmengen; Rest oder Überschreitung transparent. V1 Spot-only |
| AT-27 | BUD-008 | Vorschlag anzeigen, verwerfen, dann explizit übernehmen | Ohne Übernahme unverändert; nach Übernahme Mengen gesetzt und weiter editierbar. OA-TKP/Free-Position Budget fail-closed = V1-Vertrag |
| AT-28 | STD-004, STD-005 | Veröffentlichung, Vertrieb übernimmt und ändert Mengen | Eigenständige Kundenkalkulation; Standardangebot unverändert. **Regression** vorhandener Stand; vollständiger Produktumfang = **V2** (PO-STD-V2) |
| AT-29 | STD-007, DSP-007 | Dispoauftrag direkt am Standardangebot | Serverseitig unzulässig; nur aus Kundenkalkulation. **Regression**; vollständiger Produktumfang = **V2** |
| AT-30 | AUTH-006, AUTH-007 | Nutzer nur Produktmanagement | Standardangebote erlaubt; Kundenkalkulationen/Dispo ohne Extra-Recht verweigert. **Regression**; vollständiger Produktumfang = **V2** |
| AT-31 | STD-002, STD-008 | Entwurf veröffentlichen, archivieren | Status, Autor, Veröffentlichungszeitpunkt und Audit vollständig. **Regression**; vollständiger Produktumfang = **V2** |
| AT-SPOT-INDEX-1 | PO-SPOT-INDEX-1, SPT-009, SPT-015 | Staffel 2026, synthetische 2027-Staffel, individuelle Sender-/Kombistaffel, fehlende Staffel, Snapshot nach Versionswechsel, historischer Pin nur `spot_classic` | 2026 unverändert; 2027 nur mit gepflegter Staffel; keine stillen Fallbacks; SWF unverändert; kein Pin für nicht indexpflichtige Profile |

## Pflichtklassen für Negativtests

**PO-OA-BUDGET-V2 (15.11.2026):** Die bestehenden Negativtests
Budget-Propose/-Apply mit OA-TKP bzw. Free Position (fail-closed) sind der
gewünschte V1-Vertrag und keine temporären Blocker-Tests.

- Zugriff ohne Anmeldung,
- Rolle ohne Berechtigung,
- Ersteller = Freigeber,
- veraltete Versionsnummer bei konkurrierender Bearbeitung,
- veralteter Schema-Fingerprint beim Anlegen (Konfigurationsdrift, 409 vor 422),
- deaktivierte Kombination oder Option,
- ungültiger Statusübergang,
- fehlende Pflichtbegründung,
- negative oder nicht ganzzahlige Mengen,
- ungültige Preislisten-/Snapshotversion,
- Upload mit falschem MIME-Typ oder über Größenlimit,
- Division durch null bei TKP oder Payfaktor,
- verstecktes bedingtes Pflichtfeld,
- Rundungsgrenzfälle mit mehr als vier Dezimalstellen.

## Traceability

Jeder fachliche Test nennt mindestens eine Anforderungs-ID im Testnamen, Attribut
oder Kommentar. Für Anforderungen ohne sinnvollen Einzeltest wird dokumentiert,
durch welchen Integrations- oder Abnahmetest sie abgedeckt sind.

Empfohlenes Schema:

```text
test_SPT_004_average_is_unweighted
test_AUTH_004_creator_cannot_approve_own_order
test_VER_005_new_fieldset_version_does_not_mutate_existing_snapshot
```

## Definition der Fachabnahme

> **Historisch PO-V1-CLOSURE-1 / PO-GOLIVE-CUT-1-DEC:** Tag-1 richtete sich nach
> der operativen Stufenpriorisierung. **Ab 26.11.2026 verbindlich:**
> [`docs/roadmap/GO-LIVE-MASTERPLAN.md`](roadmap/GO-LIVE-MASTERPLAN.md)
> (PO-MASTER-AUDIT). Social Media, Events, Barter und Contest sind Go-live-Scope
> (je eigene Readiness). STD = V2/Regression und OA-Budget = V2 bleiben, bis der
> PO neu entscheidet. Reports/PDF = Stufe 4 (Interim: Dispo-Detail + SPT-008);
> manuelle Abnahme ≠ fehlender Runtime-Code; Betrieb (BL-P11-01) separat.

V1 ist fachlich abnahmefähig, wenn:

- die V1-relevanten Mindestfälle erfolgreich sind (`AT-01`–`AT-27` sowie übrige
  nicht-STD-Fälle); `AT-28`–`AT-31` sind **Regression** für vorhandene
  Standardoffer-Funktionalität, nicht Voraussetzung für einen vollständigen
  V1-Produktumfang Standardangebote (**V2**, PO-STD-V2),
- alle **operativ freigegebenen** MUSS-Anforderungen des Go-live-Scopes
  tracebar abgedeckt sind (`STD-*` = V2 bis neue PO-Entscheidung; OA-Budget = V2
  bis neue PO-Entscheidung; Social/Events/Barter/Contest = Go-live laut
  GO-LIVE-MASTERPLAN mit je eigener Readiness; REP-PDF = Stufe 4),
- keine offenen Fehler der Schwere kritisch/hoch bestehen,
- Preislisten- und Kombinationsinitialdaten für den operativen Tag-1-Katalog
  abgenommen wurden (Vollkatalog/MAT-003-Vollabnahme = Abnahme-Track),
- Tag-1-Interim-Exporte geprüft sind (Dispo-Detail + SPT-008); vollständige
  PDF-/Excel-/CSV-Muster = Stufe 4 / Kap. 27,
- Wiederherstellung und Berechtigungsmatrix getestet wurden (Betrieb BL-P11-01),
- offene manuelle Abnahmen (z. B. DSP-DCP-001) als Abnahme-Track geführt werden,
  nicht als fehlende Features.

V1 prüft **nicht**, dass eine Kombi in enthaltene Sender aufgelöst wird.
Eine Kombi erscheint in Kalkulation, Dispoauftrag und Dispo-PDF als
eigenständiges Inventar (`ORG-002`, `REP-007`, PO-BL-P2-01-KOMBI).
Typfilter `sender`/`kombi`, eigenständige Preislisten je Inventar und
historische Inventar-ID-/Namensstabilität bleiben Abnahmekriterien.

