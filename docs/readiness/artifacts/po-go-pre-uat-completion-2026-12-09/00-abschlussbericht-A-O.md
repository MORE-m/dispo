# Abschlussbericht A–O – PO-09 Pre-UAT Completion (09.12.2026)

**Dokument-ID:** `po-go-pre-uat-completion-2026-12-09`  
**main HEAD (Post-Merge):** `6a62e17e`  
**Masterplan:** `1.9.13`  
**Grenzen:** kein Staging-Cutover, kein Deployment, kein CRM-Import, keine Änderung an `dispo_mat_core`, keine Produktionsänderungen.

---

## A. Repository

| | |
|---|---|
| Finaler main-SHA | `6a62e17e` (Merge #311) |
| Vorheriger main | `1192abe` (nach #305) |
| Worktrees | `dispo-main` + Feature-Worktrees `dispo-wt-pre-uat-01…04`, `dispo-wt-pre-uat-02-social/swf`, `dispo-wt-docs-po-08-pre-uat` |
| Masterplan | `docs/roadmap/GO-LIVE-MASTERPLAN.md` → `1.9.13` |

---

## B. PR-Integration

| PR | Feature-HEAD | Feature-CI | Merge-SHA | Status |
|---|---|---|---|---|
| #306 OA Targeting/Dezimalstellen | `e4702ea` | ci/e2e/mysql PASS | `2587488` | MERGED |
| #307 UI-Validation | `99e0e77` | PASS | `f683b7f` | MERGED |
| #308 Dispo/CALC-01 | `d6836f0` | PASS | `67888a9` | MERGED |
| #309 Social Config | `6dbebf3` | PASS (PHPStan `price_list_scope` behoben) | `fd850f4` | MERGED |
| #310 SWF Schedules/Calendar | `848458b` | PASS | `e6e0fe1` | MERGED |
| #311 Clone/Docs | `dab8bf0` | PASS | `6a62e17` | MERGED |

Merge-Reihenfolge eingehalten: 306→311. Post-Merge-CI auf `main` zum Berichtzeitpunkt noch laufend/queued (mehrere HEADs parallel).

CI-Nachzüge vor Merge: #306 TKP-Anzeige `12,50`; #309 Modell `@property`/`fillable` + Migration `price_list_scope` (kein PHPStan-Ignore).

---

## C. SWF

- Calendar Option A (Ø-Sekundenpreis × Anzahl × Länge × Aufschlag) + Referenz **780 EUR** in Feature-Tests.
- Admin `/administration/swf-schedules` (CRUD/Deaktivieren).
- Wizard: Zeitschienen-Auswahl Calendar (`planner-schedule-*`) und Average (`range-schedule-*`); Abweichung kennzeichnen.
- Migrationen: `2026_12_08_160000_swf_schedule_01_*`, `2026_12_09_120100_swf_schedule_02_*`.

---

## D. Social

- Policies required/optional/hidden inkl. Leistungsarten; Admin `/administration/social-addon-policies`.
- Booster-Standardbeträge Admin `/administration/social-booster-betraege`; Vorbefüllung nur nach bewusstem Add (`boosterOpen`).
- `price_list_scope` Migration + Modell konsistent.
- Bestandsschutz / S4: Transfer behält `social_price_lists` ohne D-06-Testzeile; **S4 1.500 EUR lokal BLOCKED** (0 Preiszeilen nach D-06 – produktive Nachlieferung nötig).

---

## E. Kampagnenzeitraum (CALC-01)

- Ableitung aus Positionszeiträumen: `resources/js/lib/calculation-campaign-period.ts` + Wizard `derived-campaign-period*`.
- Dispo-Anzeige: `dispo-order-derived-campaign-period*`.
- Fallback: manueller Positionszeitraum bleibt führend, wenn Ableitung unvollständig.

---

## F. Dispo-Kunde und Mediaberater

- Freitext→CRM: `DispoOrderHeaderUpdateService` / Feature-Tests.
- Standard-Mediaberater = Dispo-Ersteller (`DispoOrderWriter`).
- Zulässige Rollen inkl. ProductManagement in Header-Update.

---

## G. Online Audio

- Targeting add/remove + Preview; Stale-Schutz in `oa-tkp-wizard.ts` (Festpreis final_tkp nicht leerwischen).
- Anzeigevertrag **2 Dezimalstellen** (`12,50`); CI/Vitest/E2E angepasst.
- OA-Aktivierungswiderspruch **S7-PO-04 / D-03 unverändert offen**.

---

## H. Positionsrabatte

- UI-Pfad: `DiscountListEditor` mit `positions.{i}.position_discounts-*` und `order_discounts-*` auf Schritt „3. Konditionen“.
- Browsernachweis Pre-UAT: **UAT-04 PASS** (Add + Prozent befüllbar).
- Freigabegrenzen: unverändert nutzerbezogen (`discount_limit_percent` / Special-Approve).

---

## I. UI

- UI-VALIDATION-01: Totals bei blocked Preview löschen (`use-calculation-preview`) – #307.
- Race-/Reload: UAT-21/22 ohne technischen Crash.
- **UI-STALE-01:** weiterhin **nicht zuverlässig reproduziert**; Diagnose-Empfehlung (SPA-Remount OK), kein Cache-Abschalten.

---

## J. Integrierte Abnahme UAT-01…23

Lauf gegen isolierte MySQL-Kopie `dispo_preuat_uat_20261209` (mysqldump von `dispo_mat_core` + Feature-Migrationen; **kein Schreiben in `dispo_mat_core`**). Harness: `playwright.preuat.config.ts` + `tests/e2e/pre-uat-integrated-01-23.spec.ts`.

Lauf-Ergebnis (7/7 Spec-Gruppen grün): **PASS=21 · FAIL=0 · BLOCKED=2** — siehe [`pre-uat-01-23-matrix.md`](./pre-uat-01-23-matrix.md).

| ID | Ergebnis | Hinweis |
|---|---|---|
| UAT-01 | PASS | Neue Kalkulation ohne 500/QueryException |
| UAT-02 | PASS | Inventarwahl + OA-relevante UI |
| UAT-03 | PASS | Keine 4-Nachkomma-€-Anzeige |
| UAT-04 | PASS | Positions- und Order-Rabatt-UI (beide Add-Hooks) |
| UAT-05…09 | PASS | Social-Admin + Booster-Hooks |
| UAT-10 | BLOCKED | S4 1.500 EUR – keine Social-Preiszeilen lokal nach D-06 |
| UAT-11…14 | PASS | SWF-Admin + Calendar/Average-Hooks |
| UAT-15–16,18–20 | PASS | Dispo-Liste + Feature-Tests Freitext→CRM/Advisor/Rollen |
| UAT-17 | BLOCKED | `derived-campaign-period` erst nach vollständigen Positionszeiträumen sichtbar (Unit-Abdeckung vorhanden) |
| UAT-21…23 | PASS | Reload OK; UI-STALE-01 nicht reproduziert; Bestandsschutz |

Ergänzende Evidenz: Feature-/Vitest-/Pest-CI der PRs #306–#310.

---

## K. Clone-Klassifikation

- Quelle: `dispo_mat_core` (read-only).
- Transfer inkl. u. a. Inventare/Medien/Preise/`social_price_lists`/`social_addon_policies`/`social_booster_price_lists`/`swf_schedules` (letztere erscheinen nach Feature-Migration auf dem Clone).
- Strip: Bewegungsdaten, Snapshots, Standardangebote, CRM bei `--crm=exclude`.
- D-06: Testzeile „Festpreeeis“/1234 EUR entfernt.
- Post-Merge-Clone: `dispo_initial_clone_preuat09b` – Cleanup+Verify **PASS**.

---

## L. Clone-Sicherheitsgates

- Transaktion `START TRANSACTION` … Gates … `COMMIT`; Abort via `SIGNAL`/PREPARE.
- Negativtests `06-negative-integrity-tests.sh --base-clone dispo_initial_clone_preuat09b --crm=exclude`: **PASS=5 FAIL=0**.
- Guards: geschützte DB-Namen, lokaler Host, kein `--force`.

---

## M. Vollständige Clone-Generalprobe (isoliert)

| Schritt | Ergebnis |
|---|---|
| Backup | `fresh-staging-20261208T144440Z.sql` (SHA256 `038a2448…`), Header-DB `spn26jz7_dispo_staging` – **älter als 24 h**, als vorhandene lokale Probe genutzt |
| R1 Restore | `dispo_initial_clone_rehearsal_20261209_1` |
| R3 Transfer | `transfer-20261209T135018Z.sql` Hash `14c35875…` – Apply **PASS**; inventories 14 / media 42; CRM Staging erhalten (3486) bei exclude |
| R4 Postchecks | Zeilenabgleich Clone→Probe OK |
| R6 Rollback | `…_rb` vs. before: Diff **0** |
| R7 Atomarität | Fehler **vor** COMMIT → inventories unverändert (1→1); Append-nach-COMMIT ist ungültiger Test |
| Live-Staging | **unberührt** |

Artefakte: `docs/readiness/artifacts/po-go-pre-uat-completion-2026-12-09/clone-rehearsal/`.

---

## N. Verbleibende Themen

1. **OA-Aktivierungswiderspruch S7-PO-04 / D-03** – bewusst offen.
2. **UI-STALE-01** – nicht reproduziert.
3. **Social-Preislisten / S4 1.500 EUR** – nach D-06 lokal leer; produktive Admin-Datenlieferung.
4. **Feature-Migrationen** (`social_*`, `swf_schedules`) auf Staging erst mit Cutover-/Deploy-GO.
5. **Frisches Staging-Backup ≤24 h** vor operativer Cutover-Generalprobe.
6. Post-Merge-CI `main@6a62e17` bis SUCCESS beobachten.
7. Kein Staging-Cutover ohne neues PO-GO.

---

## O. Genau ein empfohlener nächster PO-Schritt

**PO-Entscheidungspaket Clone-Cutover vorbereiten:** D-01/D-02/D-03 final bestätigen (Empfehlung: Variante A, CRM `exclude`, OA-Risikoakzeptanz D-03) und **frisches Staging-Backup ≤24 h** für die operative Cutover-Generalprobe anfordern – **ohne** Apply auf Live-Staging.

Kleinster nächster Ausführungsschritt nach GO: frisches Backup ziehen → R0–R7 auf neuer Rehearsal-DB wiederholen → erst danach Cutover-GO beantragen.
