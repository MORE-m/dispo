# Fortschritt V1

Stand: 31. Dezember 2026 – **PO-PHASE5-FINAL: Dokumentationsabschluss nach UX-03-Merge und Staging; einzige Phase-5-Freigabevorlage fortgeschrieben; Phase 5 weiter IN_PROGRESS, GLB-14 offen.**

Der technische Abschluss von PO-PRE-UAT-UX-03 ist akzeptiert. PR [#332](https://github.com/MORE-m/dispo/pull/332) ist gemergt (`578d6bbc`). Pre-Merge-CI `52939370239` und Post-Merge-CI `52955772710` PASS. Staging läuft mit 93 Migrationen. Staffel 2027 bleibt unverändert aktiv; die fachliche PO-Abnahme steht aus. Die einzige Phase-5-Freigabevorlage ist aktualisiert. Kein Staging-Redeploy, keine Testdatenlöschung, keine Mitarbeiter-UAT. Bericht: `docs/readiness/artifacts/po-phase5-final-2026-12-31/00-abschlussbericht.md`. Freigabevorlage: `docs/readiness/artifacts/po-go-dispo-ux-02-final-2026-12-22/01-phase5-freigabevorlage.md`.

Stand davor: 31. Dezember 2026 – **PO-PRE-UAT-UX-03 Final Gate, Merge und Staging: PR #332 gemergt; Staging 93 Migrationen; Staffeln 2026/2027 unverändert.**

UX-03 einschließlich PRO-01 bis PRO-09 ist auf Staging abgenommen. Staffel 2027 nur gelesen. GLB-14 bleibt offen. Bericht: `docs/readiness/artifacts/po-pre-uat-ux-03-2026-12-31/00-abschlussbericht.md`.

Stand davor: 30. Dezember 2026 – **PO-PRE-UAT-UX-03 Finale Erweiterung: PRO-01 bis PRO-09 auf Feature-Branch; individuelle Produktionspreise ohne Liste, Free-Position-Preisjahr, Standardangebote mit Produktion; Staffel 2027 unverändert, GLB-14 bis PO-Abnahme offen.**

Der PO hat die offenen Produktionsfragen verbindlich entschieden. Verkäufer dürfen Spotproduktion auch ohne Preisliste individuell bepreisen. Individuelle Preise ohne Liste sind nicht rabatt- und nicht AE-fähig. Freie Positionen speichern ein explizites Preisjahr. Standardangebote dürfen Produktionsleistungen enthalten; die Übernahme löst Listenpreise neu auf und verlangt Bestätigung individueller Übernahmepreise. Admin kann optionale Produktionspreislisten für geeignete Inventare einschließlich Online Audio, Podcast und Events anlegen. Bestehende operative Preise 2026/2027 wurden nicht überschrieben oder ergänzt. Damals blieb PR [#332](https://github.com/MORE-m/dispo/pull/332) offen. **Historisch:** Merge und Staging folgten am 31.12.2026. Bericht: `docs/readiness/artifacts/po-pre-uat-ux-03-2026-12-30/00-abschlussbericht.md`.

Stand davor: 29. Dezember 2026 – **PO-PRE-UAT-UX-03 Ergänzung auf Feature-Branch: Produktion optional für alle freigegebenen Profile; Live-Übersicht, Festpreis additiv, Flugzeitraum-Ausnahme; Staffel 2027 unverändert, GLB-14 bis PO-Abnahme offen.**

Die ergänzende PO-Entscheidung hebt die frühere Produktionsbeschränkung auf Spot Classic × Durchschnitt auf. Produktion nutzt weiter `production_lines`; Social Media behält den Zusatzkostenpfad. Fehlende Listen sperren die Media-Kalkulation nicht. Spotproduktion ohne Liste blieb damals fail-closed; Sonstiges war der individuelle Preispfad. Diese Einschränkung ist durch PRO-01 abgelöst. PR [#332](https://github.com/MORE-m/dispo/pull/332), damalige CI `52570098938` PASS. Kein Merge, kein Staging-Deploy. Bericht: `docs/readiness/artifacts/po-pre-uat-ux-03-2026-12-29/00-abschlussbericht.md`.

Stand davor: 29. Dezember 2026 – **PO-PRE-UAT-UX-03 auf Feature-Branch: Live-Übersicht Produktion, Festpreis mit Produktion, Flugzeitraum-Ausnahme; Staffel 2027 aktiv, GLB-14 bis PO-Abnahme offen.**

Der PO hat die tatsächliche Spotlängenindexstaffel 2027 auf Staging angelegt und aktiviert. Read-only-Prüfung und unabhängige Referenzrechnungen stimmen. UX-03 korrigiert die fehlende Produktionsanzeige in der rechten Kalkulationsübersicht, erlaubt Produktion bei Festpreis für Spot Classic × Durchschnitt und setzt die Zeitraum-Ausnahme direkt an den Flugzeitraum. PR [#332](https://github.com/MORE-m/dispo/pull/332), CI `52531646593` PASS. Kein Merge, kein Staging-Deploy, keine Änderung der Staffelwerte. Bericht: `docs/readiness/artifacts/po-pre-uat-ux-03-2026-12-29/00-abschlussbericht.md`.

Stand davor: 29. Dezember 2026 – **PO-SPOT-INDEX-1 Merge und Staging-Abnahme: PR #330 gemergt; operative Staffel 2027 weiter offen.**

PR [#330](https://github.com/MORE-m/dispo/pull/330) ist auf `main` gemergt
(`ddcd7ed0`). Post-Merge-CI `52499669117` PASS. Staging läuft auf dem Merge-SHA
mit 92 Migrationen. Die Standardstaffel 2026 ist unverändert aktiv; eine
Staffel 2027 wurde nicht angelegt. Staging-Kalkulationen und Dispoaufträge
wurden nach der Abnahme als Testdaten bereinigt. Mitarbeiter-UAT und Produktion
bleiben gesperrt. Offen bleiben die MariaDB-Bestandstests
`SwfTrailerCatalogMigrationTest` und `MasterDataTransferImporterV2PhaseBTest`
sowie der Live-Login-Test mit einem Verkäuferkonto. Bericht:
`docs/readiness/artifacts/po-spot-index-1-merge-staging-2026-12-29/00-abschlussbericht.md`.

Stand davor: 29. Dezember 2026 – **PO-SPOT-INDEX-1 Final Review: historischer Backfill nur für `spot_classic`; PR #330 bleibt bis PO-GO offen.**

Jahresabhängige, inventarspezifische und versionierte Spotlängenindex-Verwaltung.
Migration seedet nur die unveränderte Standardstaffel 2026 und pinnt historisch
ausschließlich indexpflichtige Spot-Classic-Positionen. Keine operative
Staffel 2027 erfunden. PR [#330](https://github.com/MORE-m/dispo/pull/330).
Kein Merge, kein Staging, kein Deploy ohne PO-GO.
Technischer Abschluss und operativer 2027-Abschluss bleiben getrennt.

Stand davor: 26. November 2026 – **EPIC-03-F Slice 7 + Slice-6b-Hardening auf Feature-Branch (Draft-PR).**

Verarbeitungsvertrag `2.1.0` (Paketschema bleibt `2.0.0`): Backup-Proof v2 mit
signierter Provenienz, Content-/Status-Apply-Receipts, Preisstatus-Dry-Run und
`-Apply` (`--dry-run-price-status` / `--apply-price-status`), S7-PO-01…05,
Rollback-Nachweis für `applyOperational`. Branch
`feat/epic-03-f-slice7-price-status-apply`. Slice 6b weiterhin auf `main`
gemergt (PR #279, Merge-SHA `171aad7…`). Masterplan aktualisiert: Phase 1
`IN_PROGRESS`; operativer Inhalts-/Status-Apply und CRM weiter `OPEN`; kein
`ACCEPTED`, kein Deploy, keine realen DB-Writes.

Stand davor: 26. November 2026 – **PO-MASTER-AUDIT / GO-LIVE-MASTERPLAN v1.0.0.**

Verbindliche PO-Entscheidungen PO-01…PO-07 und zentraler Go-live-Fahrplan
(Phase 0–9) dokumentiert. Führendes Dokument:
`docs/roadmap/GO-LIVE-MASTERPLAN.md`. Widersprechende Go-live-Abgrenzungen in
`PO-GOLIVE-CUT-1-DEC` und `PO-V1-CLOSURE-1` (u. a. Social/Events als Stufe 3,
Basic Auth als Blocker) für den weiteren Verlauf abgelöst; Historie bleibt.
Aktuelle Phase: **1** (Transfermechanismus). Freigegebener nächster Schritt:
**EPIC-03-F Slice 6b Apply** (ohne CRM-/Scope-Erweiterung). Kein Merge, kein
Staging-Apply, kein Deploy, keine Datenlöschung in diesem Docs-Schritt.

Stand davor: 15. November 2026 – **PO-V1-CLOSURE-1.**

V1-Backlogstatus gegen released Capabilities konsolidiert (Docs-only).
Historische Status-Schulden bereinigt; keine neue Fachscope-Entscheidung außer
bereits bestehenden PO-Entscheidungen.

**Kernkorrekturen:** BL-P6-01 = V1 abgeschlossen (Future/V2 separat);
BL-P7-01 = teilweise (COM-001–009 da; Rest COM-010/011); BL-P5-01 Stufe-1-Kern
umgesetzt; BL-P4-02 Spot-Kern erledigt / Rest klassifiziert; AT-13-Rest =
PO-Klärung; Notifications-Rest = Stufe 4; Social/Events = Stufe 3; Reports =
Stufe 4; BL-P11-01 = echter Betriebsblocker.

**Nach Closure Priorisierung:** P1 Betriebs-Readiness → P2 Katalog-/Preisdaten-
Abnahme → P3 COM-010/011 Readiness + AT-13-PO-Klärung → P4 Stufe-3-Entscheidungen.
Keine Runtime-Änderung, keine Migration, kein DB-Write, kein Deploy.
Dok: `docs/entscheidungen/PO-V1-CLOSURE-1-backlog-status.md`,
`docs/backlog-v1.md`, `docs/blocker-und-entscheidungslog.md`,
`docs/test-und-abnahmekatalog.md`.

Stand davor: 15. November 2026 – **PO-OA-BUDGET-V2.**

Online-Audio-Budgetplanung vollständig auf V2 verschoben.
V1-Budget bleibt Spot-only.

Bestehende OA-/Free-Position-Budget-Guards bleiben unverändert fail-closed.
Keine Runtime-Änderung, keine Migration, kein DB-Write.
Kein Deploy. `dispo_mat_core` unberührt.

V1-Vertrag: Spot-Budgetplanung = IN; OA-TKP Budget, Free Position / Native-Ad
Budget, Mixed Spot+OA Budget = V2. `BUD-001`–`BUD-009` beziehen sich in V1 auf
den Spot-Budgetpfad. Kein V1-Blocker mehr für OA-Budget.
Dok: `docs/entscheidungen/PO-OA-BUDGET-V2.md`, `docs/anforderungskatalog.md`
(§3, §8.4, §11), `docs/backlog-v1.md`, `docs/blocker-und-entscheidungslog.md`.

Stand davor: 15. November 2026 – **PO-OA-NATIVE-1 / NATIVE-5 operativ abgeschlossen
(Merge #245 `b972cf1`, Post-Merge-CI `43651608337` success, kontrollierte
Datenmigration auf `dispo_mat_core`).** Registry
`free_position×free_position` = **released/v1**. Native-Ad Override
`free_position`, Assignment Profil `free_position`; Podcast-Rule
`inv_more_kombi_podcast×native_ad` (active/`redaktion`,
`default_length_seconds=NULL`; Position `length_seconds=0`); fünf aktive
Native-Ad-Rules; MORE-Kombi Online Audio × Native-Ad OUT; OA-Preislisten
2026.1/2027.1 weiterhin 41/41. Backup
`local-backups/po-oa-native-5-20261115-011335/` (nicht in Git). **Kein Deploy**,
kein Budget, keine Standardangebote. Zuvor: **PO-OA-NATIVE-1 / NATIVE-4 Dispo/Freeze
implementiert (Free Position weiter planned/unreleased, Podcast OUT).**
`DispoPositionMethodClassifier` kennt `KIND_FREE_POSITION` (AND-only:
`engine_profile_key=free_position` ∧ `calculation_method_key=free_position` ∧
Registry-Paar; Halb-/Fremdpaare wie free×average, spot×free, free×tkp, oa×free
sind inkonsistent), `assertAdoptable` akzeptiert Free, neutrale
Inkonsistenz-Meldung. `DispoOrderSnapshotMapper` mappt explizit
OA/Free/Spot (kein Default, der Free verschluckt):
`freePositionFromCalculationPosition()` friert Freeze, Geldwerte, Flags und
Rabatte ein (`length_seconds=0`, `total_spot_count=0`, keine Spot-/OA-/TKP-
Felder, Settlement `normal`, leere Kind-Snapshots), `productionFromLine` lehnt
Free ab. Frontend: `Freie Preisposition` (optional · Brutto) in Dispo-Create-
Dialog und Dispo-Show statt „0 Spots · 0s“. Adoption-Service liefert zusätzlich
`media_gross`. Das Pair bleibt im Registry-CATALOG **planned**; kein Release,
keine Migration, keine Podcast-Rule, kein Deploy, kein `dispo_mat_core`-Write,
kein Medium-Code-Branching. Tests:
`tests/Feature/Calculation/FreePosition/FreePositionDispoIntegrationTest.php`,
Classifier-Unit, Vitest, Browser-Smoke
`playwright.po-free-position-native-4.config.ts` (Port 8080, CI-Step).
Offen: NATIVE-5 (Podcast-Rule/Release; Spot-Export/Kampagnenzeitraum-
Ableitung für Free nicht gesondert geprüft). Zuvor: **PO-OA-NATIVE-1 /
NATIVE-3 Wizard-UI implementiert (Pair weiter planned/unreleased).** Freie Preisposition im
Kalkulationswizard: `free-position-wizard.ts` (Detection nur über
`calculation_method_key === 'free_position'`, Draft-Hygiene, `free_price`-
Payload ohne `media_gross`/Spot-/OA-Felder, Hydration aus `free_price`/
`media_gross`), `FreePositionEditor` (Feld „Preis“, Platzhalter `0,00 €`,
Server-Fehler `positions.{i}.free_price`, read-only Vorschau-Brutto), Wizard-
Wiring (Länge/Preisjahr/Planer/Settlement/OA-Editor für Free ausgeblendet,
Rabatte nur wenn Medium ∧ Regel discountable, AE über Header-Toggle, Preview-
Sperre bei ungültigem Preis), Edit-Props liefern `free_price`. Frontend rechnet
keine Kommerzformel. Isolierter Browser-Smoke
`playwright.po-free-position-native-3.config.ts` (Port 8079, SQLite, Registry-
Test-Fake nur im E2E-Server) mit CI-Step. **Kein Pair-Release, keine
Podcast-Rule, kein Deploy, kein `dispo_mat_core`-Write, kein StandardOffer/
Budget.** Offen: NATIVE-4 (Dispo-Classifier/Snapshot), NATIVE-5 (Podcast-Rule/
Release). Zuvor: **PO-OA-NATIVE-1 / NATIVE-2 Writer/HTTP/Persistenz
(Backend, Pair weiter planned).** `free_position` ist im `CalculationWriter`
verdrahtet: `FreePositionWriterPositionResolver` (Dispatch nach OA, vor Spot;
Zuordnung `free_position×free_position` + `kind=free_position`; Flags
Medium ∧ Regel; `free_price` aus Payload oder gespeichertem `media_gross`),
`FreePositionEngine` mit denselben Auftragsrabatten, gemischte Totals
(Spot/OA/Free in Payload-Reihenfolge), Persistenz `media_gross = free_price`
(keine neue Spalte), Reload `free_price = media_gross`, Header-only-Vergleich,
Methodenwechsel von/zu Free gesperrt, bestehende Rate-Approval-Gründe.
`FreePositionHttpReleaseGuard` sperrt Preview/Create/Update und Budget; Request
validiert `free_price` methodensensitiv. **Registry-CATALOG bleibt `planned`**
(kein produktives Release); Tests simulieren Release nur über
`fakeFreePositionPairReleasedForTests()` (nur `runningUnitTests()`). Budget und
Standardangebote bleiben fail-closed. Keine Migration, keine UI, keine
Podcast-Rule, kein `dispo_mat_core`-Write, kein Deploy. Tests:
`tests/Feature/Calculation/FreePosition/*`,
`tests/Unit/Calculation/FreePosition/FreePositionWriterPositionResolverTest.php`.
Dok: `docs/readiness/PO-OA-NATIVE-1-readiness-2026-11-12.md`.

Stand davor: 12. November 2026 – **PO-OA-NATIVE-1 / NATIVE-1 Foundation.** Generisches
`free_position`-Fundament implementiert: `CalculationKind::FreePosition`, Registry
`free_position×free_position` = **planned** (`versions.v1=implemented`,
`current_released_version=null`), `FreePositionEngine` (`free_price` →
`media_gross` → Commercial), gemeinsame Pipeline `CommercialPricingCalculator`
(OA-Normal refaktoriert). Unit-/Foundation-/OA-/Spot-Regression grün. **Native-Ad
weiterhin nicht operativ buchbar**; Pair nicht released; kein Wizard/HTTP/Writer;
keine Podcast-Rule; keine Migration; kein `dispo_mat_core`-Write; kein Deploy.
Dok: `docs/readiness/PO-OA-NATIVE-1-readiness-2026-11-12.md`.

Stand davor: 12. November 2026 – **PO-STD-V2.** Standardangebote sind global für alle
Medienarten (**Spot, SWF, Online Audio, Social, Events, weitere**) vollständig
nach **V2** verschoben. Kein verpflichtender V1-Produktumfang; keine weitere
fachliche Fertigstellung / Produktisierung in V1. Bereits vorhandenes technisches
Fundament (Modelle, Tabellen, Services, Guards, Tests, historische
Implementierung) bleibt im Repository erhalten; keine Löschung, keine
Rückmigration, keine Datenlöschung. Bestehende fail-closed-Grenzen bleiben
(u. a. Online Audio / OA-TKP in Standardangeboten = OUT). Standardangebote sind
kein V1-Blocker mehr und erscheinen nicht mehr in V1-Priorisierungen.
**OA-V1-Rest danach (historisch vor NATIVE-5 / PO-OA-BUDGET-V2):** Native-Ad,
Budgetplanung; Future: interne Kosten/Marge, Plattform OA-005/006; V2:
Standardangebote. Docs-only; keine Runtime-/DB-Mutation. Dok:
`docs/anforderungskatalog.md` (§3, §8.5), `docs/backlog-v1.md`,
`docs/blocker-und-entscheidungslog.md`, `docs/test-und-abnahmekatalog.md`,
`docs/ux-ui-gate.md`. **Nachzug 15.11.2026:** Native-Ad operativ (NATIVE-5);
OA-Budget = **V2** (PO-OA-BUDGET-V2); V1-Budget = Spot-only.

Stand davor: 12. November 2026 – **PO-CALC-TKP-OA003 ABGESCHLOSSEN.** OA-003
Festpreis ist im bestehenden OA-TKP-v1-Vertrag **released**. Kette gemergt:
OA003-PO #229 → OA003-1 #230 (Settlement+Approval) → OA003-2 #231 (Backend) →
OA003-3 #232 (UI) → OA003-4 #233 (E2E; Feature-HEAD `9600cef`, Merge-Commit
`573c1c330abc0ebeba4a38747cc6d90ee67d685f`). Post-Merge-CI `43220059401`
success: ci / mysql / e2e-spt008; D4d-Browser-Step success; OA003-4-Browser-Step
success. Registry (Code auf `main`): `oa_tkp×tkp` = released, `v1` = released;
**kein** `oa_tkp×fixed_price`, **kein** v2; Spot-Methode `fixed_price` bleibt
planned; `supportsFixedPriceSettlement(oa_tkp)` bleibt false (OA-eigener
Resolver). Vertrag: Settlement `pricing_settlement_mode=fixed_price`,
`fixed_price_nn` = N/N-Endbetrag; `effective_tkp = fixed_price_nn / impressions
× 1000`; `basis_tkp = final_tkp = effective_tkp`; Freeze `oa_tkp/tkp/v1`;
Mindest-TKP gegen effective minimum (Preislisten-Min + Σ Targeting-Mindest-
aufschläge); Targetings nicht N/N-additiv (`targeting_surcharge_total=0`,
Listenaufschläge → Referenz-`media_gross`; Midroll+DMP: ref 105 / media_gross
10.500 / Festpreis 5.000 → final 50 / N/N 5.000); kein +15; keine
Forward-Rabatte, AE rückwärts, `nn_invest = fixed_price_nn`; Sonderfreigabe
immer `oa_tkp_fixed_price`, bei Under-Min zusätzlich
`oa_tkp_basis_below_minimum`; fünf Core-Medien. **Keine Migration, kein
Deploy.** E2E-Isolation: `APP_ENV=testing`, SQLite, `DB_URL=''`,
`database/e2e-po-calc-tkp-oa003-release-smoke.sqlite`, Port 8078, Guard;
`dispo_mat_core` unberührt. Dev-DB read-only Sanity: `2026.1` active 41 Items
(genau 1 active 2026), `2027.1` active 41 Items (genau 1 active 2027), Midroll
80/20, keine unerwartete OA-Preismutation.
**Weiter (nach PO-STD-V2 / PO-OA-BUDGET-V2 korrigiert):** V1 Spot-Budget bleibt
IN; OA-/Free-/Mixed-Budget = **V2** (kein V1-Blocker). Native-Ad operativ
(NATIVE-5). Future: Plattform-UI/-wahl, OA-005/006 Allocation, interne
15-EUR-Kosten-/Margenabbildung. **V2:** Standardangebote; OA-Budget.
Dok: `docs/entscheidungen/PO-CALC-TKP-OA003-fixed-price.md`,
`docs/entscheidungen/PO-OA-BUDGET-V2.md`,
`docs/readiness/PO-CALC-TKP-OA003-CLOSE-2026-11-12.md`,
`docs/readiness/PO-CALC-TKP-OA003-4-E2E-2026-11-12.md`.

Stand davor: 12. November 2026 – **PO-CALC-TKP-OA003-4** Fixed-Price-Release-Browser-Smoke.
Isoliertes Playwright-Setup (`playwright.po-calc-tkp-oa003-4-e2e.config.ts`,
Port **8078**, SQLite `database/e2e-po-calc-tkp-oa003-release-smoke.sqlite`,
`OA_TKP_WIZARD_CAPABILITY=false`, Guard gegen `dispo_mat_core`), 6 Tests:
Release-Signale, Midroll Fixed→DMP→Save→Reload, Under-Min, Fixed→Normal,
5-Core-Medien-Toggle, Negativfälle. CI-Step nach D4d. *(Historischer
Zwischenstand, überholt durch Abschluss oben:)* **OA003-1..3 gemergt;
OA003-4 E2E implementiert; OA-003 erst nach Merge des OA003-4-PR und grüner
Post-Merge-CI final geschlossen.** Registry/v1 unverändert; keine Migration;
kein +15; keine Plattformwahl. Dok:
`docs/readiness/PO-CALC-TKP-OA003-4-E2E-2026-11-12.md`.

Stand davor: 11. November 2026 – **PO-CALC-TKP-OA003-3** Wizard-UI.
`OaTkpPositionEditor`: Preisabschluss Normal/Festpreis, Festpreis-N/N-Eingabe,
permanenter Sonderfreigabe-Hinweis, Server-Metriken (kein Client-Recompute),
Targeting-Referenzhinweis; Helper/Payload/Hydrate in `oa-tkp-wizard.ts`.
Vitest grün. **OA003-4 Browser-E2E / Release-Closure offen**; OA-003 nicht
vollständig freigegeben. Registry unverändert; kein +15.

Stand davor: 11. November 2026 – **PO-CALC-TKP-OA003-2** Backend-Wiring.
Resolver/Preview/Writer/Persistenz/Reload/Dispo-Snapshot für OA-Festpreis
verdrahtet (`OaTkpFixedPriceSettlement`, Mode `fixed_price` auf
`oa_tkp×tkp`/`v1`). Special Approval Preview + Stored. **UI / Browser-E2E /
Release-Closure weiter OUT** (OA003-3/4). Registry unverändert; kein v2;
`supportsFixedPriceSettlement(oa_tkp)` weiter false. Kein +15.
Dok: `docs/entscheidungen/PO-CALC-TKP-OA003-fixed-price.md`.

Stand davor: 11. November 2026 – **PO-CALC-TKP-OA003-1** Settlement + Approval
(isoliert, PR #230). Rechenkern `OaTkpFixedPriceSettlement`, Reason
`oa_tkp_fixed_price`, Assessor für gespeicherte Festpreispositionen.
Danach Backend-Wiring in OA003-2.

Stand davor: 11. November 2026 – **PO-CALC-TKP-OA003-PO** Festpreis-Vertrag
**verbindlich** (Docs-only, PR #229). Settlement auf `oa_tkp×tkp`/`v1`; kein
neues Pair/v2. Dok:
`docs/entscheidungen/PO-CALC-TKP-OA003-fixed-price.md`,
`docs/readiness/PO-CALC-TKP-OA003-fixed-price-readiness-2026-11-11.md`.

Stand davor: 10. November 2026 – **PO-CALC-TKP-1D4d ABGESCHLOSSEN.**
Normal-TKP V1 für Online Audio auf `main` freigegeben. Registry
`oa_tkp×tkp` = **released / v1 / Released**. Fünf Core-Medien
(`pre_stream`, `in_stream`, `pre_stream_influencer`,
`in_stream_influencer`, `midroll_music_environment`) bookable; Midroll
als Spotify/YouTube/Deezer-Bundle ohne Einzelplattformwahl. Listen
`2026.1`/`2027.1` active (je 41 Items, 1 Active/Jahr); Midroll **80/20**;
DMP +25 → Final 105; **kein +15**-Verkaufsaufschlag (15 EUR = interne
Einkaufskosten, OA004-DEC). Signale: Capability=false, Preview-Surface=true,
HTTP Mutation=true. Browser-Smoke #226 (Merge `c6578b0…`, Post-Merge-CI
`42895484827` success inkl. isoliertem D4d-E2E-Step). Kein Deploy.
**Weiter OUT / offen (Stand 10.11.2026, historisch):** OA-003 Festpreis-**Runtime**
(PO-Vertrag 11.11.2026) – *seit 12.11.2026 erledigt: OA-003 ABGESCHLOSSEN, siehe
oben*; weiter OUT: Native-Ad, Budget, Standardangebote, OA-005/006 Allocation,
interne Kosten-/Margenabbildung der 15 EUR (optional Future). Dok:
`docs/readiness/PO-CALC-TKP-1D4d-E2E-readiness-2026-11-10.md`,
`docs/readiness/PO-CALC-TKP-1D4d-REL-readiness-2026-11-09.md`.

Stand davor: 10. November 2026 – **PO-CALC-TKP-1D4d-REL** Feature-Branch:
Registry-CATALOG `oa_tkp×tkp` = **released/v1** nur im Branch
`feat/po-calc-tkp-1d4d-rel-release-v1`. **`main` bleibt planned** bis REL
gemergt ist. Voraussetzungen auf `main`: #221 WIRE + #223 PRE-3-Doku.
Lokal `dispo_mat_core`: `2026.1`/`2027.1` active (PRE-3). Fünf Core-Medien
Normal-TKP ohne Soft-Open; Fake bleibt. OUT: OA-003, Native-Ad,
Standardangebote, Budget, Plattformauswahl. Keine DB-Mutation im REL-Slice.
Verbleibend: REL Draft-PR + volle CI; D4d-E2E erst nach REL-Merge. Dok:
`docs/readiness/PO-CALC-TKP-1D4d-REL-readiness-2026-11-09.md`.

Stand davor: 9. November 2026 – **PO-CALC-TKP-1D4d-PRE-3** Aktivierung.
Lokal `dispo_mat_core`: **`2026.1`** und **`2027.1`** jeweils **active**,
41 Items, genau 1 Active/Jahr; Parität 41/41; Midroll 80/20; Targetings
unverändert; Adserver 0. Backup
`local-backups/po-calc-tkp-1d4d-pre3-20261109-214406/`. Resolver
2026→`2026.1`, 2027→`2027.1`. Registry weiterhin **planned**. D4d bleibt
**NO-GO** (WIRE/REL/E2E). OA-003 OUT. Gate: Post-Merge-CI #220
`42695376594` success. Dok:
`docs/readiness/PO-CALC-TKP-1D4d-PRE-3-execution-2026-11-09.md`.

Stand davor: 9. November 2026 – **PO-CALC-TKP-1D4d-OA004-DEC** Adserver-TKP
als interne Kosten. 15 EUR = Einkaufskosten / harte Kosten, **kein**
Verkaufsaufschlag; Midroll bleibt **80.0000 / 20.0000** (kein `80 + 15`).
OA-004 fachlich geklärt, **kein Release-Blocker** für Normal-TKP-V1;
kein Runtime-Slice vor D4d-REL. `oa_adserver_surcharges` nicht als
Verkaufsaufschlag befüllen. D4d bleibt **NO-GO**. Registry `planned`.
PRE-2 erledigt (Draft `2026.1`). Verbleibende Blocker damals: PRE-3,
D4d-WIRE, D4d-REL, D4d-E2E. OA-003 außerhalb des ersten Normal-TKP-Releases.
Docs-only. Dok:
`docs/readiness/PO-CALC-TKP-1D4d-OA004-po-entscheidung-2026-11-09.md`.

Stand davor: 9. November 2026 – **PO-CALC-TKP-1D4d-PRE-2** Datenbereitstellung.
D4d bleibt **NO-GO**. Registry `oa_tkp`/`tkp` bleibt **planned**.
Lokal in `dispo_mat_core`: Draft **`2026.1`** (id=2, 41 Items) aus
fachlich freigegebener Draft-`2027.1` (id=1) angelegt; Parität **41/41**;
Active weiterhin **0** für beide Jahre; Targetings `dmp`/`geo` unverändert;
Midroll 80.0000/20.0000. Aktivierung nur Dry-Run analysiert, nicht geschrieben.
Backup `local-backups/po-calc-tkp-1d4d-pre2-20261109-173428/` (nicht in Git).
Lieferdatei:
`docs/readiness/import-templates/oa-tkp-price-list.2026.1-pre2.import.json`.
Nächster Slice damals: Aktivierung 2026/2027 (separates GO).
Dok: `docs/readiness/PO-CALC-TKP-1D4d-PRE-2-auftrag-2026-11-09.md`.

Stand davor: 9. November 2026 – **PO-CALC-TKP-1D4d-PRE-1** PO-Fachentscheidung.
D4d bleibt **NO-GO**. Registry `oa_tkp`/`tkp` bleibt **planned**.
Freigegeben: eigene Preisliste **2026** mit denselben Werten wie 2027;
Draft **`2027.1`** (41 Items) ist die fachliche Preisbasis, weiter Draft;
V1-Targeting nur `dmp` (25.0000/5.0000) und `geo` (15.0000/3.0000).
OA-004 war damals **offen / fachlich zu klären**; Midroll-Listen-TKP bleibt
**80.0000**, keine Annahme 80+15. Fachdatenblocker damals: Aufbau
der 2026-Liste, Aktivierung beider Jahre, OA-004, D4d-WIRE, Registry-Release,
Release-E2E. OA-003 bleibt außerhalb des ersten Normal-TKP-Releases.
Nächster Slice war damals **D4d-PRE-2**.
Dok: `docs/readiness/PO-CALC-TKP-1D4d-PRE-1-po-entscheidung-2026-11-09.md`.

Stand davor: 9. November 2026 – **PO-CALC-TKP-1D4d** Go/No-Go: **NO-GO**.
KORR-1…4 sind abgeschlossen (KORR-1 PR **#212** `b4c8231`; KORR-2 ohne
eigenen Merge, Folge in KORR-3; KORR-3 PR **#216** `b87213f`; KORR-4 PR
**#217** `8366b82`, Post-Merge-CI `42394888095` success). V1-Vertrag bleibt:
fünf OA-Werbemittel, keine Endnutzer-Plattformauswahl, Midroll =
Spotify/YouTube/Deezer-Bundle, OA-005/006 Future, Platform×Medium-Rules
nicht buchungsrelevant, 4j-5 verworfen. Registry `oa_tkp`/`tkp` bleibt
**planned**. Nicht produktiv freigegeben. Blocker vor jedem Flip: keine
active OA-Preisliste (nur Draft `2027.1`, Jahr 2026 ohne Liste), OA-004
nicht belegt, Targeting nur `dmp`/`geo` ohne Freigabebeleg, Registry-Flip
würde die Wizard-Methodenoption schließen. OA-003 bleibt späterer Slice
(empfohlene spätere Teilfreigabe nur Normal-TKP). Nächster Slice:
**D4d-PRE-1** (PO-Fachentscheidung, keine Aktivierung).
Dok: `docs/readiness/PO-CALC-TKP-1D4d-go-no-go-2026-11-09.md`.

Stand davor: 5. November 2026 – **PO-CALC-TKP-1D4c-4j-KORR** PO-Vertrag Plattformmodell V1
korrigiert (Docs-only): fünf Werbemittel ohne Endnutzer-Plattformauswahl; Midroll
= Spotify/YouTube/Deezer-**Bundle**; OA-005/006 = Future; **4j-5** alter Zuschnitt
**verworfen**; 4j-6 neu zu schneiden; bestehende drei Plattformen + Midroll-Rules
technisch belassen, aber **nicht** V1-buchungsrelevant. Registry `planned`.
Pfad: **KORR-1** (dieser Docs-Slice) → **KORR-2** Wizard/Resolver-Readiness.
Dok: `docs/readiness/PO-CALC-TKP-1D4c4j-korr-po-vertrag-plattformmodell-v1-2026-11-05.md`.

Stand davor: 4. November 2026 – **PO-CALC-TKP-1D4c-4j-4c** fachlich freigegeben
(Struktur Stream-/Influencer; später durch 4j-KORR für V1 überholt): Pre = In;
Influencer = Modell A; Stream-Namen damals offen; 4j-5 gesperrt. Docs auf `main`
PR **#211**, Merge `fc6bcda…`.
Dok: `docs/readiness/PO-CALC-TKP-1D4c4j4c-po-entscheidung-2026-11-04.md`.

Stand davor: 4. November 2026 – **PO-CALC-TKP-1D4c-4j-4b** lokal auf `dispo_mat_core`
(nach PR **#209**, Merge `5dfa646…`; Post-Merge-CI
[`41831598822`](https://github.com/MORE-m/dispo/actions/runs/41831598822) success;
Docs auf `main` PR **#210**, Merge `f58127b…`; Post-Merge-CI
[`41851776148`](https://github.com/MORE-m/dispo/actions/runs/41851776148) success):
drei Midroll-Rules aktiv (Spotify/YouTube/Deezer × `midroll_music_environment`);
drei Plattformen aktiv (`is_adserver_relevant=false`); Audit vorhanden;
Admin-Matrix bestätigt. Backup
`local-backups/po-calc-tkp-1d4c4j4b-20261104-144510/` (nicht in Git).
**Kein** Deploy, **kein** 4j-5, Registry `planned`.
Dok: `docs/readiness/PO-CALC-TKP-1D4c4j4b-auftrag-2026-11-04.md`.

Stand davor: 4. November 2026 – **PO-CALC-TKP-1D4c-4j-4a** lokal auf `dispo_mat_core`
eingerichtet (nach PR **#208**, Merge `6e0688d…`; Post-Merge-CI
[`41815398103`](https://github.com/MORE-m/dispo/actions/runs/41815398103) success):
4j-1-Schema `oa_platform_medium_rules` migriert; drei inaktive Plattformen
`spotify` / `youtube` / `deezer` importiert (`is_adserver_relevant=false`);
Rules = 0; Admin-Matrix zeigt drei Inaktiv-Zeilen ohne Cells. Backup
`local-backups/po-calc-tkp-1d4c4j4a-20261104-124313/` (nicht in Git).
**Kein** Deploy, **keine** Midroll-Rules, **keine** Aktivierung, **kein** 4j-5,
Registry `planned`. Nächster Slice war damals **4j-4b**.
Dok: `docs/readiness/PO-CALC-TKP-1D4c4j4a-auftrag-2026-11-04.md`.

Stand davor: 4. November 2026 – **PO-CALC-TKP-1D4c-4j-4a** Repo-Vertrag auf `main`
(PR **#208**, Merge `6e0688dbba14b761260758ac852da12b3db7b05d`; Feature-HEAD
`9c8b225256608ab6f0b53ff6e029f109d6fabea5`): Lieferdatei Spotify/YouTube/Deezer
inaktiv. Damals noch keine lokale Datenmutation.
Dok: `docs/readiness/PO-CALC-TKP-1D4c4j4a-auftrag-2026-11-04.md`,
`docs/readiness/import-templates/oa-platforms.4j4a-midroll-grundbestand.import.json`.

Stand davor: 3. November 2026 – **PO-CALC-TKP-1D4c-4j-4** fachlich freigegeben
(Midroll-Plattformen Spotify/YouTube/Deezer; Codes `spotify`/`youtube`/`deezer`;
4j-4a inaktiv importieren; 4j-4b nur Midroll-Rules, danach aktivieren).
PO-Entscheidung auf `main` (PR **#207**, Merge `3ab7b41…`). Post-Merge-CI #206
[`41666294818`](https://github.com/MORE-m/dispo/actions/runs/41666294818) success.
**Kein** Enforcement (4j-5), kein Wizard, Registry `planned`.
Dok: `docs/readiness/PO-CALC-TKP-1D4c4j4-po-entscheidungsvorlage-2026-11-03.md`.

Stand davor: 3. November 2026 – **PO-CALC-TKP-1D4c-4j-2/3** auf `main`
(PR **#206**, Merge-Commit `ad5161c0d6ff0958c6833aebbcc038d5557e2ca9`;
Feature-HEAD `b79601f83cba3210878210212cd0beb6a4a2f4ec`):
Admin-only Matrix Plattform × fünf OA-Kernmedien (GET/PUT, `revision_token`,
409 bei Drift, Soft-Deactivate, Audit, Historie, DELETE 405, Inertia + Hub-Karte).
**Kein** Resolver-Enforcement, **keine** Fachdaten (bis 4j-4), **kein** Wizard-Filter,
Registry `oa_tkp`/`tkp` bleibt `planned`, `dispo_mat_core` nicht migriert.
Dok: `docs/readiness/PO-CALC-TKP-1D4c4j23-auftrag-2026-11-03.md`.

Stand davor: 3. November 2026 – **PO-CALC-TKP-1D4c-4j-1** auf `main` (PR **#204**,
Merge-Commit `495499a7a409ddc3bfd8ea7f6c31473d402be899`; Feature-HEAD
`2e6db748a3a57f801d189514aa13e919c7420760`; Post-Merge-CI
[`41199774870`](https://github.com/MORE-m/dispo/actions/runs/41199774870) success):
Tabelle `oa_platform_medium_rules` (Platform × OA-Kernmedium, Soft-Deactivate),
Model/Beziehungen, Helper `OaPlatformMediumRules`. **Kein** Writer-/Wizard-Enforce,
**keine** Plattform-/Rule-Fachdaten, **keine** Platform×Medium-Admin-Matrix.
Registry `oa_tkp`/`tkp` bleibt `planned`. `dispo_mat_core` für 4j-1 nicht migriert.
Kanonische Folgeslices (PO 03.11.2026): **4j-2** Admin-Backend → **4j-3** Admin-UI →
**4j-4** Fachdaten → **4j-5** Enforcement → **4j-6** Wizard/E2E. PR #200 ist der
Merge von **4d**, nicht von 4j-1.
Dok: `docs/readiness/PO-CALC-TKP-1D4c4j1-auftrag-2026-10-31.md`,
`docs/readiness/PO-CALC-TKP-1D4c4j-discovery-2026-10-30.md`.

Stand davor: 29. Oktober 2026 – **PO-CALC-TKP-1D4c-4d** auf `main` (PR #200,
Merge `391eaf4…`):
OA-TKP-Adminoberfläche (Inertia) für Preislisten, Targetings, Plattformen;
Hub-Modul **Online Audio** nur Admin (`manage-oa-tkp-master-data`);
Mutationen über bestehenden 4c-JSON-Vertrag (Validate/Activate/Archive,
Dry-Run-Bestätigung). Keine neue Preislogik, kein Fachimport, Registry planned.
Dok: `docs/readiness/PO-CALC-TKP-1D4c4d-auftrag-2026-10-29.md`.

Stand davor: 29. Oktober 2026 – **PO-CALC-TKP-1D4c-4c** auf `main` (PR #199,
Merge `db470f2…`): Admin-only Gate `manage-oa-tkp-master-data` (auch Lesen;
Management 403); Activate-Vollständigkeit gemeinsam in `ActivationService`
(Admin=CLI); SoT = aktive InventoryMediumRules, kein CSV-Fallback.
Keine Admin-UI (bis 4d), kein Fachimport, Registry planned.
Dok: `docs/readiness/PO-CALC-TKP-1D4c4c-auftrag-2026-10-29.md`.

Stand davor: 29. Oktober 2026 – **SEC-COMPOSER-01** auf `main` (PR #198):
`symfony/mime` v7.4.19 → v7.4.22 (CVE-2026-45070 / PKSA-wtxr-p26d-nn42);
Composer-Audit nach PR #197 wieder grün. Keine OA-TKP-Fachänderung.
Dok: `docs/readiness/SEC-COMPOSER-01-auftrag-2026-10-29.md`.

Stand davor: 28. Oktober 2026 – **PO-CALC-TKP-1D4c-4b** auf `main` (PR #197):
FD-D4c-4b Gesamtpreisprüfung –
`final_tkp = basis + Σ Listenaufschläge`,
`effective_minimum = price_list.minimum + Σ Mindestaufschläge`,
Sonderfreigabe iff `final < effective` (Gleichheit ok). Snapshots:
`price_list_minimum_tkp_snapshot` + `minimum_tkp_surcharge_snapshot`;
`minimum_tkp_snapshot` = effektive Schwelle. Reason-Code unverändert
(`oa_tkp_basis_below_minimum`). Legacy-Zeilen ohne List-Min-Snapshot behalten
1C1-Vergleich. Registry planned; keine Admin-UI, kein Fachimport, kein Deploy.
Dok: `docs/readiness/PO-CALC-TKP-1D4c4b-auftrag-2026-10-28.md`.

Stand davor: 28. Oktober 2026 – **PO-CALC-TKP-1D4c-4a** auf `main` (PR #196):
`oa_targeting_definitions.minimum_tkp_surcharge` (decimal 16,4, Default 0) +
Importvertrag. Engine/Under-Min damals noch unverändert.
Dok: `docs/readiness/PO-CALC-TKP-1D4c4a-auftrag-2026-10-28.md`,
`docs/readiness/PO-CALC-TKP-1D4c4-discovery-2026-10-28.md`.

Stand davor: 28. Oktober 2026 – **PO-CALC-TKP-1D4c-3** auf `main` (PR #195,
Merge `14de0f218a7842b46e658942bd0c384a989eb360`):
fachliche OA-TKP-Datenanalyse + 82-Zeilen-Abnahmematrix; 0 belegte Preise;
Import-Readiness fachlich NOT READY. Kein Import/Registry.
Dok: `docs/readiness/PO-CALC-TKP-1D4c3-auftrag-2026-10-28.md`.

Stand davor: 27. Oktober 2026 – **PO-CALC-TKP-1D4c-2** auf `main` (PR #194):
Sichere OA-TKP-Stammdaten-Import-CLI (`oa:import-platforms|targetings|price-list`,
`oa:activate-price-list`) über bestehende Domain-Importer; Draft-only-Guard;
atomare Activate/Archive mit MySQL-Jahres-`GET_LOCK`.
Dok: `docs/readiness/PO-CALC-TKP-1D4c2-auftrag-2026-10-27.md`.

Stand davor: 27. Oktober 2026 – **PO-CALC-TKP-1D4c-1** auf `main` (PR #193,
Merge `2d5591469994ba8de9a9e148caa9bfd618241611`):
Go-live-Stammdaten-Analyse + leere Importvorlagen (41 Paare × 2026/2027, keine
erfundenen TKPs). Live: Zuordnungen ok, Preislisten/Plattformen/Targetings = 0.
Registry planned; kein Import, kein D4d. Folge-Slice spezifiziert: D4c-2 Import-CLI.
Dok: `docs/readiness/PO-CALC-TKP-1D4c1-auftrag-2026-10-27.md`,
`docs/readiness/import-templates/`.

Stand davor: 27. Oktober 2026 – **PO-CALC-TKP-1D4b-2** auf `main` (PR #192,
Merge `2364085b0b387a7b68199f9a4f6db7fca8e0ad57`):
Positive HTTP-Integrationsabsicherung für OA-TKP Create/Update über die regulären
Controller; Release nur isoliert per D4b-1-Fake. Produktive Registry planned.
Dok: `docs/readiness/PO-CALC-TKP-1D4b2-auftrag-2026-10-27.md`.

Stand davor: 27. Oktober 2026 – **PO-CALC-TKP-1D4b-1** auf `main` (PR #191,
Merge `825542a6f0670894e866740d1e6d1bd9bcbb19fb`):
OA-TKP Save-UI an dasselbe Registry-Release-Signal wie HTTP Mutation gekoppelt
(`oa_tkp_http_mutation_allowed` ← `OaTkpWizardCapability::allowsHttpMutation()`).
**Die UI ist für einen zukünftigen Registry-Release vorbereitet; die produktive
OA-Speicherung bleibt gesperrt.** Registry `oa_tkp`/`tkp` bleibt **planned**,
`current_released_version=null`, `v1=implemented`. Kein Preislistenimport, kein
HTTP-Bypass, kein LiveBookability-Change. Budget/SO-TKP geschlossen.
Dok: `docs/readiness/PO-CALC-TKP-1D4b1-auftrag-2026-10-27.md`.

Stand davor: 27. Oktober 2026 – **PO-CALC-TKP-1D3d-4** auf `main` (PR #190,
Merge `96de1c035301c910bc6b2e37f79a4df4f4f6ce1b`):
dauerhaft eingecheckter OA-TKP Playwright-Smoke (isoliert Port **8073**,
`playwright.po-calc-tkp-d3d4.config.ts`, Seeder `E2EOaTkpDispoSeeder`).
Handoff, Snapshot/Show, Ops-Flight (Adopt ohne Auto-Save), disposed-Gate,
Material-Upload ohne Statuswechsel, Mixed Spot+OA, HTTP-Store-Negativtest,
Rechte/409. Testdaten nur über `CalculationWriter` (kein produktiver HTTP-Bypass,
keine Registry-Manipulation). Registry planned; HTTP Store/Update geschlossen;
D4 offen. Dok: `docs/readiness/PO-CALC-TKP-1D3d4-auftrag-2026-10-27.md`.

Stand davor: 26. Oktober 2026 – **PO-CALC-TKP-1D3d-3a** auf `main` (PR #189,
Merge `23e9f0c775bb52f46e4ded343987b64e9c3b9a07`):
OA-Material-/Completion-Vertrag abgesichert (Tests + Doku). Keine neuen
Materialpflichten, kein Material-Gate, keine Spotproduktion für OA.
Completion-Matrix: sechs Checks; Ops-Flight bleibt hart.
Registry planned; HTTP Store/Update geschlossen.
Dok: `docs/readiness/PO-CALC-TKP-1D3d3a-auftrag-2026-10-26.md`.

Stand davor: 26. Oktober 2026 – **PO-CALC-TKP-1D3d-2b-2** auf `main` (PR #188,
Merge `7b0951fd20a02abd55f80dd468ad6220056f2082`):
React-UI für den verbindlichen operativen OA-Kampagnenzeitraum im Dispo-Show
(`DispoOrderOperationalFlightEditor`). Snapshot unveränderlich; bewusste
Übernahme aus gültigem Handoff-Flight nur in Edit-Felder.
Dok: `docs/readiness/PO-CALC-TKP-1D3d2b2-auftrag-2026-10-26.md`.

Stand davor: 26. Oktober 2026 – **PO-CALC-TKP-1D3d-2b-1** auf `main` (PR #187,
Merge `cb012b11c501445f047d06c3d45a15098f27fd15`):
operativer verbindlicher Kampagnenzeitraum für OA-TKP (Backend/API/Gates).
FD-D3d-2-01: vor `disposed` Pflicht je OA-Position; `completed` hart abgesichert
(nicht per `forceComplete` umgehbar). Calc-/Handoff-/Derived-Snapshots
unverändert; kein Prefill. UI-Edit = D3d-2b-2.
Dok: `docs/readiness/PO-CALC-TKP-1D3d2b1-auftrag-2026-10-24.md`.

Stand davor: 24. Oktober 2026 – **PO-CALC-TKP-1D3d-2a** auf `main` (PR #186,
Merge `5673dd7e89eb413bee70b66c7d6aef7df54dc932`):
bestehenden OA-TKP-Flight-Vertrag (Non-Calendar / `period_open` +
`position_flight_period`) durch Unit-/Feature-Tests und Doku abgesichert.
**Keine** neuen Pflichtfelder, **keine** Status-/Completion-Gates in 2a.
Registry planned; HTTP Store/Update geschlossen.
Dok: `docs/readiness/PO-CALC-TKP-1D3d2a-auftrag-2026-10-24.md`.

Stand davor: 24. Oktober 2026 – **PO-CALC-TKP-1D3d-1** auf `main` (PR #185,
Merge `4d64ac21664055b8a810e1ecedb2222eacfbc448`):
einheitliche Method-/Engine-Klassifikation; Adoption AND statt OR; fail-closed
Handoff/Show bei inkonsistenten Paaren. Material/Completion/Perioden unverändert
(D3d-2/3). Registry planned; HTTP Store/Update geschlossen.
Dok: `docs/readiness/PO-CALC-TKP-1D3d1-auftrag-2026-10-24.md`.

Stand davor: 24. Oktober 2026 – **PO-CALC-TKP-1D3c** auf `main` (PR #176,
Merge `3081741bf70186ca8fa47189e0a0cd9acb0036df`):
OA-Dispo-Show aus eingefrorenem Snapshot (Impressions/TKP/Platforms/Targetings/
Preisidentität). Spot-Anzeige unverändert; Mixed in einem Auftrag. Material/
Completion/Status unverändert (D3d). Registry planned; HTTP Store/Update geschlossen.
Dok: `docs/readiness/PO-CALC-TKP-1D3c-auftrag-2026-10-23.md`.

Stand davor: 23. Oktober 2026 – **PO-CALC-TKP-1D3b** auf `main` (PR #175,
Merge `6e4f9bbfbc0e800429bee6c87a1c876c22d64158`):
Adoption-API + Dispo-Create-Dialog für gespeicherte OA-TKP-Positionen.
Wizard-Guard: Create bei persistierter Kalkulation; Draft-vs-Saved-Hinweis.
Dok: `docs/readiness/PO-CALC-TKP-1D3b-auftrag-2026-10-23.md`.

Stand davor: 23. Oktober 2026 – **PO-CALC-TKP-1D3a** auf `main` (PR #174,
Merge `99eea365f0782522b850fb7f820e710961655edf`):
Serverseitiger OA-Dispo-Snapshot + Mapper-Handoff. D1-Gate ersetzt durch
vollständigen OA-Zweig. Registry planned; HTTP Store/Update geschlossen.
Dok: `docs/readiness/PO-CALC-TKP-1D3a-auftrag-2026-10-23.md`.

Stand davor: 22. Oktober 2026 – **PO-CALC-TKP-1D2b** auf `main` (PR #173):
D2b liefert vollständige TKP Wizard UI + Preview. Persistenz bleibt bewusst geschlossen.
Capability Soft-Open; Registry planned; Store/Update/Budget/SO blocked;
Dispo-UI bis D3 geschützt. Dok: `docs/readiness/PO-CALC-TKP-1D2b-auftrag-2026-10-22.md`.

Stand davor: 22. Oktober 2026 – **PO-CALC-TKP-1D2a** auf `main` (PR #172):
D2a stellt TKP Preview-/Metadata-/Reload-Verträge bereit. Registry bleibt planned;
HTTP Store/Update bleiben geschlossen. Capability `dispo.oa_tkp_wizard_capability`
(Default false). Dok: `docs/readiness/PO-CALC-TKP-1D2a-auftrag-2026-10-22.md`.

Stand davor: 21. Oktober 2026 – **PO-CALC-TKP-1D1** auf `main` (PR #171):
Dispo-Handoff für `oa_tkp`/`tkp` fail-closed bis D3; Expected-Token analog Spot;
Targeting code-only hält historischen Pin; Lock-Jahre inkl. gepinnter Nicht-Current-
Jahre. Writer-Integration; Registry planned; kein Wizard/UI/D3/Release.
Dok: `docs/readiness/PO-CALC-TKP-1D1-auftrag-2026-10-21.md`.

Stand davor: 21. Oktober 2026 – **PO-CALC-TKP-1C1** auf Feature-Branch (Draft-PR):
Under-Min-Sonderfreigabe technisch integriert (`SpecialApprovalReasonCode::OaTkpBasisBelowMinimum`,
Assessor-Decimals `basis_tkp`/`minimum_tkp_snapshot`, Persister setzt
`requires_special_approval`/`special_approval_reasons` via Assessor). TKP weiterhin
**planned** und nicht Nutzer-operational. Kein Wizard/Release/Dispo-Vollsnapshot/
Nutzerbegründung. Dok: `docs/readiness/PO-CALC-TKP-1C1-auftrag-2026-10-21.md`.

Stand davor: 20. Oktober 2026 – **PO-CALC-TKP-1B** auf `main` (PR #169):
Normal-TKP-Engine (`OaTkpNormalEngine` v1) + Price Resolver + interner
Save/Reload/Snapshot-Pfad. Registry `oa_tkp`/`tkp` bleibt **planned**
(v1 = implemented, kein Bookability-Release). Adserver/Festpreis/Wizard OUT.
Dok: `docs/readiness/PO-CALC-TKP-1B-auftrag-2026-10-20.md`.

Stand davor: 20. Oktober 2026 – **PO-CALC-TKP-1A** auf `main` (PR #168):
OA/TKP-Stammdatenfundament. TKP-Kernmedien Medium-Override `tkp`/`oa_tkp`;
Native OUT. Registry planned. Decimal-Import ohne Float.
Dok: `docs/readiness/PO-CALC-TKP-1A-auftrag-2026-10-20.md`.

Stand davor: 20. Oktober 2026 – **PO-SWF-SETTLEMENT-1** auf `main` (PR #167):
Festpreis-Settlement (`pricing_settlement_mode=fixed_price` / `fixed_price_nn`)
für die vier operativen SWF-Profile × Average + Calendar. Spot-Settlement-Kern
wiederverwendet; Method-Key `fixed_price` / TKP / Free Position / Produktion /
Komponenten weiterhin OUT. Familien-E2E Promo Calendar + Fixed. Kein Deploy.
Dok: `docs/readiness/PO-SWF-SETTLEMENT-1-auftrag-2026-10-19.md`.

Stand davor: 19. Oktober 2026 – **PO-SWF-CALENDAR-1** auf `main` (PR #166):
Calendar freigeschaltet für die vier operativen SWF-Profile ohne Spotlängenindex.
Settlement damals OUT (jetzt über PO-SWF-SETTLEMENT-1). Kein Deploy.
Dok: `docs/readiness/PO-SWF-CALENDAR-1-auftrag-2026-10-19.md`.

Stand davor: 19. Oktober 2026 – **PO-SWF-CONTEST-1** auf `main` (PR #165):
`contest_payoff` (Gewinnspiel/Pay-Off = Gewinnspieldurchgang) mit eigenem Profil
`swf_contest`, nur Average, Initial **25 s / +50 %**, vier Matrix-Inventare,
fail-closed, Calc-/Dispo-Snapshot; Calendar/Settlement damals OUT (jetzt
Calendar + Settlement freigeschaltet). Kein Deploy.
Dok: `docs/readiness/PO-SWF-CONTEST-1-auftrag-2026-10-19.md`.

Stand davor: 19. Oktober 2026 – **PO-USER-ADMIN-1** auf `main` (PR #164):
minimale Admin-Benutzerverwaltung (Liste/Anlegen/Bearbeiten: Rolle, Rabattgrenze,
Sonderfreigabe über bestehenden Writer, `is_active` + Login-/Session-Sperre).
Kein Delete/IAM/Deploy.

Stand davor: 19. Oktober 2026 – **PO-SWF-PROMO-1** auf `main` (PR #163):
`promo_moderation` mit eigenem Profil `swf_promo`, nur Average, Initial **20 s / +50 %**,
vier Matrix-Inventare, fail-closed, Calc-/Dispo-Snapshot; Calendar/Settlement/Produktion/
Komponenten OUT; kein Confirm-Feld. Kein Deploy.
Dok: `docs/readiness/PO-SWF-PROMO-1-auftrag-2026-10-19.md`.

Stand davor: 18. Oktober 2026 – **PO-SPOT-SINGLE-1** auf `main` (PR #161):
`spot_single` mit `kind=spot_classic`, Fachaufschlag **+50 %**, Average + Calendar,
MAT-003, fail-closed, Calc-/Dispo-Snapshot, Produktion OUT. Kein Deploy.
Dok: `docs/readiness/PO-SPOT-SINGLE-1-auftrag-2026-10-18.md`.

Stand davor: 18. Oktober 2026 – **PO-SPOT-SURCHARGE-1** auf `main` (PR #160):
`spot_first` / `spot_last` mit `kind=spot_classic`, Fachaufschlag **+30 %**, Average + Calendar,
fail-closed bei `NULL`/`≤0`, Calc-/Dispo-Snapshot. Kein Deploy.
Dok: `docs/readiness/PO-SPOT-SURCHARGE-1-auftrag-2026-10-18.md`.

Stand davor: 18. Oktober 2026 – **PO-GOLIVE-CUT-1-DEC** dokumentiert und gemergt (PR #159, Docs-only).
Operative V1 in vier Stufen priorisiert.

Stand davor: 15. Oktober 2026 – lokale Einrichtung von SWF-Allonge × Durchschnitt auf der bestehenden XAMPP-MariaDB `dispo_mat_core`.
Code ist der Merge von PR #142, `092ac36a3a6e1f6f10c20b866cbcea90a3bcc647`. Das ist keine Fachfreigabe über die frühere Slice-Abnahme hinaus und kein Deploy.
Migration `2026_10_14_140000_po_allonge_1_swf_allonge_confirmation` einmal angewendet. Die vier Allonge-Kombinationen sind über die Detailseite auf 10 s / 30 % bestätigt. Trailer bleibt 20 s / 30 %.
Lokale Browser-Abnahme auf Port 8090: Vorschau, Speichern, Reload und Dispo `DA-2026-00007-01` zu `K-2026-00007`. Soll = Ist auf der Stundenbasis 08:00–08:59, Mo–Fr, 10 Spots: 7.280 + 2.210 + 1.040 + 130 = 10.660,00 €. Die Positionslänge bleibt für den Nutzer änderbar, der Aufschlag serverseitig. Nach den Änderungen steht die Kalkulation bei 17.485,00 €, der Dispo unverändert bei 10.660,00 €. Der Separatserver ist beendet; MariaDB und Port 8000 laufen weiter.
Sicherung nur als Verweis: `local-backups/po-allonge-1-20261015-181638/`. Lokale technische Abnahme, kein Deploy und keine darüber hinausgehende Fachabnahme. `BL-P5-01` bleibt teilweise.
Bericht: `docs/readiness/PO-ALLONGE-1-lokale-einrichtung-2026-10-15.md` und `docs/reviews/po-allonge-1-lokale-einrichtung/`.

Stand davor: 14. Oktober 2026 – Branch `feat/swf-allonge-average`. SWF-Medium Allonge × Durchschnitt
gemäß PO-ALLONGE-1 ist auf diesem Branch umgesetzt, nicht gemergt und nicht deployed.
Review-Nachzug: Standardangebote lehnen Allonge serverseitig ab; der Wizard-Hinweis
unterscheidet Live-Pfad und gespeicherten Snapshot. Die Vergleichsbasis wird nach
erfolgreichem Save aus der Serverantwort übernommen und bleibt vom Preislisten-Pin
getrennt. Operative Startwerte und die
Buchbarkeit der vier Sender sind nicht hergestellt. `BL-P5-01` bleibt teilweise.

Stand davor: 14. Oktober 2026 – zwei getrennte Nachzüge auf Basis `origin/main` @ `a1bfadac0243ab487f27ac824c70efc193174f28` (PR #140, Post-Merge-CI `38469887057` SUCCESS).
Lokaler Betrieb, nicht im Git: `max_allowed_packet` der XAMPP-MariaDB dauerhaft 16 MiB, nach Neustart und neuer Verbindung geprüft. Sicherung nur als Verweis `local-backups/mysql-max-allowed-packet-20261014/`.
Produkt, dieser Branch `fix/crm-import-record-type-help`, vor Merge Draft-PR: der CRM-Seitenhinweis nennt Account KUNDE, Account GESELLSCHAFTER, Account SONSTIGE und Account AGENTUR. Parser, Mapping und Importverhalten unverändert.
Die Ursache des früheren Leerstands bleibt unbekannt. Fachabnahme und Deploy bleiben offen. `BL-P2-03`, `BL-P5-01` und `BL-P5-02` bleiben teilweise. `CRM-004` bleibt offen.
Port 8000 und `.env` von `dispo-main` unberührt.

Stand davor: 13. Oktober 2026 – Katalog, Matrix, Spotlisten, Trailer-Regeln, Produktionspreise und Salesforce lokal in `dispo_mat_core` eingerichtet.
Code auf `origin/main` @ `11dcc522…` (PR #139, Post-Merge-CI `38433789254` SUCCESS), kein Code-Diff.
14 Inventare, 42 Werbemittel, 201 Kombinationen, 8 aktive Spotlisten 2026, 8 aktive Produktionspreise 2026.
Vier Trailer 20 s / 30 %. Salesforce-Import **11** applied, idempotenter Re-Import **12**.
Sicherung nur als Verweis: `local-backups/local-admin-setup-20261013-204510/`.
Calc→Dispo-Smoke auf Port 8075 bestanden, Soll = Ist, Smoke-Daten belassen. Technische lokale Prüfung, keine Fachabnahme, kein Deploy.
Frühere Feature-Abnahmen bleiben der damalige Stand. `BL-P2-03`, `BL-P5-01` und `BL-P5-02` bleiben teilweise. `CRM-004` bleibt offen.
Die Browser-Abnahme zu PR #136/#137/#138 auf der Kopie `dispo_accept_crm_calc_20261013` ist keine Bestandsabnahme dieser Einrichtung.
Kein Dump-Restore. Die Ursache des vorherigen Leerstands bleibt unbekannt.
Offen damals: `max_allowed_packet` nur temporär 16 MiB; CRM-Importhinweis ohne alle vier Salesforce-Typen; Fachabnahme und Deploy. Der Paketwert und der Hinweis sind der Nachzug vom 14. Oktober oben; Fachabnahme und Deploy bleiben offen.
Port 8000 und `.env` von `dispo-main` unberührt.
Bericht: `docs/reviews/local-admin-setup-readiness/` und `docs/readiness/local-admin-setup-readiness-2026-10-13.md`.

Stand davor: 12. Oktober 2026 – CRM Stammdaten-Textsuche + Prüflisten-Labels (Audit P3)
inkl. P2-Konfliktzusammenfassung in Review; Basis damals `origin/main` @ `50b9d46…`
(nach PR #137).

## Aktuelle Phase

Phase 2 MAT-CORE (**02a/02b/02c** auf `main`); **BL-P2-03a** + CRM-Wizard-Picker I1
+ Calc-Isolationsbanner auf `main` (PR #136/#137); **Stammdaten-Textsuche** als schmaler
Folgeslice. Phase 4/5 auf `main` (Deploy offen).

## Aktuelle Aufgabe

**PO-USER-ADMIN-1 (19. Oktober 2026):** minimale Benutzer-Admin-UI auf `main` (PR #164). Kein Deploy.
Stufe 2 bleibt darüber hinaus offen (Preis-/Katalogvalidierung, Betrieb/E2E-Vorbereitung).

**PO-SWF-PROMO-1 (19. Oktober 2026):** Promo auf `main` (PR #163). Contest/Event-Tipp/weitere SWF nicht begonnen. `BL-P5-01` bleibt teilweise.

**PO-SPOT-SINGLE-1 (18. Oktober 2026):** Single auf `main` (PR #161).

**PO-SPOT-SURCHARGE-1 (18. Oktober 2026):** Erst-/Letzt auf `main` (PR #160).

**PO-GOLIVE-CUT-1-DEC (18. Oktober 2026):** Projektpriorisierung operative V1 akzeptiert und gemergt (PR #159, Docs-only).

**Stand davor – Lokale Allonge-Einrichtung 15. Oktober 2026:** Startwerte und Browser-Abnahme auf `dispo_mat_core`, kein Deploy. Der Absatz vom 14. Oktober bleibt der damalige Slice-Stand vor dem Merge.

**Nachzug 14. Oktober 2026:** lokales Paketlimit dauerhaft, CRM-Importhinweis. Die Abschnitte darunter bleiben der jeweilige damalige Slice-Stand. Technische lokale Prüfung, keine Fachabnahme, kein Deploy.
Nicht daraus abgeleitet: `BL-P2-03` vollständig, `BL-P5-01` vollständig, `BL-P5-02` vollständig, `CRM-004`, Auto-Matching, Deploy.

Offen / zurückgestellt u. a. (Priorisierung laut PO-GOLIVE-CUT-1-DEC):
Stufe 1 Medienkern: Erst/Letzt (PR #160), Single (PR #161), Promo (PR #163) – Contest/weitere SWF offen;
Stufe 2: Benutzer-Admin (dieser Slice Draft-PR), Preis-/Katalogvalidierung, Betrieb/E2E;
Stufe 3: SWF-Rest, OA/TKP, Social, Events (separate Readiness);
Stufe 4 / sonst: Deploy BL-P5-01a/02a und BL-P2-03a, Produktion-Rest,
Kontakte (`CRM-004`), CRM-API/E-Mail-Ingest, Submit-Empfänger, Invalidierungsmails,
Budget-Vorlagen, SPT-013 Abbinder, In-App, REP, ADV-001 Defaults, ADV-002,
MAT-003-Vollabnahme (Single-Slice deckt operative 5/3-Zuordnung ab; Hinweistexte/Vollabnahme separat),
REP-007 Dispo-PDF (Phase 10; Interim-Nachweis = Detail+SPT-008).

## CRM-Wizard-Picker / PO-BLP203-1 I1 (Oktober 2026)

| Thema | Status |
|---|---|
| PO-Ergänzung I1 (Freitext→Provisional, Bestandsschutz) | **dokumentiert** |
| Wizard-Picker UI (Suche/Freitext/Clear/RE/Meridian) | **umgesetzt** (Draft-PR) |
| Binder-Payload-Vertrag + Preview ohne Accounts | **umgesetzt** |
| Feature-Tests `CrmWizardPickerBindingTest` | **umgesetzt** |
| E2E Port **8064** `playwright.crm-wizard-picker.config.ts` | **in CI** |
| Review-Nachzug P1/P2 (State-Sync, Untouch, Neuanlage-Key, stale search) | **umgesetzt** (PR #136) |
| BL-P2-03a E2E an Picker angepasst | **umgesetzt** |
| Calc-Banner | **umgesetzt** (`main`, PR #137) |
| Stammdaten-Textsuche / Prüflisten-Labels | **Folgeslice** (dieser Branch) |
| CRM-004 | **nicht** in I1 |
| Deploy | **offen** |

## CRM Stammdaten-Textsuche + Prüflisten-Labels (Oktober 2026)

| Thema | Status |
|---|---|
| Index-Suche Firmierung/Meridian/SF-ID/Domain + Filter | **umgesetzt** (Draft-PR) |
| Pagination 50 / URL-Parameter / Reset | **umgesetzt** |
| Prüfliste verständliche Labels (ohne Roh-ID-Fokus) | **umgesetzt** |
| Konfliktzusammenfassung je Typ (Audit P2) | **umgesetzt** (Draft-PR #138) |
| Matching-/Importvertrag unverändert | **ja** |
| E2E Port **8066** | **in CI** |
| `CRM-004` / `BL-P2-03` voll | **nicht** |
| Deploy | **offen** |

## BL-P2-03a / PO-BLP203-1 (Oktober 2026)

| Thema | Status |
|---|---|
| UX-GATE-D Teilfreigabe B1 | **freigegeben** (nur CRM-Slice-Oberflächen; Picker I1 eingeschlossen) |
| CSV-Import UTF-8/Semikolon | **umgesetzt** (`main` PR #133) |
| Stammdatenversionen + vorläufige Accounts | **umgesetzt** |
| Domain+Typ-Zuordnung / Prüfliste | **umgesetzt** |
| Calc/Dispo + Rechnungsempfänger F1 | **umgesetzt** |
| Meridian-Nachtrag E1 (keine Freigabeinvalidierung) | **umgesetzt** |
| Kontakte `CRM-004` | **Folgeslice** |
| Feature-Tests | `CrmSalesforceMeridianBlP203aTest` + `CrmSalesforceMeridianReviewNachzugTest` + Unit |
| E2E | Port **8060**, `npm run test:e2e:blp203a` (auch in CI `tests.yml`) |
| Review-Nachzug P1/P2 | **umgesetzt** (siehe Feature-Review-README) |
| Merge PR #133 / Post-Merge-CI | **SUCCESS** (`38041556034`) |
| D1 Typmapping PR #134 | **SUCCESS** (`38063164855`; Head `65da411…`) |
| Daten-Readiness A (lesen) | **erledigt** |
| Operativer Import B | **erledigt** (Import-ID **2**, SHA-256 `0c424903…e150`; 3453/3097/356) |
| Migrationen CRM lokal | **erledigt** (`2026_10_09_180000_…`, `2026_10_10_160000_…`) |
| Browser-Abnahme C | **erledigt** (Port **8061**, 3/3; Server beendet) |
| Deploy | **offen** |

## Zuletzt abgeschlossene Aufgabe (Umsetzung)

**BL-P2-03a lokale Einrichtung + Abnahme B/C** auf `dispo_mat_core`: Sicherung
`local-backups/bl-p2-03a-20261010-175832/` → 2 CRM-Migrationen → Admin-Import ID 2
→ Browser Port **8061** (Calc 22/23, Dispo 17/18 u. a.). Baseline 1–12/1–9 match.
**Kein** Deploy.

## PO-NOT002-ADMIN-1 / BL-P9-02e (Oktober 2026)

| Thema | Status |
|---|---|
| UX-GATE-D / PO-NOT002-ADMIN-1 | **freigegeben** (nur Admin, lesend) |
| Outbox Liste+Detail, Default-Filter `failed` | **umgesetzt** (`main`) |
| Suppress-Tab getrennt von SMTP-`failed` | **umgesetzt** (`main`) |
| Fehler maskieren/kürzen vor Inertia | **umgesetzt** (`main`) |
| Quellen Comment/ApprovalRequest → Auftrag | **umgesetzt** (`main`) |
| Retry/Resend/Dispatch/Mutation | **bewusst nicht** |
| Submit-/Invalidierungsmails | **offen** |
| NOT-002 Admin-Sicht auf `main` | **ja** (PR #122 / Merge `68b7d8b…`; Post-Merge-CI `37303343328` SUCCESS) |
| Deploy | **nicht erfolgt** / nicht beauftragt |

## PO-APPROVAL-NOTIFY-1 / BL-P9-02d (Oktober 2026)

| Thema | Status |
|---|---|
| UX-GATE-D Teilfreigabe PO-APPROVAL-NOTIFY-1 | **freigegeben** (nur Approve/Reject-Mail) |
| Empfänger nur `submitted_by_id`; kein Fallback | **umgesetzt** |
| Regular + Special; Label ohne neues Payload-Feld | **umgesetzt** |
| Suppress Self / ungültige Mail / nicht ladbar | **umgesetzt** |
| Begründung nicht in Mail/Payload | **umgesetzt** |
| Outbox-Write in Fach-TX; SMTP ohne Fach-Rollback | **umgesetzt** |
| Submit / Invalidierung | **bewusst nicht** |
| Admin-Outbox-UI | **BL-P9-02e** auf `main` (PR #122) |
| NOT-002 Admin-Sicht auf `main` | **ja** (Merge `68b7d8b…`; CI `37303343328`) |
| Merge 02d | **erledigt** (PR #121 auf `main`) |
| Deploy | **nicht erfolgt** / nicht beauftragt |

## PO-CALC-DISPO-LIFECYCLE-1 / PO-CALC-DISPO-HINT-1 (Oktober 2026)

| Thema | Status |
|---|---|
| Option A: Calc editierbar, Dispo-Stand unabhängig | **akzeptiert** |
| Neuer Create = Übernahmeweg, kein Auto-Ersatz/Storno | **akzeptiert** |
| UI-Hinweis Create-Dialog + Dispo-Show | **umgesetzt** (`main`, PR #120) |
| Wizard-Isolationsbanner (≥1 Dispo; Singular/Plural; Links bei Recht) | **umgesetzt** (Draft-PR) |
| Lifecycle-/Persistenz-/Policy-Änderung | **nein** |
| Merge / Deploy Banner-Folgeslice | **offen** (Draft-PR) |

## PRI-OPS-1 – MORE Spotkalkulation 2026 / Preislisten-Adapter (Oktober 2026)

| Thema | Status |
|---|---|
| Workbook-Adapter `Spotkalkulation_2026.xlsx` | **umgesetzt** (`main`, PR #111) |
| Nur Einzelstunden €/SEK Zeilen 13–36, Spalten B/D/F (Mo–Fr/Sa/So) | **umgesetzt** |
| Durchschnittszeiträume ab Zeile 37; Formelspalten H/J | **nicht importiert** |
| Tagesgruppenableitung | **bestehende Logik** (`DayGroupPrice` / PO-PRI-HOURS-1) |
| Leere Basiszellen (75) | **fehlen bleiben**; keine Nullpreise / keine Ergänzung; fail-closed |
| Artisan `pri-ops:import-more-spotkalkulation` + `--confirm-database` | **umgesetzt** (Block gegen shared `dispo`) |
| Lokaler Import `dispo_mat_core` | **durchgeführt**: 8 aktive Listen 2026, 501 Items |
| `.env` / DB `dispo` | **unberührt**; Merge **ohne** Import |
| Deploy | **kein** |
| Merge `main` | **PR #111** (`c75f92e7981482e963990047ab5d2af5d3b7c2c1`) |
| Post-Merge CI | **`36998845471` SUCCESS** (`ci`/`mysql`/`e2e-spt008`) |

## Wizard – Inventarauswahl einklappen (Oktober 2026)

| Thema | Status |
|---|---|
| Nach erfolgreicher Wahl übrige Kacheln einklappen | **umgesetzt** (`main`, PR #112) |
| „Anderes Inventar wählen“ / erneutes Einklappen | **umgesetzt** |
| Inventare ohne kalkulierbares Medium nicht wählbar | **umgesetzt** |
| `prefers-reduced-motion` / a11y (`aria-expanded` u. a.) | **umgesetzt** |
| Isolierter Playwright-Smoke (Port 8025 / eigene SQLite) | **umgesetzt** |
| Merge `main` | **PR #112** (`012e125972b792f283f52005e342c03843bab059`) |
| Post-Merge CI | **`36924662513` SUCCESS** (`ci`/`mysql`/`e2e-spt008` inkl. Inventar-Smoke) |

## BL-P2-02c – Initialkatalog 14 Inventare / 42 Werbemittel

| Thema | Status |
|---|---|
| PO-MAT-CORE-CATALOG-1 Mapping | **akzeptiert / dokumentiert** |
| Idempotenter Bootstrap `InitialCatalogMatCoreSeeder` | **umgesetzt** (`main`, PR #110) |
| Excel-Namen für Matrix-Match | **umgesetzt** |
| Fail-closed bei Identitätskonflikten | **umgesetzt** |
| Explizit, nicht in DatabaseSeeder | **umgesetzt** |
| Kombinationstabellen-Regeln | **separater Slice** (BL-P2-02b / PR #109) |
| Merge `main` | **PR #110** (`9e4fab030e3d8b0ff45ba104bbe54bc205f6f870`) |

Aufruf: `php artisan db:seed --class=InitialCatalogMatCoreSeeder`
danach optional: `php artisan db:seed --class=CombinationMatrixMatCoreSeeder`

## BL-P2-02b – Produktivmatrix-Import (PO-MAT-CORE-MATRIX-1)

| Thema | Status |
|---|---|
| Importvertrag PO-MAT-CORE-MATRIX-1 | **akzeptiert / dokumentiert** |
| Workbook in `database/data/…xlsx` | **umgesetzt** |
| Parser + idempotenter Importer | **umgesetzt** |
| Seeder `CombinationMatrixMatCoreSeeder` | **umgesetzt** (explizit, nicht DatabaseSeeder) |
| Desired-State ca. 201 aktive Regeln | **umgesetzt** (`main`, PR #109) |
| MAT-003 / leere Zellen / must-not / Pre-/In-Stream | **kein Anlegen** |
| Hinweistexte aus Matrix | **bewusst nicht** |
| MAT-004 Admin-Matrixwerkzeuge | **bewusst nicht** |
| Merge `main` | **PR #109** (`124026f51440aee2d6e46254b66a6b2a3277c426`) |

## BL-P2-02a – Kombinationstabelle operativ (MAT-CORE-1)

| Thema | Status |
|---|---|
| UX-GATE-D Teilfreigabe PO-BLP202A-1 | **freigegeben / umgesetzt** |
| PO-MAT-BOOKING-VIS-1 Option A (kein Calc-UI) | **akzeptiert / umgesetzt** |
| Admin Liste/Detail/Create/Edit/Deakt./Reakt. | **umgesetzt** (`main`, PR #108) |
| Filter Inventar/Medium/Kategorie/Einplanung/Kennzeichen | **umgesetzt** |
| Freeze Calc → Dispo read-only | **umgesetzt** |
| Unvollständige aktive Regeln / Planungsverbot fail-closed | **umgesetzt** |
| Legacy ohne Freeze ohne Backfill | **umgesetzt** |
| Produktivmatrix-Seed / Desired-State | **umgesetzt** in BL-P2-02b (PR #109) |
| MAT-003 Vollabnahme | **weiter offen** (kein Anlegen leerer/must-not-Zellen) |
| MAT-004 Massenimport | **bewusst nicht** |
| `disposition_abbinder` als Einplanungs-Wert | **behalten** (Stammdatum laut §6.3; keine SPT-013-Funktion) |
| Merge `main` | **PR #108** (`d6aed2fe75fb5e18a83af91de063cfaf10689049`) |

## PO-AT13-CC-1 / BL-P7-02a – CC-Archiv-Invalidierung (September 2026)

| Teil | Status |
|------|--------|
| UX-GATE-D Teilfreigabe PO-AT13-CC-1 | **freigegeben** (nur dieser Scope) |
| Auslöser: Admin archiviert aktive CC bei `at_disposition` | **verbindlich** |
| Zielstatus `draft`; voller Freigabezyklus erneut | **verbindlich** |
| Replace nach Approve; spätere Quellstatus | **ausgeschlossen** |
| Approval-Historie append-only; Audit mit Freigabebezug | **umgesetzt** |
| Entscheidungsdok | `docs/entscheidungen/AT-13-freigabeinvalidierung-kundenbestaetigung.md` |
| Merge `main` | **PR #106** (`d344540abb48f85551c1c615c647ba9d38e713fc`) |

## BL-P9-02c – Ask/Answer SMTP-Delivery / PO-BLP902C-1 (September 2026)

| Teil | Status |
|------|--------|
| UX-GATE-D Teilfreigabe PO-BLP902C-1 | **freigegeben** (nur Ask/Answer-SMTP) |
| Dispatch fälliger `pending` asked/answered → DB-Queue-Job | **umgesetzt** |
| Job tries=3 / backoff=30 / timeout=45; `attempt_count` konsistent | **umgesetzt** |
| Stuck-Recovery queued/sending nach 90s → pending | **umgesetzt** |
| Nach 3 Fehlversuchen → `failed` | **umgesetzt** |
| Mail nur NOT-001; keine Frage-/Antworttexte | **umgesetzt** |
| At-least-once / mögliche Doppelsendung akzeptiert | **dokumentiert** |
| Weitere Status-Mails / In-App / Admin-UI / Empfängerwahl / Freigabeinvalidierung | **bewusst nicht** |
| Merge `main` | **PR #103** (`5dabeefed9a2fb84b6aa373499ff64cc43f9edaf`) |
| Feature-HEAD CI | **`36602377339` SUCCESS** (`ci`/`mysql`/`e2e-spt008`; HEAD `2f5be48e9a96c881ddcc79df43cbd598f32f15ee`) |
| Post-Merge CI | **`36609997929` SUCCESS** (`ci`/`mysql`/`e2e-spt008`) |

## BL-P9-02b – Ask/Answer → Outbox / PO-BLP902B-1 (September 2026)

| Teil | Status |
|------|--------|
| UX-GATE-D Teilfreigabe PO-BLP902B-1 | **freigegeben** (nur Ask/Answer-Outbox) |
| Empfänger 1:1 Advisor / Fragesteller; kein Gruppen-Fallback; kein Self | **umgesetzt** |
| Suppress → `audit_events` (ohne Nutzer-UI) | **umgesetzt** |
| Outbox-Write in Fach-TX; Write-Fail → Rollback | **umgesetzt** |
| NOT-001-Payload ohne Frage-/Antworttexte; `source_id`=Comment-ID | **umgesetzt** |
| Unit/Feature SQLite + MySQL-Ask-Concurrency schmal | **umgesetzt** |
| SMTP-Worker / weitere Status-Mails / Admin-UI / Freigabeinvalidierung | **bewusst nicht** (SMTP Ask/Answer → **BL-P9-02c**) |
| Merge `main` | **PR #101** (`889c93197fef7ba328b1da1f0b7bbc2b1ba3219b`) |
| Post-Merge CI | **`36547798359` SUCCESS** (`ci`/`mysql`/`e2e-spt008`) |

## BL-P4-03h – Calendar × Hauptspot+Allonge / PO-BLP403H-1 (Oktober 2026)

| Prüfpunkt | Status |
|---|---|
| UX-GATE-D Teilfreigabe A1 (+ B1+C1) | **akzeptiert** |
| Draft/Sanitize/Freeze v4-Erweiterung/Hydrate Calendar×Komponenten | **umgesetzt** (`main`) |
| Adopt Frozen-Parity inkl. Komponenten | **umgesetzt** |
| Legacy Average v1–v3 + Calendar-v4-Einzelspot + Average-v4 | **Regressionstests** |
| Isolierter Browser-Smoke Port 8051 | **BESTANDEN** (`playwright.blp403h.config.ts`) |
| Calendar×Festpreis/Tandem, Budget, Abbinder | **bewusst nicht** (Festpreis-Einzelspot: PO-BLP403I-1 A1 auf `main` PR #126; Komponenten: PO-BLP403J-1 auf `main` PR #127; Tandem: PO-BLP403K-1 vorgeschlagen) |
| Merge | **PR #124** `5f13499…` |
| Historischer Post-Merge-Run `37421402438` | **FAILURE** (`npm audit --omit=dev`, GHSA-68fv-2mgg-jv7q); mysql/e2e-spt008 und Pint/PHPStan/Pest grün; Browser-Steps übersprungen |
| Deploy | **kein** |

## npm-audit picomatch / GHSA-fc5q-39xc-vjpf (November 2026)

| Prüfpunkt | Status |
|---|---|
| Advisory `<= 4.0.7`, Patch-Release | **keine** veröffentlicht |
| Breaking-Vorschlag `laravel-vite-plugin@2.1.0` | **abgelehnt** |
| Praxisrisiko Runtime | **niedrig** (Build-Tooling) |
| Befristete Ausnahme bis 2026-12-18 | freigegeben (`scripts/npm-audit-production.mjs`) |
| PO-/Security-Freigabe | **18.11.2026** – `docs/entscheidungen/SEC-NPM-AUDIT-PICOMATCH-GHSA-fc5q-39xc-vjpf.md` |
| PR #255 | Security-Chore mit fail-closed Audit-Helper |
| PR #254 | bleibt Draft bis Chore auf `main` |
| Verlängerung | **keine** stillschweigende; Restrisiko ungepatcht |

## npm-audit source-map-js / GHSA-68fv-2mgg-jv7q (Oktober 2026)

| Prüfpunkt | Status |
|---|---|
| Advisory `>= 1.0.0 < 1.2.2`, Patch **1.2.2** | bestätigt |
| Production-Pfad `@tailwindcss/vite` → `@tailwindcss/node` → `source-map-js` | 1.2.1 → **1.2.2** (Lockfile) |
| Merge `main` | **PR #125** (`1a4e72cd478a8edafa63c8c97722596169994b82`) |
| Post-Merge CI | **`37446149806` SUCCESS** |
| Historischer 03h-Run `37421402438` | bleibt **FAILURE** |
| Deploy | **kein** Deploy |

## BL-P4-03i – Calendar × Festpreis / PO-BLP403I-1 (Oktober 2026)

| Prüfpunkt | Status |
|---|---|
| UX-GATE-D Teilfreigabe A1 (+ B1+C1) | **akzeptiert** |
| Draft/Sanitize/Freeze v4-Erweiterung/Hydrate Calendar×Festpreis Einzelspot | **umgesetzt** (`main`) |
| Adopt Frozen-Parity 600.00 / 500.00 | **umgesetzt** (Feature-Tests) |
| Calendar×`normal`×Allonge (03h) Regression | **Feature-Tests** |
| Isolierter Browser-Smoke Port 8052 | **BESTANDEN** (`playwright.blp403i.config.ts`) |
| Calendar×Festpreis×Komponenten / Tandem / Budget | **bewusst nicht** (Komponenten: PO-BLP403J-1 auf `main` PR #127; Tandem: PO-BLP403K-1 vorgeschlagen) |
| Merge `main` | **PR #126** (`4a9dd4e518d123e01f61e932fc1b34b8e109a87f`) |
| Post-Merge CI | **`37483249060` SUCCESS** |
| Deploy | **kein** Deploy |

## BL-P4-03j – Calendar × Festpreis × Hauptspot+Allonge / PO-BLP403J-1 (Oktober 2026)

| Prüfpunkt | Status |
|---|---|
| UX-GATE-D Teilfreigabe A1 (+ B1+C1) | **akzeptiert** |
| Draft/Sanitize/Freeze v4-Erweiterung/Hydrate Calendar×Festpreis×Komponenten | **umgesetzt** (`main`) |
| Shared 600/500 (`''`) / Individual 640/520 (420/220) | **Feature-Tests** (+ Komponentenbrutto 420/220) |
| Calc-Triple Persistenz/Reload | **Feature-Tests** |
| Isolierter Browser-Smoke Port 8053 (Shared + Individual Full-Flow) | **BESTANDEN** (`playwright.blp403j.config.ts`) |
| Publish nach Inventarstrategie-Wechsel / Datum außerhalb Preisjahr | **Feature-Tests** (Jahresübertritt getrennt) |
| Calendar×Tandem / Budget / Abbinder | **bewusst nicht** (Tandem: PO-BLP403K-1 vorgeschlagen) |
| Merge `main` | **PR #127** (`e44c1cf436c6e1a63781910c7c1cd46ae019903a`) |
| Post-Merge CI | **`37527679296` SUCCESS** |
| Deploy | **kein** Deploy |

## BL-P5-02a – Spotproduktion / PO-BLP502-1 (Oktober 2026)

| Thema | Status |
|---|---|
| PO A1/B1/C1/D1/E1/F/G1/H1a + Auflösungsvertrag | **akzeptiert** |
| Admin Produktionspreise | **umgesetzt** (`main` PR #131) |
| Calc Zusatzzeilen Spot Classic Average | **umgesetzt** |
| Dispo eigene S-Zeilen | **umgesetzt** |
| Preisüberschreibung | **ausgeschlossen** |
| Feature-Tests | `ProductionPriceListAdminLifecycleTest`, `SpotProductionBlP502aTest` |
| Browser-Smoke Port **8057** | **bestanden** (`playwright.blp502a.config.ts`, `--retries=0`) |
| Merge `main` | **PR #131** (`157d8a290982077cff709c163818ac1a0f02cdd1`) |
| Post-Merge CI | **`37846313463` SUCCESS** |
| Operative Produktionspreise | **lokal eingerichtet** (8× Active 600/400; Abnahme Port 8059; Deploy offen) |
| `BL-P5-02` / `AT-11` vollständig | **nein** (teilweise) |
| Deploy | **kein** Deploy |

## BL-P5-01a – Trailer × Average / PO-BLP501A-1 (Oktober 2026)

| Thema | Status |
|---|---|
| Readiness inventarübergreifend Trailer × Average | **READY MIT DATEN-VORBEDINGUNGEN JE INVENTAR** |
| Operative Daten-Readiness | **LOKAL EINGERICHTET** (`dispo_mat_core` only) |
| Initiale Admin-Werte Länge/Aufschlag | **20 s / 30 %** alle vier (PO; AdminWriter; kein Auto-Seed) |
| Lokale Migration BL-P5-01a | **ausgeführt** (`kind=swf_trailer`, Average-Profil, nullable surcharge) |
| Spotlisten 2026 (vier Inventare) | aktiv, je **72/72** Zellen workbook-paritätisch; unverändert |
| Lokale Writer-Abnahme | Calc 3–6 + Dispo 3–6; Inventarwechsel Calc 7 – bestanden |
| Lokale Browser-Abnahme (Port 8056) | Calc **8**/Dispo **7** (Summe 21.320,00); Inventarwechsel Calc **9** – bestanden |
| Preisbasis **B1** / UX-GATE-C **A1** | **akzeptiert** |
| Implementierung | **auf `main`** (PR #129 / `d97a5ae…`) |
| Deploy / andere Umgebungen | **kein** Deploy; unberührt |
| `BL-P5-01` vollständig | **nein** (Teilscope) |
| Produktion `BL-P5-02` | **keine** Freigabe abgeleitet |

## BL-P4-03k – Calendar × Tandem/Tridem / PO-BLP403K-1 (Oktober 2026)

| Prüfpunkt | Status |
|---|---|
| UX-GATE-D Teilfreigabe A1 (+ B1+C1) | **akzeptiert** |
| Draft/Sanitize/Freeze v4-Erweiterung/Hydrate Calendar×Profil | **umgesetzt** (`main`) |
| Viererkombination Tandem/Tridem × normal/Festpreis (600/888.50, 760/1200) | **Feature-Tests** |
| Calc Persistenz/Reload vier Kombinationen | **Feature-Tests** |
| Isolierter Browser-Smoke Port 8054 (Tandem normal + Tridem Festpreis) | **BESTANDEN** (`playwright.blp403k.config.ts`) |
| Adopt-Freeze / Nachfolgerlisten-Pin getrennt | **Feature-Tests** |
| Budget / Abbinder | **bewusst nicht** |
| Merge | **erledigt** (PR #128 / `0ff11aa…`; Post-Merge-CI `37611870573` SUCCESS) |
| Deploy | **kein** |

## BL-P4-03g – Calendar in Standardangeboten / PO-BLP403G-1 (Oktober 2026)

| Prüfpunkt | Status |
|---|---|
| UX-GATE-D Teilfreigabe A1+B1+C1 | **akzeptiert** |
| Draft/Sanitize/Freeze v4/Hydrate Calendar×normal | **umgesetzt** (`main`) |
| Adopt Frozen-Parity, kein Auto-Shift/Rebind | **umgesetzt** |
| Legacy Average v1–v3 + Average-v4 | **Regressionstests** |
| Isolierter Browser-Smoke Port 8050 | **BESTANDEN** (`playwright.blp403g.config.ts`, 3/3) |
| Merge `main` | **PR #123** (`ff42723e5bdb1d11dccbac5e762b58b001fbd1cb`) |
| Post-Merge CI | **`37338293392` SUCCESS** (`ci`/`mysql`/`e2e-spt008`) |
| Deploy | **kein** Deploy |
| Calendar×Festpreis/Tandem/Komponenten, Budget, Abbinder | **bewusst nicht** |

## BL-P4-03f – Tandem/Tridem in Average-Standardangeboten / PO-BLP403F-1 (September 2026)

| Teil | Status |
|------|--------|
| UX-GATE-D Teilfreigabe PO-BLP403F-1 | **freigegeben** (schmal: Average Tandem/Tridem + Festpreis) |
| Draft-Contract/Sanitize/HTTP: `component_profile` tandem\|tridem | **umgesetzt** |
| Wizard: Tandem/Tridem-Medien + Reminder-UI; Calendar/Budget hide | **umgesetzt** |
| Strategie verbindlich `shared_total_length`; individual fail-closed | **umgesetzt** |
| Freeze schreibt Profil + Komponenten + Settlement, `materialization_version=3` | **umgesetzt** |
| Hydrate v3: Profil persistieren; Legacy v1/v2 weiter übernehmbar | **umgesetzt** |
| Hydrate v3: Slot-/Sort-/Längen-Asserts + `[]`-Profil fail-closed | **umgesetzt** (Nachzug) |
| Gemischte Vorlagen (Tandem/Tridem + Average/Allonge) | **umgesetzt** |
| Feature-Tests `StandardOfferBlP403fTest` | **umgesetzt** |
| Browser-Smoke Port **8049** | **BESTANDEN** (`docs/smoke-bl-p4-03f/protokoll.md`) |
| Calendar/Budget/Abbinder | **bewusst nicht** |
| Freeze- und Hydrate-Seiten getrennt gepflegt | **dokumentiert** (ADR 03f) |
| Merge `main` | **PR #99** (`6737026243b2a5832b8f6e005598190a4db71892`) |
| Post-Merge CI | **`36480624574` SUCCESS** (`ci`/`mysql`/`e2e-spt008`) |

## BL-P4-03e – Festpreis in Average-Standardangeboten (September 2026)

| Teil | Status |
|------|--------|
| Draft-Contract + HTTP: `fixed_price` / `fixed_price_nn` | **umgesetzt** |
| UI: Festpreis im Vorlagenmodus; Calendar/Tandem/Budget weiter hide | **umgesetzt** |
| Sanitize From-Calc: Festpreis erhalten, kein Kundenleak | **umgesetzt** |
| Freeze schreibt Settlement + `materialization_version=2` | **umgesetzt** |
| Hydrate v2: Persistenz `fixed_price_nn`; v1 Legacy unverändert | **umgesetzt** |
| Kein stilles Zurücksetzen; keine Live-Neuberechnung nach Publish | **umgesetzt** |
| Feature-Tests `StandardOfferBlP403eTest` | **umgesetzt** |
| Browser-Smoke Port **8048** | **BESTANDEN** (`docs/smoke-bl-p4-03e/protokoll.md`) |
| Calendar/Tandem/Budget-auf-Vorlage/Abbinder | **bewusst nicht** |
| Freeze- und Hydrate-Seiten getrennt gepflegt | **dokumentiert** (ADR 03d/03e) |
| Merge `main` | **PR #97** (`4eddc94be010f0887e6dfaf1459fe7d5f6a8f1bf`) |
| Post-Merge CI | **`36435981330` SUCCESS** (`ci`/`mysql`/`e2e-spt008`) |

## BL-P4-03b – Calc → Standardangebot / PO-BLP403B-1 (September 2026)

| Teil | Status |
|------|--------|
| UX-GATE-D Teilfreigabe PO-BLP403B-1 (From-Calc-Vorschlag) | **freigegeben** |
| Route/Button „Als Standardangebot speichern“ | **umgesetzt** |
| Schmales Vertriebsrecht (Propose = view ∩ Propose; AUTH-002) | **umgesetzt** |
| Sanitize: nur Feldnamen in Prüfstufe, keine Quell-Freitextwerte | **umgesetzt** |
| Ausdrückliche Bestätigung vor Publish (kein Auto-Ack) | **umgesetzt** |
| Ablehnung nicht unterstützter Methoden mit Positionsangabe | **umgesetzt** |
| Immer neuer `SA-`-Draft; kein Auto-Publish; keine Sync | **umgesetzt** |
| `StandardOfferMaterializer` für Publish/Freeze | **umgesetzt** |
| Gemeinsamer Hydrate-Pfad für Adopt | **umgesetzt** (**BL-P4-03d**, PR #95) |
| Altversionen 03a/03c übernahmefähig | **abgesichert** (Tests) |
| Feature-Tests `StandardOfferBlP403bTest` | **umgesetzt** |
| Browser-Smoke Port **8046** | **BESTANDEN** (`docs/smoke-bl-p4-03b/protokoll.md`) |
| Calendar/Festpreis/Tandem/Abbinder | **bewusst nicht** |
| Merge `main` | **PR #93** (`a850d52c0fee2861d829a38d4a03ebd73b4db22a`) |
| Post-Merge CI | **`36349475834` SUCCESS** (`ci`/`mysql`/`e2e-spt008`) |

## BL-P4-03d – Frozen Persistenzvertrag Freeze↔Hydrate (September 2026)

| Teil | Status |
|------|--------|
| `FrozenCalculationPersistenceContract` (versioniert, Average v1) | **umgesetzt** |
| Adopt nutzt ausschließlich Vertrag (kein `CalculationWriter::create()`) | **umgesetzt** |
| Legacy ohne `materialization_version` weiterhin übernehmbar | **umgesetzt** |
| Unbekannte Version / unvollständige Frozen-Daten fail-closed | **umgesetzt** (inkl. Methoden-/Abrechnungs-/Strategie-/Kindzeilen-Asserts) |
| Feldabbildung zentral dokumentiert; keine Auto-Support neuer Methoden | **umgesetzt** |
| Feature-Tests `StandardOfferBlP403dTest` (Parity, Isolation, Edit, Rollback) | **umgesetzt** |
| ADR `docs/entscheidungen/BL-P4-03d-frozen-persistenzvertrag.md` | **umgesetzt** |
| Browser-Smoke Publish→Adopt→Bearbeiten Port **8047** | **BESTANDEN** (`docs/smoke-bl-p4-03d/protokoll.md`) |
| Calendar/Festpreis/Tandem/Abbinder | **bewusst nicht** (keine Auto-Übernahme neuer Methoden; Festpreis → **03e**) |
| Freeze- und Hydrate-Seiten getrennt gepflegt | **dokumentiert** (ADR 03d) |
| Merge `main` | **PR #95** (`6af849ad47f48e48c8f3d58e0fb6abfd9a337020`) |
| Post-Merge CI | **`36398695877` SUCCESS** (`ci`/`mysql`/`e2e-spt008`) |

## BL-P4-03c – Average-Vorlagen + Hauptspot/Allonge / PO-BLP403C-1 (September 2026)

| Teil | Status |
|------|--------|
| UX-GATE-D Teilfreigabe PO-BLP403C-1 (nur Komponenten im Vorlageneditor) | **freigegeben** |
| Optional Hauptspot+Allonge; Strategien laut Inventar-/Werbemittelregel | **umgesetzt** |
| Contract/Validierung/Vorschau/Writer Freeze+Adopt inkl. Komponenten | **umgesetzt** |
| UI: Komponentenbedienung im Template-Modus; übrige Scope-Hides bleiben | **umgesetzt** |
| Feature-Tests `StandardOfferBlP403cTest` | **umgesetzt** |
| Einfache Average-Vorlagen ohne Komponenten | **unverändert** |
| Calendar/Festpreis/Tandem/Budget-auf-Vorlage/Abbinder/03b-Button | **bewusst nicht** (03b folgt) |
| `campaign_period` / Flight-Felder | **stabil wie 03a** (keine neue Datums-/Shift-Logik) |
| Manueller Smoke Port 8045 | **durchgeführt** (`docs/smoke-bl-p4-03c/protokoll.md`) |
| Fachliche Abnahme Average + Hauptspot/Allonge | **abgenommen** (27.09.2026) |
| Merge `main` | **PR #92** (`392aa7db034c7237aeea955cf7b0f487ca57ff02`); Post-Merge-CI grün |

## BL-P4-03a – Standardangebote / PO-BLP403A-1 (September 2026)

| Teil | Status |
|------|--------|
| UX-GATE-D Teilfreigabe PO-BLP403A-1 (nur 03a-Oberflächen) | **freigegeben** |
| Domain `StandardOffer` / `StandardOfferVersion`, Nummern `SA-` | **umgesetzt** |
| Nur Spot Classic Average; Ablehnung anderer Inhalte | **umgesetzt** (03c erweitert um optionale Komponenten) |
| Publish archiviert vorherige Published atomar; paralleler Draft | **umgesetzt** |
| Übernahme ohne Live-`CalculationWriter::create()` | **umgesetzt** |
| Kunde Freitext Pflicht bei Übernahme (CRM-Slice später) | **umgesetzt** |
| PM ohne Calc/Dispo/Übernahme (AUTH-007) | **umgesetzt** |
| Feature-Tests AT-28–31-Kern | **umgesetzt** (17 Feature-Tests in `StandardOfferBlP403aTest`) |
| Vorlagen-Editor via Calc-Wizard (Average, multi-Position) | **umgesetzt** |
| Feldmatrix Gruppe 1–4 dokumentiert | **umgesetzt** (`docs/entscheidungen/BL-P4-03a-vorlagen-feldmatrix.md`) |
| `StandardOfferVersion` an `StandardOfferPolicy` gebunden | **umgesetzt** (Publish/Adopt HTTP) |
| Manueller Smoke Port 8044 | **durchgeführt** (`docs/smoke-bl-p4-03a/protokoll.md`) |
| Calendar/Festpreis/Tandem/Abbinder | **bewusst nicht** (Gruppe 4; Komponenten → **03c**) |
| Aus Kalkulation → Vorlage | **bewusst nicht** (Folgeslice **03b**, kein Button) |
| Scope-Hide UI (nicht unterstützte Optionen ausgeblendet) | **umgesetzt** (PR #91) |
| Merge `main` | **PR #91** (`5b3431ecf055d1c4b28bd9bad7a97c31393509b2`) |

## BL-P1-05a – Outbox-Fundament (September 2026)

| Teil | Status |
|------|--------|
| Tabelle `notification_outbox` + Idempotenzschlüssel | **umgesetzt** |
| Writer (idempotent) + NOT-001-Payload-Vertrag (ohne Anlagen) | **umgesetzt** |
| Zustandsübergänge + Reclaimer (`pending`/`available_at`) | **umgesetzt** |
| Pest Unit/Feature + MySQL-Concurrency | **umgesetzt** |
| Merge `main` | **PR #90** |
| Fachereignisse / echter Mailversand / Admin-UI / In-App | **bewusst nicht** |
| NOT-001 / NOT-002 erfüllt | **nein** (folgt Folgeslice) |
| UX-GATE-D Freigabe Mailversand | **nicht erteilt** |

## BL-P9-02a – Allgemeine Kommentare / PO-BLP902A-1 (September 2026)

| Teil | Status |
|------|--------|
| UX-GATE-D Teilfreigabe PO-BLP902A-1 (nur Kommentare) | **freigegeben** (dieser Scope) |
| Typ `general` in `dispo_order_comments`; CMT-002 | **umgesetzt** |
| Schreiben/Lesen: Dispo-View-Rollen; PM nur mit Extra-Recht | **umgesetzt** |
| Alle 11 Status; kein Status-/Freigabe-Effekt; keine Mail/In-App | **umgesetzt** |
| Textlimit 2000 (wie Inquiry) | **umgesetzt** |
| Unit/Feature/Vitest/Playwright Port **8043** | **umgesetzt** |
| Notifications / Outbox / BL-P1-05 | damals **bewusst nicht**; Outbox-Fundament nachgezogen in **BL-P1-05a** |

## BL-P9-01c – Dyn-Feld-Dateien / PO-BLP901C-1 (September 2026)

| Teil | Status |
|------|--------|
| UX-GATE-D Teilfreigabe PO-BLP901C-1 | **freigegeben** (nur 9-01c-Scope) |
| Optionale Dispo-Datei-Felder (`applies_to=dispo_order`); kein Calc-Upload | **umgesetzt** |
| `POST …/uploads/dynamisches-feld`; Kategorie `dynamic_field` | **umgesetzt** |
| `value_json` `{"upload_id": int}`; Replace historisiert; Admin-Archiv ≠ Replace | **umgesetzt** |
| Kein `require_field` / keine Pflicht-UI für `file`; keine Freigabeinvalidierung | **umgesetzt** |
| Rollen/Status wie Material (PM NEIN) | **umgesetzt** |
| Unit/Feature/Vitest/Playwright Port **8042** | **umgesetzt** |
| Smoke-HEAD (historisch, Code post-rewrite) | `114a23371ccb563dd50c7037c5846523078a1a68` |
| Smoke-HEAD (historisch, pre-rewrite, gleiche Tree) | `f1140a6b76335fa5d296e976409cbb29323d58ed` |
| CI Smoke-HEAD (historisch) | Run `36240049854` SUCCESS (`ci`/`mysql`/`e2e-spt008`) |
| Trailer-Rewrite | `Co-authored-by: Cursor` aus 3 Commits entfernt; Tree unverändert |
| Feature-HEAD (historisch, Merge-Quelle) | `1afe9048a8ecc54ef595013cc69d253ea08709a0` |
| Feature-HEAD Abnahme-CI (historisch) | `525faab5e52a821ec2514a020c0090032d6f2583` / Run `36244779460` |
| CI Feature-HEAD final (historisch) | Run `36247507656` SUCCESS (`ci`/`mysql`/`e2e-spt008`) |
| Browser-Smoke Port **8042** | **BESTANDEN** (Fälle 1–7; zwei Fixes vor Abschluss) |
| Formale PO-Abnahme | **ERFOLGREICH** (manuell abgenommen) |
| UPL-004 | **ERFÜLLT** |
| `BL-P9-01` insgesamt | **ERLEDIGT** |
| Merge `main` | **PR #86** (`68cc87569ec2f71822dd253f83e14e262a3255db`) |
| Post-Merge CI | **`36249359170` SUCCESS** (`ci`/`mysql`/`e2e-spt008`) |
| Kommentare / Notifications / Freigabeinvalidierung | **bewusst nicht** |

## BL-P9-01b – Materialuploads + Audio / PO-BLP901B-1 (September 2026)

| Teil | Status |
|------|--------|
| UX-GATE-D Teilfreigabe PO-BLP901B-1 | **freigegeben** (nur 9-01b-Scope) |
| Feste Kategorien: audio_motif, briefing, script_text, layout_graphics, event_documents, other | **umgesetzt** |
| Generischer POST `/uploads` (ohne customer_confirmation) | **umgesetzt** |
| Rollen: Sales/Disposition/Admin/Management; PM NEIN | **umgesetzt** |
| Statusmatrix Upload (Draft + operativ; Terminal/Freigabe-Zwischenstatus NEIN) | **umgesetzt** |
| Audio MP3/WAV, mehrere Dateien, Stream+Range, kein Motivname/Materialstatus/Position | **umgesetzt** |
| Keine Freigabeinvalidierung; kein Status-Automatismus | **umgesetzt** |
| Archiv Admin; kein Hard-Delete (UPL-005 fest) | **umgesetzt** |
| Unit/Feature/MySQL/Vitest/Playwright Port **8041** | **umgesetzt** |
| UPL-007 | **ERFÜLLT** |
| UPL-005 feste Kategorien | **ERFÜLLT** |
| UPL-004 / `BL-P9-01` | **geschlossen über 01c** |
| Feature-HEAD | `0adacb3c4a83f8b763a83b51916c4e5342a68623` |
| CI Feature-HEAD | Run `36182337813` SUCCESS (`ci`/`mysql`/`e2e-spt008`) |
| Manuelle Abnahme | **ERFOLGREICH** (Port **8041** / `e2e-bl-p9-01b.sqlite`; Smoke + echte MP3) |
| Merge `main` | **PR #82** (Abschluss-Merge) |
| Dyn-Feld-Dateien / Kommentare / Notifications / Freigabeinvalidierung | **bewusst nicht** |

## BL-P9-01a – Upload-Fundament + Kundenbestätigung / PO-BLP901A-1 (September 2026)

| Teil | Status |
|------|--------|
| UX-GATE-D Teilfreigabe PO-BLP901A-1 | **freigegeben** (nur 9-01a-Scope) |
| Tabelle `dispo_order_uploads` + privater Storage | **umgesetzt** (PR #80) |
| Kategorie `customer_confirmation` Upload + Submit A∨B (UPL-001) | **umgesetzt** (PR #80) |
| Approval-Snapshot Upload-Felder | **umgesetzt** (PR #80) |
| Zentrale Uploadliste (implementierter Pfad) | **umgesetzt** (PR #80) |
| Archiv statt Löschen (Admin, UPL-005) | **umgesetzt** (PR #80) |
| 50 MB + MIME-Infrastruktur / Blockliste (UPL-006) | **umgesetzt** (PR #80) |
| Unit/Feature/MySQL/Vitest/Playwright Port **8040** | **umgesetzt** |
| Merge `main` | **PR #80** (`3ba505735…`) |
| Post-Merge CI | **`36152091905` SUCCESS** |
| Manuelle Abnahme | **ERFOLGREICH** (Feature-HEAD `7674a401…`) |
| Audio / weitere Kategorien / UPL-007 | **folgt BL-P9-01b** |
| Dyn-Feld-Dateien in Uploadliste (UPL-004 Rest) | **offen** (→ BL-P9-01c) |
| `BL-P9-01` insgesamt | **teilweise** |
| `BL-P8-02` insgesamt | **ERLEDIGT** (UPL-001 via 9-01a) |

## BL-P8-02e – Completed-Reopen + Storno / PO-BLP802E-1 (September 2026)

| Teil | Status |
|------|--------|
| UX-GATE-D Teilfreigabe PO-BLP802E-1 | **freigegeben** (nur 02e-Scope) |
| Completed-Reopen `completed → in_progress` (Admin/GF) | **umgesetzt** |
| Storno → `cancelled` (Disp/Admin/GF, erlaubte Quellen) | **umgesetzt** |
| Pflichtbegründungen + Audit + Historie | **umgesetzt** |
| AT-19 automatisiert (Feature + Playwright) | **umgesetzt** / **manuell abgenommen** (PR #77) |
| Unit/Feature/MySQL/Vitest/Playwright Port **8039** | **umgesetzt** |
| Merge `main` | **PR #77** (`5a8543dc…`) |
| File-Upload / BL-P9-01 / Freigabeinvalidierung | **bewusst nicht** (Upload folgt 9-01a) |
| `BL-P8-02` insgesamt | **ERLEDIGT** (nach UPL-001 via 9-01a) |

## BL-P8-02d – Rechnung per Ende + Completion / PO-BLP802D-1 (September 2026)

| Teil | Status |
|------|--------|
| UX-GATE-D Teilfreigabe PO-BLP802D-1 | **freigegeben** (nur 02d-Scope) |
| `invoice_end_months` JSON nullable je Position | **umgesetzt** |
| `DispoOrderInvoiceEndService` + PUT Endpoint | **umgesetzt** |
| Completion-Readiness A–E + `DispoOrderCompletionService` | **umgesetzt** |
| `disposed → completed` + Admin-Override STA-006 | **umgesetzt** |
| AT-18 automatisiert (Feature + Playwright) | **umgesetzt** / **manuell abgenommen** (PR #76) |
| Unit/Feature/MySQL/Vitest/Playwright Port **8038** | **umgesetzt** |
| Manuelle UI-Abnahme | **erfolgreich** (PR #76) |
| Completed-Reopen / Cancelled / Storno (02e) | folgt in **BL-P8-02e** |
| Kundenbestätigungs-Dateiupload / BL-P9-01 | **bewusst nicht** (weiterhin offen) |
| UPL-001 | **teilweise** (Ausnahmeweg ja, Uploadweg offen) |
| `BL-P8-02` insgesamt | **teilweise** |

## BL-P8-02c – Kundenbestätigung Ausnahmeweg / PO-BLP802C-1 (September 2026)

| Teil | Status |
|------|--------|
| UX-GATE-D Teilfreigabe PO-BLP802C-1 (nur Ausnahmeweg ohne Upload) | **freigegeben** |
| Draft-Felder + `DispoOrderCustomerConfirmationService` | **umgesetzt** |
| Submit-Gate UPL-001 Variante B (kein Fake-Upload) | **umgesetzt** |
| Approval-Snapshot + UPL-002 Acknowledgement | **umgesetzt** |
| Revision erbt Ausnahme **nicht** | **umgesetzt** |
| Detail-UI Sektion + Genehmigen-Dialog + Historie | **umgesetzt** |
| Unit/Feature/MySQL/Vitest/Playwright Port **8037** | **umgesetzt** |
| Kundenbestätigungs-Dateiupload / BL-P9-01 | **bewusst nicht** |
| UPL-001 | **teilweise** (Ausnahmeweg ja, Uploadweg offen) |
| UPL-002 | **umgesetzt** |
| UPL-003 | über BL-P8-02b umgesetzt |
| `BL-P8-02` insgesamt | **teilweise** |

## BL-P8-02b – Rückfrage Vertrieb / PO-BLP802B-1 (September 2026)

| Teil | Status |
|------|--------|
| UX-GATE-D Teilfreigabe PO-BLP802B-1 (nur Rückfrage/Antwort) | **freigegeben** |
| Kanten Ask → `sales_inquiry`, Answer → `at_disposition` | **umgesetzt** |
| `DispoOrderSalesInquiryService` + Locking/`lock_version` | **umgesetzt** |
| Append-only `dispo_order_comments` (CMT-003; CMT-002 für diese Typen) | **umgesetzt** |
| Policy Ask: Disposition/Admin/GF; Answer: Sales/Admin/GF | **umgesetzt** |
| Detail-UI Ask/Answer-Dialoge + Kommunikation | **umgesetzt** |
| Unit/Feature/MySQL/Vitest/Playwright Port **8036** | **umgesetzt** |
| Allgemeine Kommentare CMT-001 / BL-P9-02 UI | **bewusst nicht** |
| Notifications NOT-001/NOT-002 | **bewusst nicht** |
| `BL-P8-02` insgesamt | **teilweise** |

## BL-P8-02a – Operativer Statuskern / PO-BLP802A-1 (September 2026)

| Teil | Status |
|------|--------|
| UX-GATE-D Teilfreigabe PO-BLP802A-1 (nur Statuskern) | **freigegeben** |
| Transition-Matrix operative Kanten in `DispoOrderStatusTransition` | **umgesetzt** |
| `DispoOrderOperationalStatusService` + Locking/`lock_version` | **umgesetzt** |
| Append-only `dispo_order_status_events` + Audit | **umgesetzt** |
| Policy Disposition/Admin/Management; Sales/PM verboten | **umgesetzt** |
| Detail-UI Capabilities + Reopen-Dialog + Statushistorie | **umgesetzt** |
| Unit/Feature/MySQL/Vitest/Playwright Port **8035** | **umgesetzt** |
| Manuelle UI-Abnahme | **erfolgreich** (PR #71) |
| Uploads / Completed / Cancelled | **bewusst nicht** |
| `BL-P8-02` insgesamt | **teilweise** |

## DSP-DCP-001 – Abgeleiteter Dispo-Kampagnenzeitraum (September 2026)

| Teil | Status |
|------|--------|
| Calc-Origin-`campaign_period` unverändert (read-only, kopiert) | **umgesetzt** (`main`, PR #69) |
| Additives Derived-Modell an `dispo_orders` | **umgesetzt** |
| Quellen: Calendar=`planner_entries_snapshot`, Average=`position_flight_period` | **umgesetzt** |
| OA-TKP (`spot_method=tkp`): gleicher Non-Calendar-Flight-Pfad | **bestätigt** (D3d-2a Tests) |
| OA operativer Flight (getrennt, Positions-Spalten) | **umgesetzt** Backend D3d-2b-1 + UI D3d-2b-2 (`main`) |
| OA Material-/Completion-Vertrag (kein Material-Gate, keine Spotproduktion) | **abgesichert** D3d-3a (Feature-Branch) |
| Status `complete`/`partial`/`open`/`legacy` + Provenienz-JSON | **umgesetzt** |
| Freeze in Create-TX nach Snapshots + Dyn-Feld-Capture | **umgesetzt** |
| Kein Backfill / Legacy ohne Datumswerte | **umgesetzt** |
| UI getrennt + Konflikt-Hinweis (nicht blockierend) | **umgesetzt** |
| Completion: `open` überspringt Invoice-Ende; `invalid` blockiert | **unverändert** (DSP-DCP-001 / BL-P8-02d) |
| OA Ops-Flight vor `disposed` + hart vor `completed` | **umgesetzt** (FD-D3d-2-01 / D3d-2b-1) |
| Rechnung nur bei `complete` vorbereitet, Automatik **nicht** | **dokumentiert** |
| Abbinder / Kunden-Calc-Export | **bewusst nicht** |
| Manuelle Abnahme | **Abnahmebeleg ungeklärt** (PR #69 Body „offen“ vs. früherer Abschlussbericht „bestätigt“ – ohne vorliegenden Protokollbeleg weder als abgenommen noch allein wegen Checkboxen als widerlegt führen) |

## SPT-008 – Dispo Spotplanungs-XLSX (September 2026)

| Teil | Status |
|------|--------|
| Interner XLSX aus Dispo-Snapshots (kein Live-Rebind) | **umgesetzt** (`main`, PR #68) |
| Blatt `Spotverteilung` = Calendar aus `planner_entries_snapshot` | **umgesetzt** |
| Blatt `Planungsvorschlag` = Average aus `time_ranges_snapshot` (unverbindlich) | **umgesetzt** |
| Keine erfundenen Datum-/Stunden-Sendetermine; keine kaufmännischen Werte | **umgesetzt** |
| Audit nur bei erfolgreichem Export | **umgesetzt** |
| Automatisierte Tests (Unit/Feature/MySQL/Vitest/Playwright Port 8033) | **umgesetzt** |
| Manuelle Abnahme | **erfolgreich** (PR #68) |
| Harness-Härtung (Post-Merge) | **PR #79** gemergt (`781ac3bf…`); Diagnose PR **#78** closed unmerged; Post-Merge CI `36125623121` SUCCESS |
| REP-007 PDF / Abbinder / operative Blockplanung | **bewusst nicht** |

## BL-P4-02e – Tandem / Tridem / SPT-012 (September 2026)

| Teil | Status |
|------|--------|
| Werbemittel-Feld `component_profile` (`tandem`\|`tridem`; `null` = optional Hauptspot/Allonge) | **umgesetzt** (`main`, PR #61) |
| Positions-Freeze `component_profile` (Calc + Dispo) | **umgesetzt** |
| Tandem: 1× Hauptspot + 1× Reminder; Tridem: 1× Hauptspot + 2× Reminder (`sort` 1–3) | **umgesetzt** |
| Strategie verbindlich **`shared_total_length`**; **`individual`** fail-closed | **umgesetzt** |
| Rechenweg wie 02c über Gesamtlänge; **keine** ×2/×3 auf Spotanzahl | **umgesetzt** |
| Tandem-/Tridem-**Einheiten** vs. abgeleitete Ausstrahlungen (×2/×3 nur Anzeige) | **umgesetzt** |
| Average + Calendar + Festpreis-Abschluss (02d) kompatibel | **umgesetzt** |
| Dispo-Snapshot `component_profile` + Komponenten | **umgesetzt** |
| Manuelle UX-Abnahme | **erfolgreich** |
| **SPT-012** | **erledigt** |
| **SPT-013** Abbinder | **offen** (bewusst zurückgestellt; Hauptspot/Allonge + Reminder für Tandem/Tridem **teilweise**) |
| SPT-008 Dateiexport, Registry `fixed_price` | **Export umgesetzt + manuell abgenommen** (PR #68) bzw. Registry **`planned`** |
| `BL-P4-02` insgesamt | **teilweise** (Rest: SPT-013, operative Blockplanung) |

## BL-P4-02d – Preisabschluss Festpreis / N/N (September 2026)

| Teil | Status |
|------|--------|
| Positionsfeld `pricing_settlement_mode` `normal`\|`fixed_price` | **umgesetzt** (`main`, PR #60) |
| Berechnungsbasis bleibt `average`\|`calendar` (kein Registry-Wechsel auf `fixed_price`) | **umgesetzt** |
| Registry `calculation_methods.fixed_price` | weiter **`planned`** / **nicht released** |
| N/N-Festpreis; Mediabrutto aus gewählter Basis; N/N-Endinvest unverändert | **umgesetzt** |
| Keine Forward-Rabatte auf Festpreis-N/N; AE rückwärts ausweisen; Payfaktor/Gesamtabschlag | **umgesetzt** |
| Pin-Vertrag 02a bei Abschluss-/Basiswechsel | **umgesetzt** |
| Dispo-Snapshot `pricing_settlement_mode` + `fixed_price_nn` | **umgesetzt** |
| Budget-Übernahme setzt Abschluss zurück auf `normal` | **umgesetzt** |
| E2E isoliert: `playwright.blp402d.config.ts` (Port **8026**) | **umgesetzt** |
| Manuelle UX-Abnahme | **erfolgreich** |
| SPT-008 Dateiexport, Abbinder (SPT-013) | **Export umgesetzt + manuell abgenommen** (PR #68); Abbinder **offen** (Tandem/Tridem siehe **BL-P4-02e**) |
| `BL-P4-02` insgesamt | **teilweise** (Rest: SPT-013, operative Blockplanung) |

**Hinweis:** Live wählbar ist **`pricing_settlement_mode=fixed_price`** zusammen mit
Basis **`average`** oder **`calendar`**. Der Registry-Eintrag **`fixed_price`** ist
**nicht** der produktive Methodenwechsel (Phase 7 / andere Profile bleiben getrennt).

## BL-P4-02c – Spot-Komponenten / Hauptspot + Allonge / AT-04 (September 2026)

| Teil | Status |
|------|--------|
| Hauptspot + Allonge sichtbar/editierbar/speicherbar | **umgesetzt** (PR #59) |
| Strategien `shared_total_length` / `individual` | **umgesetzt** (PR #59) |
| Admin-Strategie je Inventar-/Werbemedium-Regel + Positions-Freeze | **umgesetzt** (PR #59) |
| Average + Calendar unterstützen beide Strategien | **umgesetzt** (PR #59) |
| Dispo-Snapshot `components_snapshot` + Anzeige | **umgesetzt** (PR #59) |
| Spotgewichteter `average_second_price` (kein Längen×Index-Rückrechnen) | **umgesetzt** (PR #59) |
| Komponenten-Payload absent/`null`/`[]` + Strategie fail-closed | **umgesetzt** (PR #59) |
| Kanonische Labels + Admin-`lock_version` | **umgesetzt** (PR #59) |
| Calendar-Einträge bleiben beim kompatiblen Inventar-/Strategiewechsel erhalten | **umgesetzt** (PR #59) |
| Manuelle UX-Abnahme AT-04 | **erfolgreich** |
| Tandem / Tridem (**SPT-012**) | **umgesetzt** (**BL-P4-02e**, `main`, PR #61) |
| Abbinder (**SPT-013**) | **offen** (bewusst zurückgestellt; Hauptspot/Allonge + Reminder teilweise) |
| SPT-014 Hauptspot/Allonge | **umgesetzt** (PR #59) |
| Festpreis-Abschluss (`BL-P4-02d`) | **umgesetzt** (`main`, PR #60; Registry `fixed_price` weiter planned) |
| SPT-008 Dateiexport | **umgesetzt + manuell abgenommen** (PR #68; zwei Blätter Calendar + Average-Planungsvorschlag) |
| `BL-P4-02` insgesamt | **teilweise** (Rest: SPT-013, operative Blockplanung) |

## BL-P4-02b – Kalenderplaner / AT-02 (September 2026)

| Teil | Status |
|------|--------|
| Stunden-/datumsbezogene Planerzellen (`SPT-005`–`SPT-007`, Abnahme AT-02) | **umgesetzt** (PR #58) |
| Echte Wochenmatrix (Mo–So × Preisstunden, Spotanzahl direkt je Datum-/Stundenzelle) | **umgesetzt** (PR #58) |
| Jahresvertrag Kalender: eine Position = ein Preisjahr; jahresübergreifend getrennte Positionen | **umgesetzt** (PR #58) |
| Wochen-/Monatsnavigation + „Aktuelle Woche“; Einträge außerhalb sichtbarer Woche bleiben im State | **umgesetzt** (PR #58) |
| Persistenz `calculation_position_planner_entries` + Payload/Roundtrip | **umgesetzt** (PR #58) |
| Dispo-Positions-Snapshot `planner_entries_snapshot` + lesbare Anzeige (`SPT-008` Anzeige) | **umgesetzt** (PR #58) |
| Dispo-Export Spot-Verteilung (`SPT-008` Export) | **umgesetzt + manuell abgenommen** (PR #68; XLSX Calendar + Average-Planungsvorschlag) |
| Registry `spot_classic`/`calendar` | **released / v1** (PR #58) |
| Wizard-Kalender-UI + Validierung (keine Average-Zeiträume parallel) | **umgesetzt** (PR #58) |
| E2E isoliert: `playwright.blp402b.config.ts` (Port 8022) | **umgesetzt** (PR #58) |
| Komponenten / AT-04 | **umgesetzt** (PR #59); Festpreis-Abschluss siehe **BL-P4-02d** |
| `BL-P4-02` insgesamt | **teilweise** (Rest: SPT-013, operative Blockplanung) |

## BL-P4-02a – Average-Abnahme + Preislisten-Pin (September 2026)

| Teil | Status |
|------|--------|
| Methodenwechsel bei gleichem Inventar/Jahr behält `price_list_id`/`price_list_version` | **umgesetzt** (`main`, PR #56) |
| Kein stilles Live-Rebind über `resolveActivePosition` bei reinem Methodenwechsel | **umgesetzt** (`main`, PR #56) |
| Neubindung nur neu / Inventarwechsel / expliziter Jahrwechsel (01c unverändert) | **unverändert gültig** |
| AT-01/03/23/24 gezielte Härtung (ohne Kalender-/Komponenten-Scope von 02b) | **gehärtet** (`main`, PR #56) |
| `BL-P4-02` insgesamt | **teilweise** (02a–02e + SPT-008 auf `main`/abgenommen; Rest: Abbinder SPT-013, operative Blockplanung) |

## BL-P4-01c – Wizard-Preisjahrwahl (September 2026)

| Teil | Status |
|------|--------|
| UX-GATE-D Teilfreigabe Wizard-Jahreswahl (PO-PRI-YEAR-1) | **freigegeben / umgesetzt** |
| Pro Position: aktuelles Jahr Default, Folgejahr nur bei Active | **umgesetzt** |
| Rebind nur bei tatsächlichem Jahrwechsel + bewusstem Speichern | **umgesetzt** |
| Historische Pins stabil (auch archiviert / neuere Active) | **umgesetzt** |
| `expected_price_list_id` → HTTP 409 bei Active-Wechsel | **umgesetzt** |
| Budget denselben Jahresvertrag | **umgesetzt** |
| E2E isoliert: `playwright.blp401c.config.ts` (Port 8019) | **umgesetzt** |
| MORE-Produktiv-Workbook-Mapping | **offen** (Lieferdaten/Adapter; macht 01c nicht unvollständig) |
| `BL-P4-01` insgesamt | **erledigt** |

## Preisanlieferung XLSX v1 – Template-Download + Wide-Import (November 2026)

| Teil | Status |
|------|--------|
| Shared Contract `PriceListDeliveryWorkbookContract` (v1) | **umgesetzt** |
| Parser Vier-Spalten-Format (Uhrzeit / Mo–Fr / Sa / So €/1 Sek) | **umgesetzt** |
| Template-Download aktiver klassischer Inventare | **umgesetzt** |
| Preview: Coverage Ist/Soll, bestehende Listen, Draft-Hinweis | **umgesetzt** |
| MORE-Adapter + kanonische Flachdatei unverändert kompatibel | **umgesetzt** |
| Keine Auto-Aktivierung; Jahr nur im Dialog; Sparse ≠ 0 | **umgesetzt** |
| Docs: `docs/readiness/import-templates/preisanlieferung-xlsx-v1.md` | **umgesetzt** |

## BL-P4-01b – Preislisten-Excel-Import (September 2026)

| Teil | Status |
|------|--------|
| UX-GATE-D Teilfreigabe Excel-Import (ohne Auto-Aktivierung) | **freigegeben / umgesetzt** |
| `price_list_imports` + privater Storage + Report JSON | **umgesetzt** |
| PhpSpreadsheet Parser (XLSX/XLS), kanonischer Spaltenvertrag | **umgesetzt** |
| Inventarauflösung Code/Name + dokumentierte Aliase | **umgesetzt** |
| Preview mit Fingerprint, Confirm atomar je Inventar/Jahr | **umgesetzt** |
| Formeln fail-closed + Workbook-Preflight vor Materialisierung | **umgesetzt** |
| Upload temp→Archiv, Confirm-Audit in derselben Transaktion | **umgesetzt** |
| PO-PRI-HOURS-1 sparse Stunden im Import | **umgesetzt** |
| E2E isoliert: `playwright.blp401b.config.ts` (Port 8018) | **umgesetzt** |
| MORE-Produktiv-Workbook-Mapping | **offen** (Beispieldatei; UI bevorzugt Preisanlieferung v1) |
| Wizard-Jahreswahl | **BL-P4-01c** |
| `BL-P4-01` insgesamt | **erledigt** (nach 01c) |

## BL-P4-01a – Preislisten-Admin-Lifecycle (September 2026)

| Teil | Status |
|------|--------|
| UX-GATE-D Teilfreigabe Preislisten-Admin (ohne Excel-Import) | **freigegeben / umgesetzt** |
| `year`, `revision_number`, `lock_version` an `price_lists` | **umgesetzt** |
| Höchstens eine Active je Inventar/Jahr (SQLite Partial-Index, MySQL Generated Columns) | **umgesetzt** |
| Draft anlegen, kopieren, Basispreise, Activate/Archive | **umgesetzt** |
| Jahresdefault = aktive Liste des aktuellen Kalenderjahres (Europe/Berlin) | **umgesetzt** |
| Budget-Fingerprint inkl. `price_list_id` + Jahr + Version | **umgesetzt** |
| Historische Preislisten-IDs und Versionsstrings unverändert | **umgesetzt** |
| **PO-PRI-HOURS-1** buchbare Stunden je Tagesgruppe unabhängig | **umgesetzt** |
| E2E isoliert: `playwright.blp401a.config.ts` (Port 8017) | **umgesetzt** |
| Excel-Import | **BL-P4-01b** |
| Wizard-Jahreswahl | **BL-P4-01c** |
| `BL-P4-01` insgesamt | **erledigt** (nach 01c) |

## BL-P2-01a – Inventory Admin Lifecycle (September 2026)

| Teil | Status |
|------|--------|
| UX-GATE-D Teilfreigabe Inventar-Admin-Lifecycle | **freigegeben / umgesetzt** |
| Hub-Karte Inventare / Kombis | **umgesetzt** |
| Liste, Detail, Anlegen, Metadaten, Sortierung | **umgesetzt** |
| Aktivieren/Deaktivieren ohne Hard Delete | **umgesetzt** |
| Impact-Preview (Calc/Dispo/Preislisten/Regeln) | **umgesetzt** |
| `lock_version` + HTTP 409 | **umgesetzt** |
| Audit `inventory.created/updated/deactivated/reactivated` | **umgesetzt** |
| Historischer Freeze `calculation_positions.inventory_name/code` | **umgesetzt** |
| E2E isoliert: `playwright.blp201a.config.ts` (Port 8016); Hauptsuite `testIgnore` | **umgesetzt** |
| Kombi-Mitgliedschaften (`BL-P2-01b`) | **entfallen** (PO-BL-P2-01-KOMBI; kein V1-Slice) |
| `BL-P2-01` insgesamt | **erledigt** |
| Preislisten-Admin / Kombinationstabellen / 14-Inventar-Seeder | **nicht in diesem Slice** |

## DF-3-RULE-C – Administrativer Regel-Editor (September 2026)

| Teil | Status |
|------|--------|
| Desired-State Preview/Apply auf Draft-`field_rules` | **umgesetzt** |
| `FieldSet.lock_version` + atomarer Replace + No-op | **umgesetzt** |
| RULE-A-V1-Vertrag unverändert (keine neuen Ops) | **umgesetzt** |
| System-Seed-Schutz `system_calculation_core` (content-basiert) | **umgesetzt** |
| Sort serverseitig; UI Nach oben/unten; lokales Duplizieren | **umgesetzt** |
| Admin-UI auf Feldset-Versionsseite | **umgesetzt** |
| Audit `field_set.rules_replaced` | **umgesetzt** |
| Keine Migration; Snapshots unverändert | **umgesetzt** |
| Preview-Basis aus Membership-`visible`/`required_override` | **umgesetzt** |
| Calc-Origin `action_target_readonly` im Admin-Kernkontext | **umgesetzt** |
| Editierbare Header-/Positions-Beispielwerte in der UI | **umgesetzt** |
| Freier-Draft-E2E inkl. CRUD/Duplikat/Read-only Active | **umgesetzt** |
| SystemFieldSetting (ADV-002) | **außerhalb DF-3** |

**PO-Festlegungen:** Desired-State; Seed nur in `system_calculation_core` via
`SEED_RULE_DEDUPE_SHA256`; leere Regeln nur freie Sets; require+unsichtbar
erlaubt mit Warnung; eine Beispielposition in Preview.

## DF-3-RULE-B – Runtime Visible/Required (September 2026)

| Teil | Status |
|------|--------|
| Gemeinsame Client-Auswertung (`snapshot-field-runtime.ts`) | **umgesetzt** |
| Calc-/Dispo-UI Effective Visible/Required | **umgesetzt** |
| Keep-on-missing (Calc Text/Period/Boolean + Choice) | **umgesetzt** |
| DYN-005 Writer/Submit/Create/Partial-Choice | **umgesetzt** |
| Schema-Props inkl. basis `visible=false`, `action_target_readonly` | **umgesetzt** |
| Kontexttreue Positions-Rules (kein Merge für Runtime) | **umgesetzt** |
| Regel-Editor (RULE-C) | **umgesetzt** |
| SystemFieldSetting (ADV-002) | **außerhalb DF-3** |

**PO-Festlegungen:** Pending-Wert bei Unsichtbarwerden persistieren (Option A);
fehlender Payload-Key = Keep; Calc-Draft ohne neue statische Required-Sperre;
Dispo-Partial ohne neue rule-required-Sperre; volle Pflicht nur Create/Copy/Sync/Submit.

## DF-3-RULE-A – Regelvertrag / Evaluatoren (September 2026)

| Teil | Status |
|------|--------|
| `FieldRuleContract` Allowlist + flaches all/any + Typmatrix | **umgesetzt** |
| Cross-Scope (Header↔Position), Position→Header block | **umgesetzt** |
| `set_visible` / `require_field` + DYN-005 Contract | **umgesetzt** |
| Calc-Origin via Provenance (`action_target_readonly`); exakte Seed-Ausnahme | **umgesetzt** |
| Selbstreferenz-`set_visible` block; `require_field` Selbstreferenz erlaubt | **umgesetzt** |
| Dedupe-Kanon (Seed-Hash stabil) | **umgesetzt** |
| Integrity + Preview/Activate/Freeze/Merge fail-closed am Contract | **umgesetzt** |
| TS-Parity fail-closed + Legacy-Seed-Adapter | **umgesetzt** |
| Calc-/Dispo-UI-Verdrahtung inkl. DYN-005 für statisch required (RULE-B) | **umgesetzt (RULE-B)** |
| Regel-Editor (RULE-C) | **umgesetzt** |
| SystemFieldSetting (ADV-002) | **außerhalb DF-3** |

**RULE-A-/RULE-B-Grenze:** RULE-A liefert Vertrag und Effective-State. `validate()`
prüft nur regelbasiertes Required; statisches Required bleibt in Writern mit
Effective Visible (RULE-B/DYN-005). Partial-Save unverändert außer DYN-005.

## DF-3-REST-C3 – Dispo Choice-UI (September 2026)


Sichtbare Select-/Multi-Select-Felder im Dispoauftrag (Header und Positionen)
gegen eingefrorenes `options_json`, inkl. Calc-Origin-Provenance. Positions-
Schema je Dispoposition (kein First-wins über Effektiv-Snapshots).

| Teil | Status |
|------|--------|
| `position_field_schemas` je Position | **umgesetzt** |
| Native Select/Multi Header+Position | **umgesetzt** |
| Touched-only Partial-Save | **umgesetzt** |
| Calc-Origin read-only + Provenance | **umgesetzt** |
| REST-C E2E Port 8014 erweitert | **umgesetzt** |
| Regelmatrix / Regel-Editor | **umgesetzt (RULE-C)** |

## DF-3-REST-C2 – Calc Choice-UI (September 2026)

Sichtbare Select-/Multi-Select-Felder im Kalkulationswizard (Header und
Positionen) ausschließlich gegen Freeze-`options_json` und gespeicherte
C1-Werte. Keine Live-Options.

| Kriterium | Status |
|---|---|
| Header-/Positions-Select (Radix) inkl. „Keine Auswahl“ | **umgesetzt** |
| Multi als zugängliche Checkbox-Liste + lokale Suche | **umgesetzt** |
| Historisch inactive anzeigen / ersetzen bzw. entfernen | **umgesetzt** |
| Required-Markierung ohne Draft-Block; Visible erhält State | **umgesetzt** |
| Partial Save: fehlender Key = Keep; `null`/`[]` = bewusst leer | **umgesetzt** |
| Vitest + Featuretests Props/Payload | **umgesetzt** |
| Playwright isoliert Port 8014 (`playwright.df3restc.config.ts`) | **umgesetzt** |
| CI: isolierte REST-B- und REST-C-Suites in `tests.yml` | **umgesetzt** |
| Dispo-Choice-UI (C3) | **umgesetzt (C3)** |
| Regel-Editor / volle Regelmatrix | **umgesetzt (RULE-C)** |

## DF-3-REST-C1 – Choice-Wertmodell / Persistenz (September 2026)

Serverseitige Select-/Multi-Select-Runtime. **Auf `main` gemergt (PR #40).**

| Kriterium | Status |
|---|---|
| `value_json` an vier Wertetabellen (additiv, nullable) | **umgesetzt** |
| `ChoiceFieldValueContract` (Normalize, historisch inactive, XOR) | **umgesetzt** |
| Calc/Dispo Persistenz, Export, Copy, Completeness | **umgesetzt** |
| Schema-Props inkl. `options_json` | **umgesetzt** |
| Sichtbare Calc-UI (C2) | **umgesetzt (C2)** |
| Sichtbare Dispo-UI (C3) | **umgesetzt (C3)** |
| Regel-Editor / volle Regelmatrix | **umgesetzt (RULE-C)** |

Leer-/XOR-Vertrag: Select leer = `null`; Multi leer = `[]`; Choice nur in
`value_json`; skalare Kanäle bei Choice genullt (App-Layer; kein DB-CHECK wegen
SQLite/MySQL-Symmetrie). Spaltentyp Laravel `json()` (MySQL `json`, MariaDB
wie bestehende `options_json` oft `longtext` ohne JSON-Validierungs-CHECK).
Historisch inaktive Keys nur gegen DB-Vorzustand. Required: Calc-Draft wie Text
ohne statisches required; Pflicht bei Dispo-Create und Dispo-Submit/Partial-Gates.
Freeze/`options_json` einzige Optionsquelle. Dispo-Create sperrt die
Kalkulationszeile vor Value-Copy und serialisiert damit gegen parallele
Calc-Updates (kein gemischter Calc-Zustand im neu erstellten Auftrag).

## DF-3-REST-B – Options-Admin-UI (September 2026)

Admin-UI für versionierte Auswahloptionen eigener `select`/`multi_select`-
Felddefinitionen. Desired-State Preview/Apply ausschließlich über
`FieldDefinitionOptionsWriter` / `FieldDefinitionOptionContract`. Minimale
read-only Preview-DTO-Erweiterung am Writer. Keine Migration. Keine Runtime.
**Vollständig umgesetzt und in PR #39 geprüft.**

| Kriterium | Status |
|---|---|
| Choice-Typen anlegen/ändern (vor Nutzung) | **umgesetzt (PR #39)** |
| Options-Sektion auf Definitions-Detail | **umgesetzt (PR #39)** |
| Preview/Apply + 409/422 DE + No-op | **umgesetzt (PR #39)** |
| Select-/Multi-Select-Runtime (`value_json`) | **C1–C3 umgesetzt (Calc- und Dispo-UI)** |
| Regel-Editor / volle Regelmatrix | **umgesetzt (RULE-C)** |

## DF-3-REST-A – Options-Fundament (September 2026)

Versioniertes Optionsmodell an `FieldDefinitionRevision`, Enum `select` /
`multi_select`, atomarer Desired-State-Writer, additives Gen3-Freeze
(`options_json`), Integrity fail-closed. Keine Admin-/Runtime-UI in diesem
Slice. **Auf `main` gemergt (PR #38).**

| Kriterium | Status |
|---|---|
| `FieldType` select / multi_select | **umgesetzt** |
| Relationale Optionszeilen pro Revision | **umgesetzt** |
| Desired-State-Writer inkl. No-op / Deaktivierung statt Delete | **umgesetzt** |
| Gen3 additives Options-Freeze + Fingerprint | **umgesetzt** |
| Options-Admin-UI | **umgesetzt in PR #39 (REST-B)** |
| Calc-Dispo-Runtime | **C1–C3 umgesetzt (Calc- und Dispo-Choice-UI)** |
| Regel-Editor / volle Regelmatrix | **umgesetzt (RULE-C)** |


## ADV-001c4b – Sichtbare Wizard-Methodenauswahl (September 2026)

Sichtbare Berechnungsmethoden im Kalkulationswizard über die c4a-Props
`calculation_method_options` sowie Freeze-Read-Felder. Allgemeiner Medienfilter
ohne `code === spot_classic`-Hardcode (aktiv + buchbar + Inventarregel).
0-/1-/n-Optionen-UX; historische eingefrorene Methoden mit Hinweis, ohne
automatischen Wechsel. Medienwechsel setzt Methode zurück; reiner Inventarwechsel
erhält Key. Moderner Wizard sendet `calculation_method_key` (kein konkurrierendes
`spot_method`). Budget bleibt average ohne Auswahl. Keine Migration, keine neue
Engine, `calendar`/`fixed_price` weiter planned. Mehrmethoden-UX in Vitest mit
synthetischen Props; isolierte Playwright-Suite `playwright.adv001c4b.config.ts`.
**Auf `main` gemergt (PR #37).**

| Kriterium | Status |
|---|---|
| Sichtbare Wizard-Methodenauswahl | **umgesetzt (c4b)** |
| Medienfilter ohne Spot-Classic-Code-Hardcode | **umgesetzt** |
| Historische Methodendarstellung ohne Auto-Wechsel | **umgesetzt** |
| Budget ohne Methodenauswahl | **unverändert average** |
| Neue Engine / Registry-Mutation | **nicht** |

## ADV-001c4a – Methodenoptions-Resolver und Freeze-Edit-Semantik (September 2026)

Serverseitige Auflösung auswählbarer Berechnungsmethoden über
`AdvertisingMediumCalculationMethodOptionsResolver` (Selectability ausschließlich
über `AdvertisingMediumLiveBookability`). Request-Feld `calculation_method_key`
presence-aware; `spot_method` als Legacy-Alias (Konflikt → 422). Freeze bytegenau
bei unverändertem Medium+Key inkl. reinem Inventarwechsel; Re-Freeze nur bei neuer
Position, Mediumwechsel oder tatsächlichem Methodenwechsel. Wizard-Props additiv
mit `calculation_method_options` und Freeze-Read-Feldern; sichtbare Methoden-UX
in **c4b**. Budget bleibt average/v1. Keine Migration.

| Kriterium | Status |
|---|---|
| MethodOptionsResolver + Wizard-Props | umgesetzt |
| Request-/Legacy-Alias + presence-aware Semantik | umgesetzt |
| Freeze-Edit-Matrix inkl. Inventar-only | umgesetzt |
| Sichtbare Wizard-Methodenauswahl | **umgesetzt (c4b)** |

## ADV-001c3c – Medium-Overrides / Mode / Medium-Default (September 2026)

Atomare Verwaltung von `calculation_method_mode` (inherit/override), gespeicherten
Medium-Methodenzuordnungen und Medium-Default als Desired State (Preview + Apply).
Bei inherit bleibt nur die Kategorie wirksam; gespeicherte Overrides bleiben
erhalten und unwirksam. Bei override kein Fallback auf die Kategorie.
Kein Hard Delete; fehlende Payload-Zeilen deaktivieren Assignments.
`engine_profile_key` nie aus Admin; neu `null`, bestehende unverändert.
Override-Default nur Released+Profil+aktive Zuordnung; gespeicherter Default bei
inherit nur Mitgliedschaftspflicht. Bestandsschutz bisher buchbarer Medien via
`AdvertisingMediumLiveBookability` mit `MediumMethodCatalogSnapshot`.
Lock: Medium → Kategorie → Methoden ASC → Cat-Assignments ASC → Med-Assignments ASC.
c3b1: aktive gespeicherte Medium-Assignments blockieren Methodendeaktivierung
auch bei inherit. No-op ohne Mutation/Audit. Keine Migration. c4a/c4b umgesetzt.

| Kriterium | Status |
|---|---|
| Preview/Apply Desired State + Mode + Fingerprint/`lock_version` | umgesetzt |
| inherit/override Semantik (gespeichert vs. wirksam) | umgesetzt |
| Default-/Profilvertrag + Bookability-Schutz | umgesetzt |
| Werbemittel-Detail Methodenabschnitt | umgesetzt |
| Positions-Methodenwahl (Backend c4a / UX c4b) | **c4a/c4b umgesetzt** |

## ADV-001c3b2 – Kategorie-Desired-State / Default (September 2026)

Atomare Verwaltung der Kategorie-Methodenzuordnungen und des Kategorie-Defaults
als Desired State (Preview + Apply). Kein Hard Delete; fehlende Payload-Zeilen
deaktivieren vorhandene Assignments. `engine_profile_key` nie aus Admin;
neue Zeilen `null`, bestehende Werte unverändert. Strenger Default-Vertrag
(Released + Profil + aktive Zuordnung). Bestandsschutz bisher buchbarer
Inherit-Medien via `AdvertisingMediumLiveBookability`-Simulation
(`CategoryMethodCatalogSnapshot`). Lock: Kategorie → Methoden ID ASC →
Kategorie-Assignments ID ASC. Identischer State = No-op ohne Mutation/Audit.
Keine Migration. c3c/c4a/c4b umgesetzt.

| Kriterium | Status |
|---|---|
| Preview/Apply Desired State + Fingerprint/`lock_version` | umgesetzt |
| Default-Vertrag Released/ausführbar | umgesetzt |
| Bookability-Simulation + Inherit-Schutz | umgesetzt |
| No-op ohne Versionssprung/Audit | umgesetzt |
| Kategorie-Detail UI Methodenabschnitt | umgesetzt |
| Medium-Overrides / Mode | **c3c** |
| Positions-Methodenwahl (Backend c4a / UX c4b) | **c4a/c4b umgesetzt** |

## ADV-001c3b1 – Methodenstammdaten und Lifecycle (September 2026)

Systemdefinierte Berechnungsmethoden im Katalog-Admin. Keys unveränderlich;
kein Create/Delete. Metadaten: Name, Hilfetext, Sortierung. `is_active` nur über
Preview/Deaktivieren/Reaktivieren. Deaktivierung blockiert bei aktiven
Kategorie- oder Mediumzuordnungen (kein Force, keine Kaskade). Registry-Paare
read-only (0..n Profile je Methode). Keine `engine_profile_key`-Ableitung.
Assignment-Aktivierung: Method-Lock + Aktivitätsprüfung
(`CalculationMethodAssignmentActivationGuard`). Keine Migration.

| Kriterium | Status |
|---|---|
| Hub-Kachel + Index/Detail | umgesetzt |
| Metadaten-PUT ohne is_active/key/Profil | umgesetzt |
| Deaktivierung nur ohne aktive Assignments | umgesetzt |
| Preview/Fingerprint/lock_version/Audit | umgesetzt |
| Registry-Paare deterministisch read-only | umgesetzt |
| Kategorie-Desired-State / Default | **c3b2** |
| Medium-Overrides / Mode | **c3c** |
| Positions-Methodenwahl (Backend c4a / UX c4b) | **c4a/c4b umgesetzt** |

## ADV-001c3a – Engine-unabhängige Medienpflege (September 2026)

Neue Werbemittel erhalten `kind=null`. Legacy-`kind` ist kein Adminfeld und
bleibt bei Spot Classic unverändert. Katalogaktivität und technische
Buchbarkeit für neue Kalkulationen sind getrennt. Zentrale Auswertung über
`AdvertisingMediumLiveBookability` (gleicher Vertrag für Admin-Status,
Wizard-Props und Live-Pfad im FreezeResolver/CatalogResolver). Wizard lässt
für neue Positionen nur `is_bookable_for_new_positions=true` zu. Keine
Methodenkarte; Methoden-Admin folgt in c3b/c3c; Positionsauswahl in c4.

| Kriterium | Status |
|---|---|
| Create mit `kind=null`, `kind` prohibited | umgesetzt |
| Null-kind Update/Category/Deakt./Reakt. | umgesetzt |
| Legacy Compatibility nur bei gesetztem kind | umgesetzt |
| Admin-Status Katalog vs. Buchbarkeit | umgesetzt |
| Zentrale Live-Buchbarkeit + Wizard-Filter | umgesetzt |
| Methoden-Admin / Defaults / Overrides | **c3b1/c3b2/c3c** |
| Positions-Methodenwahl (Backend c4a / UX c4b) | **c4a/c4b umgesetzt** |

## ADV-001c2 – Dual-Read/Write + Positions-Freeze (September 2026)

Vierteiliger Freeze-Vertrag an `calculation_positions` und
`dispo_order_positions`: `engine_profile_key`, `calculation_method_key`,
`calculation_method_name`, `algorithm_version` (alle vier gesetzt oder alle
`NULL`; partiell = fail-closed). Dual-Write schreibt Legacy (`kind`,
`spot_method`) und Freeze gemeinsam. Zentrale Auflösung über
`CalculationMethodFreezeResolver`. Legacy-Fallback nur
`spot_classic`/`average` → `spot_classic/average/Durchschnitt/v1`. Historische
unveränderte Positionen nutzen den Freeze (nicht Live-Default/Registry/Kind).
`advertising_media.kind` nullable; Mutation/Reaktivierung bei `kind=NULL` mit
deutschem 422 blockiert. Spot-Kategorie erhält Zuordnungen average/calendar/
fixed_price (`engine_profile_key=spot_classic`), Default `average`; Medien
bleiben `inherit`. Keine neue Engine; Gen-3-Snapshots unverändert.

| Kriterium | Status |
|---|---|
| Positions-Freeze-Spalten + Backfill Spot-Classic-Average | umgesetzt |
| Spot-Kategorie-Methodenzuordnungen + Default average | umgesetzt |
| Dual-Read/Write Kalkulation + Dispo-Übernahme | umgesetzt |
| `CalculationMethodFreezeResolver` + Registry-Anbindung | umgesetzt |
| Historische Stabilität (unveränderte Kombination) | umgesetzt |
| `advertising_media.kind` nullable + Null-Guards (bis c3a) | umgesetzt / **c3a ersetzt Guards** |
| Katalog-/Methoden-Admin | **c3a Medien; c3b/c3c Methoden** |
| Positions-Methodenwahl / Selectability | **c4a/c4b umgesetzt** |
| Legacy-Felder entfernen / Gen-4 | **nicht** |

## ADV-001c1 – CALC-KIND-FOUNDATION Schema (September 2026)

Variante B: fachliche Methode ≠ Engine-Profil ≠ Algorithmusversion. Expliziter
Modus `inherit`/`override` am Werbemittel (keine Vererbung über Zeilenanzahl).
Default über nullable FK `default_calculation_method_id` (nicht `is_default`).
`engine_profile_key` technisch geschützt/nullable. Code-Registry
`EngineProfileRegistry` mit Dispatch-Vertrag
`(engine_profile_key, calculation_method_key, algorithm_version)`.

| Kriterium | Status |
|---|---|
| Tabelle `calculation_methods` + literaler Seed (5 Keys) | umgesetzt |
| Zuordnungstabellen Kat/Medium, Unique (Ziel, Methode) | umgesetzt |
| `calculation_method_mode` + Default-FKs | umgesetzt |
| `EngineProfileRegistry` (spot_classic/average/v1 released) | umgesetzt |
| Runtime CatalogResolver/Writer Dual-R/W + Freeze | **c2** |
| Katalog-/Methoden-Admin, Default-Mitgliedschaft Writer | **Slice 3** |
| Positions-Methodenwahl / Selectability | **c4a/c4b umgesetzt** |
| Systemfelder / Kern-Feldsets / ADV-002 | **unverändert / offen** |

## ADV-001b – Katalog-Admin (September 2026)

Inertia-Admin unter UX-GATE-D Teilfreigabe (PO-ADV001b-1). **Kein** Hard Delete.
**Keine** neuen `CalculationKind`-Fälle. Systemfelder/Kern-Feldsets unverändert.

| Kriterium | Status |
|---|---|
| Migration `lock_version` (Kat/Medium) + `advertising_media.sort` | umgesetzt |
| Admin-CRUD Oberkategorien: anlegen, Name/Sort, Deakt./Reakt. | umgesetzt |
| Admin-CRUD Werbemittel: anlegen, Metadaten, Kategoriewechsel, Deakt./Reakt. | umgesetzt |
| Key/Code nach Save unveränderlich (PO-ADV001b-2) | umgesetzt |
| Kategorie-Deaktivierung blockiert bei aktiven Medien (PO-ADV001b-3) | umgesetzt |
| Assignments bleiben lesbar; Wiederwirkungs-Warnung (PO-ADV001b-4) | umgesetzt |
| Kategoriewechsel mit Impact-Fingerprint/`lock_version` (PO-ADV001b-5) | umgesetzt |
| `spot_classic` nur Kategorie `spots` (PO-ADV001b-8) | umgesetzt |
| Impact-Preview ohne zweite Snapshot-/Assignment-Auflösung | umgesetzt |
| Lifecycle-Locking + MySQL C-RACE-01..04 (Kat-Serialisierung, Cross-Coordinator) | umgesetzt |
| Audit Alt/Neu via `AuditLogger` | umgesetzt |
| E2E isoliert: `playwright.adv001b.config.ts` (Port 8007) | umgesetzt |
| Inventar-/Preislisten-Admin | **weiterhin gesperrt** |
| Optionen / Regel-Editor / ADV-002 | Optionen+Regeln umgesetzt; ADV-002 **nicht** |

## DF-3.3b – Assignment-Admin-UI (September 2026)

Inertia-Admin unter Dyn-Feld-Teilfreigabe (PO-33b-2). **Kein** Abschluss von DF-3.

| Kriterium | Status |
|---|---|
| Hub-Link Assignments + Index/Create/Show | umgesetzt |
| Anlegen inaktiv; Bearbeiten nur inaktiv; Activate/Deactivate | umgesetzt |
| Kontext- und Aktivierungsvorschau mit Herkunft/Konflikten | umgesetzt (Server-Preview a1) |
| Fingerprint/`lock_version`/409 in der UI | umgesetzt |
| PO-33b-1: aktive Kat/Medien nur read-only auswählbar | umgesetzt |
| Historische/deaktivierte Ziele weiterhin lesbar | umgesetzt |
| E2E isoliert: `playwright.df33b.config.ts` (Port 8006) | umgesetzt |
| Snapshot-/Runtime-Verträge | **unverändert** |
| Katalog-Admin Oberkategorien/Werbemittel | **umgesetzt** (ADV-001b) |
| Optionen / Regel-Editor | **umgesetzt** (REST-B / RULE-C) |

## DF-3.3a2β – Contextual Freeze / VER-003 (September 2026, `main`)

PR #25 / `100c79a` (Feature-HEAD `81d75b7`). Generation 3 auf `main`.

| Kriterium | Status |
|---|---|
| `format_version = 3` (`FORMAT_VERSION_CONTEXTUAL_FREEZE`) | umgesetzt |
| Basis = Header (Core→global); Effektiv = Position (Core→global→Kat→Medium) | umgesetzt |
| `parent_configuration_snapshot_id` + sechs Kontextspalten (FK `restrictOnDelete`) | umgesetzt |
| `effective_configuration_snapshot_id` nullable Unique je Positionstabelle | umgesetzt |
| Cross-Table-Ownership + Source↔Owner fail-closed | umgesetzt |
| Calc→Dispo übernimmt historischen Calc-Effektiv-Kontext | umgesetzt |
| Remap nur per `field_definition_id`; PO-32b-1 | umgesetzt |
| Historische Dispo-Origin behält Calc-Effektiv nach Owner-Wegfall (Hotfix) | **umgesetzt** (PR #57 / `main`) |
| E2E isoliert: `playwright.df33a2b.config.ts` (Port 8005) | umgesetzt |
| Assignment-Admin-UI | umgesetzt in DF-3.3b |

### Snapshot-Generationen (Matrix)

| Generation | `format_version` | Quellen | Entsteht bei |
|---|---|---|---|
| Generation 1 (Legacy) | `FORMAT_VERSION_LEGACY` | nur Kern-Feldset, kein Quellengraph | Altbestand, Legacy-Backfill, `materializeFromActiveSet()` |
| Generation 2 (α) | `FORMAT_VERSION_GLOBAL_FREEZE` | Core + globale Assignments (+ Calc-Origin bei Dispo) | Altbestand Gen2; produktiver Create seit β → Gen3 |
| Generation 3 (β) | `FORMAT_VERSION_CONTEXTUAL_FREEZE` | Basis Header + Universum; Effektiv Position inkl. Kat/Medium | neue Kalkulation/Dispo, Revision (Klon) |

Lesepfade sind fail-closed: unbekannte `format_version` wird abgewiesen, statt
still auf einen Default zurückzufallen. Bestehende Generation-1/2-Snapshots werden
**nicht** migriert und beim Update unverändert weitergeführt.

## DF-3.3a2α – Globaler Snapshot-Freeze (September 2026, `main`)

PR #24 / `8edcbd7`. Generation 2 bleibt unverändert; neue Vorgänge frieren seit
β als Generation 3 ein.

| Kriterium | Status |
|---|---|
| `configuration_snapshots.format_version` NOT NULL + `schema_fingerprint` | umgesetzt |
| Quellengraph `configuration_snapshot_sources` (+ `_source_fields`, `_source_rules`) | umgesetzt |
| Property-Provenance je Snapshot-Definition | umgesetzt |
| Freeze Gen2: Core + aktive globale Assignments | umgesetzt (Bestand) |
| Kategorie-/Werbemittel-Assignments in der Runtime | in DF-3.3a2β |
| VER-003 Positions-Effektiv-Snapshot | in DF-3.3a2β |
| Assignment-Admin-UI | in DF-3.3b |

## DF-3.3a1 – Field-Set-Assignments (September 2026, `main`)

| Kriterium | Status |
|---|---|
| Tabelle `field_set_assignments` + Model/Factory/XOR/`target_identity`-Unique | umgesetzt |
| CRUD inaktiv anlegen / Metadaten / Deaktivieren / Activate mit Fingerprint | umgesetzt |
| Deterministischer Resolver (Core→global→Kat→Medium) | umgesetzt |
| Kontext-Preview JSON-API unter `access-administration` | umgesetzt |
| Audit + `lock_version` + 409 | umgesetzt |
| SQLite + MySQL Migration-/Unique-/Restrict-Tests | umgesetzt |
| Produktive Runtime-Wirkung freier Sets | global ab DF-3.3a2α; Kat/Medium ab DF-3.3a2β |
| VER-002 Quellengraph | in DF-3.3a2α umgesetzt |
| VER-003 Positions-Effektiv | in DF-3.3a2β umgesetzt |
| Assignment-Admin-UI | in DF-3.3b umgesetzt |

## DF-3.3-fs – Freie Feldsets (September 2026)

| Kriterium | Status |
|---|---|
| `field_sets.is_system` / `applies_to` / `is_assignable` + Core-Backfill fail-closed | umgesetzt |
| Freies Feldset atomar anlegen (leerer Draft v1) | umgesetzt |
| Key-Lifecycle analog Felddefinitionen (`system_` reserviert, nach Save immutable) | umgesetzt |
| Membership/`applies_to`-Guards inkl. `both` mischt Calc/Dispo/both | umgesetzt |
| Activate: leer abgelehnt; erste Activate setzt `is_assignable`; spätere respektiert Deakt. | umgesetzt |
| Deaktivieren / explizites Reaktivieren; keine physische Löschung | umgesetzt |
| **DF-3.3-fs-HF1:** Deaktivierung bei aktiven Assignments blockiert (keine Kaskade; Runtime fail-closed) | umgesetzt |
| Kern-Feldsets geschützt, dauerhaft nicht assignierbar | umgesetzt |
| Admin-Liste/Create/Detail/Editor/Vorschau; Runtime-Hinweis | umgesetzt |
| E2E isoliert: `playwright.df33fs.config.ts` | umgesetzt |
| Assignments / Merge / Preview | umgesetzt (DF-3.3a1); Runtime global ab DF-3.3a2α |

## Bestätigte Folgeplanung (noch nicht implementiert)

- ADV-001 Rest: Kategorie-Defaults
- Inventar-/Preislisten-/Kombinations-Admin
- ADV-002 / SystemFieldSetting

## ADV-001a – Oberkategorie-Datenbasis (September 2026)

| Kriterium | Status |
|---|---|
| Tabelle `advertising_categories` (key, name, is_active, sort) | umgesetzt |
| Sechs kanonische Keys laut Initialdaten | umgesetzt |
| `advertising_media.category_id` NOT NULL, `restrictOnDelete` | umgesetzt |
| Explizite Bestands-Map, fail-closed ohne Default | umgesetzt |
| Models/Relations/Factories/Tests | umgesetzt |
| Katalog-Admin-UI | **umgesetzt** (ADV-001b) |
| Kategorie-Defaults | **nicht** (spätere Slices) |

## DF-3.2b – Custom Position-Textfelder (September 2026)

| Kriterium | Status |
|---|---|
| Custom-Definitionen `short_text` / `long_text`, Scope `position` (stabil; vor Nutzung editierbar) | umgesetzt |
| `applies_to` calculation / dispo_order / both (wie DF-3.2a) | umgesetzt |
| Pflicht-Vollständigkeit nur bei Dispo-Create/Revision aus Calc (PO-32b-1) | umgesetzt |
| Identity Calc: `id`/`client_key`; Dispo-Position: `calculation_position_id` | umgesetzt |
| Provenance Calc-Origin über Source-Snapshot (kein neues Flag) | umgesetzt |
| Atomarer Partial-Save nativer Positions-Customs (PO-32b-2) | umgesetzt |
| E2E isoliert: `playwright.df32b.config.ts` (eigene DB/Port) | umgesetzt |
| Assignments / Optionen / Regel-Editor | Assignments DF-3.3b; Optionen REST-B; Regeln RULE-C |

## DF-3.2a – Custom Header-Textfelder (September 2026)

| Kriterium | Status |
|---|---|
| Custom-Definitionen `short_text` / `long_text`, Scope `header` (stabil; vor Nutzung editierbar) | umgesetzt |
| `applies_to` calculation / dispo_order / both; Key aus Label (editierbar vor Save) | umgesetzt |
| `max_length` bis 255 bzw. 20000 (`MEDIUMTEXT` / Dispo-String) | umgesetzt |
| Admin: Index System vs. Eigene, Anlegen, Show (strukturell inkl. Bereich/Revision/Lifecycle) | umgesetzt |
| Feldset-Draft: Custom-Membership hinzufügen/entfernen; Position abgelehnt | umgesetzt (Position in DF-3.2b) |
| Runtime: Wizard „Weitere Angaben“, Dispo editierbar + Calc-origin read-only | umgesetzt |
| DF-3.2b Position-Custom-Felder | **umgesetzt** (auf `main`) |
| Assignments / Optionen / Regel-Editor | Assignments DF-3.3b; Optionen REST-B; Regeln RULE-C |

## DF-3.1 – Admin Systemfelder / Kern-Feldsets (September 2026)

| Kriterium | Status |
|---|---|
| UX-GATE-D Teilfreigabe „Administration dynamischer Felder“ | freigegeben |
| Revision geschützter Systemfelder (Label/Hilfe/Gruppe/Sort/reportable) | umgesetzt |
| Draft/Activate/Copy-as-template für zwei Kern-Feldsets | umgesetzt |
| Statische Vorschau mit Beispielwerten; Regeln nur lesbar | umgesetzt |
| Audit + `lock_version` + AT-14 (Historie unverändert) | umgesetzt |
| Custom Fields / Optionen / Assignments / Regel-Editor | teilweise später (Custom DF-3.2a/b; Assignments DF-3.3b) |

## DF-2 – Dispo-Config-Snapshot und Hinweise (September 2026)

| Kriterium | Status |
|---|---|
| Compose-Snapshot aus Calc-Snapshot + `system_dispo_order_core` | umgesetzt |
| `source_configuration_snapshot_id` (Herkunft, kein Laufzeit-Fallback) | umgesetzt |
| Felder `billing_special_features`, `disposition_notes` (Draft editierbar) | umgesetzt |
| Calc-origin `campaign_period` / `period_open` / `position_flight_period` read-only | umgesetzt |
| Revision: Texte aus Vorgänger (PO-DF2-1), Calc-Werte frisch | umgesetzt |
| Legacy-Backfill ohne erfundene Dyn-Werte | umgesetzt |
| Draft-Sync fehlender Calc-Dyn-Werte | umgesetzt |
| Admin-UI / Custom Fields | **nicht** in DF-2 |

### Verbindliche PO-Entscheidungen

- **PO-A1:** unverändert (Kalkulation).
- **PO-B2:** Hinweise nur im Dispo-Entwurf.
- **PO-DF2-1:** Nachfolge-Draft kopiert beide Texte per Schlüssel aus dem
  abgelehnten Vorgänger; neuer Snapshot; Vorgänger unverändert.
- **PO-DF3.1:** UX-GATE-D Dyn-Feld-Admin; Vorschau statisch mit Beispielwerten;
  Regeln in DF-3.1 nur lesbar.
- **PO-32b-1…4:** siehe Entscheidungslog (Pflicht erst Dispo-Create; Partial-Save;
  Snapshot-Provenance; both wie 3.2a).
- **PO-33b-1:** In DF-3.3b nur bestehende aktive Oberkategorien/Werbemittel als
  Assignment-Ziele auswählen; Katalog-Admin war verbindlicher Folgeslice → ADV-001b.
- **PO-33b-2:** Assignment-Admin-UI gehört zur Teilfreigabe „Administration
  dynamischer Felder“; keine zusätzliche UX-GATE-D-Freigabe für Katalog damals.
- **PO-ADV001b-1…9:** Katalog-Admin UX-GATE-D Teilfreigabe; Key/Code immutable;
  Kategorie-Deakt. ohne aktive Medien; Assignments lesbar mit Wiederwirkungs-Warnung;
  Kategoriewechsel mit Impact-Fingerprint; kein Hard Delete; Medium-`sort`;
  `spot_classic` nur `spots`; Systemfelder/Kern-Feldsets unverändert.

## DF-1 – Dynamische Systemfelder Kalkulation (September 2026)

| Kriterium | Status |
|---|---|
| Systemfelder `campaign_period`, `period_open`, `position_flight_period` | umgesetzt |
| Feldset `system_calculation_core` v1 + aktive Version | umgesetzt |
| Revision über `current_revision_id` / Pin in Set-Version | umgesetzt |
| Unveränderlicher Config-Snapshot bei neuer Kalkulation | umgesetzt |
| Legacy-Backfill: Snapshot + `period_open = true` | umgesetzt |
| Dynamische Kopf-/Positionswerte (eigene Value-Tabellen) | umgesetzt |
| Wizard: Kampagnenzeitraum, Toggle „Zeitraum offen“, Flight-Period | umgesetzt |
| Snapshot-Regel `period_open=false → require position_flight_period` | umgesetzt |
| Admin-Feld-UI / Custom Fields / Dispo-Werte | **nicht** in DF-1 (DF-2+) |

## Bewusst offen nach DF-3-RULE-C

- DF-3 Dyn-Feld-Pfad (REST-A–C3, RULE-A–C) **abgeschlossen**
- Legacy-Felder (`kind`/`spot_method`) entfernen nach Dual-Write-Phase
- ADV-001 Rest: Kategorie-Defaults (Feldsets, Rabatt/AE/Preisdefaults) jenseits Methoden
- ADV-002 / SystemFieldSetting
- übrige UX-GATE-D-Adminmodule (Preislisten, Kombinationstabelle)
- operative Disposition, Material, Kommentare, Status ab `In Bearbeitung`
- weitere Engines (SWF, OA, Social, Events, Barter) als eigene Fachslices
- technische Profil-Provisionierung für Medium-Overrides

## Echte Blocker

| ID | Thema |
|---|---|
| BLK-005 | UX-GATE-C |
| BLK-006 | UX-GATE-D (Rest; Dyn-Feld-Admin, Katalog Kat/Medien, Inventar-Admin-Lifecycle, Preislisten-Lifecycle, Excel-Import und Wizard-Jahreswahl teilfreigegeben; Kombinationstabelle gesperrt; Kombi-Mitgliedschaften entfallen) |
| BLK-001 | Initialkataloge Kapitel 27 |
| BLK-002 | Speedit-Parameter vor Produktiv-Deploy |
