# PO-GO Social-V2 – REV-01…10 Korrekturbericht

Stand: 2026-12-16 · Branch `feat/social-v2-influencer-line-boosters` · PR #318

## REV-01 Calculator-Workflow

| | |
|---|---|
| Soll | Inventar → Werbemittel → Influencer → Leistungen → Booster je Leistung |
| Ist | `social-media-editor.tsx`: Influencer-Auswahl vor Leistungszeilen; neue Lines erben die aktive Gruppe; keine manuelle Gruppen-Zuordnung in der UI |
| Evidenz | Playwright SOC-V2-T03/T04; Screenshots `T11-line-boosters.png`, `T17-reopen.png` |

## REV-02 Individuelle Booster ohne Standard

| | |
|---|---|
| Soll | Bewusstes Öffnen zeigt Betragsfeld auch ohne Admin-Standard; kein Auto-Kostenanfall; Feld bleibt beim Leeren sichtbar |
| Ist | `openBoosterKeys` als UI-Zustand; Eingabe auch bei leerem Betrag; Standards nur vorausfüllen wenn vorhanden |
| Evidenz | Playwright SOC-V2-T08/T15 (Standards gelöscht → leeres Feld → `42.50`); Screenshot `T15-individual-booster-no-standard.png` |

## REV-03 Legacy-/V2-Booster-Vertrag

| | |
|---|---|
| Soll | Explizites `social_booster_model` (`legacy` \| `per_line`); Aggregat nie erneut als Legacy interpretieren |
| Ist | Enum + Migration `2026_12_16_180000_social_v2_booster_model_contract`; Engine nur per Model; neue Positionen = `per_line`; Writer speichert Aggregat abgeleitet |
| Evidenz | Feature `rev03_removing_line_boosters_does_not_resurrect_aggregate` (150→0, Investment −150, Dispo 0) |

## REV-04 Influencer-Pflicht serverseitig

| | |
|---|---|
| Soll | Required: gültiger Stammdaten-Influencer, alle Lines zugeordnet; kein Freitext-Ersatz |
| Ist | `assertInfluencerRequirements` in `SocialMediaWriterPositionResolver` |
| Evidenz | Feature `inactive_influencer_rejected_on_new_calculation` |

## REV-05 Booster-Policies je Leistungszeile

| | |
|---|---|
| Soll | Required/Optional/Hidden je Line unabhängig prüfen |
| Ist | `assertLineBoostersAllowed` immer für `per_line` (nicht nur bei `hasLineBooster`) |
| Evidenz | Unit/Feature SocialAddonPolicy + Resolver |

## REV-06 Admin-Preisverwaltung

| | |
|---|---|
| Soll | Scope inkl. optionalem Influencer; Aktivierung scope-isoliert; Auswahl auf gültige Zuordnungen |
| Ist | Social-/Booster-Preislisten Admin UI + Writer mit Inventar/Medium-Prüfung; Aktivierung nur gleicher `influencer_scope_id` |
| Evidenz | Screenshots `T08-admin-social-prices.png`, `T08-admin-booster-prices.png`; Admin-Controller/Writer |

## REV-07 Dispo und historische Anzeige

| | |
|---|---|
| Soll | Influencer, Leistungen, Booster je Line, Summen ohne Doppelung |
| Ist | `dispo-orders/show.tsx` Social-Detailblock; Snapshot-Mapper inkl. `social_booster_model` |
| Evidenz | Playwright SOC-V2-T18; Screenshot `T18-dispo-order.png` |

## REV-08 Kaufmännische Regression S4

| | |
|---|---|
| Soll | media 800 + booster 150 + prod 200 + fremd 100 + influencer 250 = nn 1500 |
| Ist | Feature + Unit unverändert PASS |
| Evidenz | `line_boosters_drive_s4_totals_and_dispo_mirror` |

## REV-09 Migrationen

| | |
|---|---|
| Soll | Isolierte Restore-Probe; FK/Indexe; kein destruktives Apply auf Staging |
| Ist | Migrationen `140000` + `180000`; Dev-DB `dispo_social_v2_dev_20261216`; mat_core Apply erst nach Merge (lokaler Release) |

## REV-10 Browsernachweise

| Suite | Ergebnis |
|---|---|
| Isolation | PASS |
| T01/T02 Admin Influencer | PASS |
| T03–T06/T11–T13/T17 Calculator | PASS |
| T08/T15 Admin-Preise + freies Boosterbudget | PASS |
| T18 Dispo-Übernahme | PASS |
| Gesamt Playwright `playwright.po-social-v2.config.ts` | **5/5 PASS** |

## Bewusst nicht

- Staging-Deployment / Staging-Cleanup / CRM-Import
- Produktive Influencer oder Standardpreise
- OA-Preislisten / S7-PO-04 / UI-STALE-01
