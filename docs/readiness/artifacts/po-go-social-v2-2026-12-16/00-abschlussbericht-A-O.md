# PO-GO Social-V2 – Abschlussbericht A–O

Stand: 2026-12-16 · Worktree `dispo-wt-social-v2` · Branch `feat/social-v2-influencer-line-boosters`

## A. Repository, Worktrees und PR-Status

| Item | Stand |
|---|---|
| PR #316 Cutover-Doku | **MERGED** `a2f8cbef` (Secret redigiert) |
| PR #317 Positionsrabatte | **MERGED** `e90c71fe` |
| Social-V2 Review-PR | **#318 Draft** – kein Merge ohne PO-GO |
| Feature-HEAD (nach Push) | siehe PR #318 |
| Staging-Release (unverändert) | `6950d170` / `spn26jz7_dispo_staging` |
| `dispo_mat_core` | **nicht** bereinigt, **keine** Social-V2-Migration dort |
| Isolierte Dev-DB | `dispo_social_v2_dev_20261216` (Migration inkl. Social-V2 OK) |

UI-STALE-01 und S7-PO-04 bleiben **OPEN**.

## B. Abschluss PR #317 / #316

- #316: Docs-only, Wartungsmodus-Bypass-Secret redigiert/ungültig bestätigt → gemerged.
- #317: Formatierung, Frontend-Check, Dispo-Übernahme Positionsrabatte, Reopen/Edit → gemerged.
- Kein unnötiges Zwischen-Deployment nur für Doku/Rabattkorrektur.

## C. Analyse bisherige Social-Architektur

Wiederverwendet: Social-Leistungsarten, Preislisten, Addon-Policies, Booster-Preislisten, Groups/Lines, Dispo-Spiegel, Legacy-Position-Booster.

Erweitert: Influencer-Stamm + Pivots; Group `influencer_id`/`display_name`; Line-Booster-Spalten; optionale `influencer_id` an Preis-/Boosterlisten.

## D. Influencer-Stammdaten

Admin unter `/administration/influencer`: anlegen, Anzeigename, Inventar-/Plattform-Zuordnung, aktiv/deaktivieren. Kein Hard-Delete. Hub-Eintrag vorhanden.

## E. Calculator-Workflow

Inventar → Social-Werbemittel → Influencer (optional/required/hidden laut Policy) → Leistungen. Serverseitige Zuordnungsprüfung; deaktivierte Influencer nicht neu wählbar; historische Anzeigenamen eingefroren.

## F. Leistungsbezogene Boosterbudgets

Je Leistungszeile: hinzufügen / Standard vorausfüllen / überschreiben / entfernen. Keine Mengenmultiplikation. Legacy-Position-Booster unverändert, wenn alle Line-Booster 0.

## G. Admin-Preisauflösung

Influencer×Leistungsart vor allgemeiner Leistungsart; sonst Individualpreis. Gespeicherte Beträge werden beim Reopen nicht neu bepreist.

## H. Dynamische Zusatzbereiche

Booster-Policy je Leistungsart (`assertLineBoostersAllowed`). Positionsweite Mischregel gilt nicht mehr für Line-Booster. Influencer-Auswahl ≠ automatische Influencer-Kosten.

## I. Kaufmännischer S4-Nachweis

Feature-Test `SocialV2InfluencerLineBoosterTest::line_boosters_drive_s4_totals_and_dispo_mirror` + Unit `SocialMediaEngineTest`:

- media_gross 800 · Booster 150 · nn_invest **1500.00**
- Keine Social-Rabatte/AE, keine Doppelberechnung

## J. Persistenz / Snapshots / Historie

CalculationWriter, Payload/Hydrate, DispoOrderWriter spiegeln Influencer + Line-Booster. Legacy-Booster nicht auf Lines verteilt.

## K. Migrationen und Transfer

- Migration `2026_12_16_140000_social_v2_influencers_and_line_boosters`
- Initial-Clone TRANSFER: `influencers`, `influencer_inventory`, `influencer_advertising_medium`
- MDT-Erweiterungsbedarf dokumentiert in `MasterDataTransferContractV2` (kein Apply)

## L. Browsernachweise SOC-V2-T01…20

| Test | Nachweis |
|---|---|
| T01–T02 | Playwright Admin + Feature Admin |
| T03–T06 | Playwright Calculator |
| T07–T08 | Positionsstruktur (mehrere Groups/Lines) – Feature/Engine; Browser deckt Multi-Line ab |
| T09–T10 | Feature Individualpreis / Auflösungspfad |
| T11–T14 | Playwright Line-Booster + Multi-Line |
| T15 | Policy-Service Line-Booster + Frontend `addonPolicyForServiceType` |
| T16 | Feature S4 1500 |
| T17 | Playwright Save/Reopen |
| T18 | Playwright Dispo-Übernahme + Screenshot `T18-dispo-order.png` |
| T19 | Snapshot-Felder + Legacy-Pfad (keine Auto-Neubepreisung) |
| T20 | Engine/Feature: keine Rabatte/AE, keine Doppelung |

Screenshots: `docs/readiness/artifacts/po-go-social-v2-2026-12-16/screenshots/`

Playwright: `npx playwright test -c playwright.po-social-v2.config.ts` → **5 passed**

REV-Korrekturen: siehe `02-rev-01-10-korrekturbericht.md` (REV-01…10 geschlossen).

## M. Bisherige PO-Anforderungen / OA

- Positionsrabatte (#317) abgeschlossen.
- OA-Targeting / S7-PO-04: weiterhin **OPEN** (keine eigenmächtige Preislisten-/Aktivierungsänderung).
- UI-STALE-01: weiterhin **OPEN**.
- Gezielte OA-Engine-/Feature-Regression im Rahmen dieses Auftrags mitlaufen lassen; Browser-OA-Smoke nicht Teil des Social-V2-PRs.

## N. Review-PR

- https://github.com/MORE-m/dispo/pull/318
- PO-GO 2026-12-16: bedingtes Merge-GO nach grüner CI (ci + mysql + e2e-spt008), Restore-Probe und Browserabnahme.
- Nach Merge: lokale Release-Aktivierung auf `dispo_mat_core` (Backup → Restore-Probe → Apply → Frontend-Build).

## O. Freigabevorlage

Siehe `01-freigabevorlage.md` in diesem Ordner (eine konsolidierte Vorlage für Staging-Deployment, Testdatenbereinigung und Phase-5).

---

### STOP (verbindlich nach lokalem Release)

- Kein Staging-Deployment / keine Staging-Migration / kein Staging-Cleanup
- Kein CRM-Import durch Cursor
- Keine erfundenen produktiven Influencer/Preise
- Keine OA-Preislisten-/Aktivierungsänderungen
