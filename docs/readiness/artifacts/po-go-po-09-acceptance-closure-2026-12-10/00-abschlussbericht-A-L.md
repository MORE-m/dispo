# PO-09 Acceptance Closure – Abschlussbericht A–L (10.12.2026)

**STOP nach gezielter Closure + frischer isolierter Clone-Generalprobe.**  
Kein operativer Staging-Cutover, kein Staging-Deployment, kein Live-Apply, kein CRM-Import, keine Änderung an `dispo_mat_core`/Produktion. Closure-PR **ohne Merge** bis gesonderte Freigabe.

## A. Release- und CI-Stand

| Item | Wert |
|---|---|
| Feature-Release (Merge #306–#311) | `6a62e17e3007f98f94204443961c66b927fe06c5` |
| Docs-Release (#312) | `1c3ca832381618a59624c923d6d4ea46dd38afef` |
| Post-Merge-CI #312 Run `48346459240` | **SUCCESS** (`ci`, `e2e-spt008`, `mysql`) |
| Masterplan vor Closure | 1.9.13 |
| Masterplan nach Closure | 1.9.14 (dieses Paket) |
| Vorherige Probe `preuat09b` | Evidenz erhalten (`po-go-pre-uat-completion-2026-12-09/clone-rehearsal/`) |

## B. UAT-01…23 – ehrliche Nachweistypen

Suite: `tests/e2e/pre-uat-integrated-01-23.spec.ts` (Status inkl. Evidence-Label).

| UAT | Status | Evidence | Kurz |
|---|---|---|---|
| 01 | PASS | browser | Wizard erreichbar |
| 02 | PASS | mixed | OA-UI Browser; 56+25→81→8100 Unit |
| 03 | PASS | browser | keine 4-Nachkomma-€ |
| 04 | PASS | mixed | **beide** Rabatt-Hooks; 7200 Unit |
| 05–09 | PASS | mixed/feature/e2e-ci | Admin + gelabelte Feature/CI |
| 10 | PASS | feature | S4 1500 **ohne** Preislisten (S05) |
| 11–14 | PASS | mixed/feature/unit/browser | SWF Admin; 780 Feature; Hooks count>0 |
| 15–16 | PASS | mixed/feature | Dispo-Liste; Freitext→CRM Feature |
| 17 | PASS | unit | **01.03.–28.03.2027** |
| 18–20 | PASS | unit/feature | Zeitraum-Fallback; Berater; PM |
| 21 | PASS | e2e-ci | Save/Reopen gelabelt (kein Reload-Fake) |
| 22 | **OPEN** | unit | UI-STALE-01 **nicht** als behoben |
| 23 | PASS | mixed | Bestandsschutz/Clone |

Soft-PASS-Antipatterns (`count()>=0`, OR-Rabatt, Admin=Workflow, hardcoded PASS/BLOCKED für S4-Lieferblocker) entfernt.

## C. S4-Referenzfall 1.500 EUR ohne Social-Standardpreise

- Feature: `SocialBoosterStandardPriceTest::social_s4_reference_case_stays_1500_with_media_gross_800`
- Lauf 10.12.2026: **5/5 PASS**, 50 Assertions
- media_gross=800, nn=1500; Rabatt 422; Store+Dispo
- D-06-Testzeile **nicht** wieder angelegt; leere `social_price_lists` **kein** Lieferblocker (S05)

## D. Kampagnenzeitraum

- Unit: `calculation-campaign-period.test.ts` – PO-09 UAT-17 Referenz **2027-03-01 – 2027-03-28**
- Vitest: **4/4 PASS**
- Feature-/Dispo-Ableitung weiterhin über bestehende DerivedCampaignPeriod-Tests

## E. Positionsrabatte

- Unit: `LayeredDiscountTest::test_po09_reference_10000_times_080_times_090_equals_7200` → **7200.00**
- OA-Referenz: `OaTkpNormalEngineTest::po09_reference_basis_56_plus_targeting_25_yields_8100_media_gross` → Final 81 / Media 8100
- Social nicht rabattfähig: bestehendes Feature (422)

## F. UI-STALE-01

- Status: **OPEN / nicht reproduziert**
- Nicht als behoben deklariert
- Deterministische Preview-Guards bleiben in Unit/Vitest; UI-VALIDATION-01 unverändert (#307)

## G. Clone-Sicherheitskorrekturen C1–C6

| ID | Maßnahme |
|---|---|
| C1 | Staging-Apply hart abgebrochen ohne `CUTOVER_ALLOW_STAGING=1` **und** `CUTOVER_CONFIRM_TARGET` |
| C2 | Schema-Fingerprint (Migrations/Tables/Columns/Indexes/FKs) + Non-InnoDB-Abort im Apply-Wrapper |
| C3 | Preconditions im Wrapper **und** Transfer-SQL vor erstem DELETE |
| C4 | Composite-FK-Orphan-Gates (7 Snapshot-Constraints); >2 Spalten fail-closed |
| C5 | 10 Negativfälle über **realen** `apply-transfer.sh`-Pfad |
| C6 | Source-Gate: `standard_offers`/`_versions` >0 → FAIL; Ist 0/0 → STRIP beibehalten |

Skripte: `scripts/p4-initial-clone/{lib,04,05,06}.sh`

## H. Zehn Negativfälle

Lauf gegen `dispo_initial_clone_preuat09b` + Template `dispo_initial_clone_restoreproof10`:

**PASS=10 FAIL=0** (Log: `~/dispo-local-backups/po-09-acceptance-closure-20261210/negative-tests.log`)

1. SQL-Fehler nach Exchange · 2. Fehlender Pflichtdatensatz · 3. Orphan FK · 4. Bad user/CRM · 5. Unexpected protected ref · 6. Changed target inventory · 7. Wrong DB · 8. Incomplete table · 9. Mismatched migration · 10. Invalid package hash  

Geschützter Zustand jeweils unverändert (Fingerprint before==after).

## I. Frisches Staging-Backup + Restore

| Feld | Wert |
|---|---|
| Datei | `~/dispo-local-backups/po-09-acceptance-closure-20261210/staging-backups/fresh-staging-20261210T154429Z.sql` |
| SHA256 (raw) | `2bd93adcb94357fdbb4b9580ed88b77b4896a00ff16cd6f651b75be50475b16f` |
| Herkunft | `spn26jz7@spn26jz7.jupiter.web.de-serv.de` read-only `mysqldump --single-transaction` |
| Header-DB | `spn26jz7_dispo_staging` |
| Capture UTC | `2026-12-10T15:44:30Z` |
| Restore-Nachweis | `dispo_initial_clone_restoreproof10` (MariaDB-Sandbox-Marker lokal gestrippt) |

Alter Dump vom 08.12. **nicht** als operative Ausgangsbasis verwendet.

## J. Finale isolierte Clone-Generalprobe

| Schritt | Ergebnis |
|---|---|
| Frischer Clone | `dispo_initial_clone_preuat10a` (Cleanup+Verify PASS; D-06 0; CRM exclude 0) |
| Schema-Sync Ziel | Staging-Restore + `artisan migrate` → **84** Migrationen = Clone |
| Snapshot-Precondition | Legacy-Snapshot vor Apply geleert (Cutover-Vertrag) |
| Apply | `apply-transfer.sh dispo_initial_clone_rehearsal10a` **PASS** |
| Soll/Ist | inventories 14, media 42, rules 202, sst 17, social_price 0, OA active 2 |
| Preserve | Users+CRM Fingerprints unverändert (D-02) |
| Idempotenz | 2. Apply PASS, Fingerprint identisch |
| Rollback | Restore `rehearsal10rb` = proof counts |
| Atomarität | Negativtests 01–03 über echten Apply-Pfad |
| `preuat09b` | Evidenz unverändert erhalten |

**Hinweis:** Aktuelles Staging-Schema ohne Migration liegt bei 80; finaler Release-Clone bei 84 (Social/SWF-Config-Migrationen). Operativer Cutover erfordert zuvor Schema-Sync (Deploy+Migrate) – Fingerprint-Gate erzwingt das fail-closed.

## K. Closure-PR / CI

- Branch: `fix/po-09-acceptance-closure`
- Inhalt: Clone-Security C1–C6, Pre-UAT-Suite-Ehrlichkeitskorrektur, Referenz-Unit/Vitest, Docs/Masterplan 1.9.14
- **Kein Merge** ohne gesonderte Freigabe (bisheriges Merge-GO nur #306–#311)
- CI folgt nach Push am PR

## L. Genau ein nächster empfohlener PO-Schritt

**PO-GO für Merge des Closure-PR `fix/po-09-acceptance-closure`**, danach (separates GO) operativer Staging-Cutover-Runbook-Block: Schema-Migrate auf Staging auf Release-Stand → frisches Backup → Cutover mit `CUTOVER_ALLOW_STAGING=1` + Confirm – **kein** automatischer Live-Apply aus diesem Paket.

---

### Bewusst nicht gemacht

- Operativer Staging-Cutover / Deployment / Live-Migration
- CRM-Import / Änderungen an `dispo_mat_core`
- Wiederanlage D-06-Testpreis / erfundene produktive Preise/Zeitschienen
- UI-STALE-01 als behoben
- Erneute PO-Runde zu D-01/D-02/D-03
EOF