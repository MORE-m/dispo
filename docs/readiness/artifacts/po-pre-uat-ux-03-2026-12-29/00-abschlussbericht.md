# PO-PRE-UAT-UX-03 – Abschlussbericht

**Stand:** 29.12.2026  
**Auftrag:** Fachliche Korrekturen aus dem PO-Staging-Test  
**Branch:** `feat/po-pre-uat-ux-03`  
**Basis:** `main` `e8af0211` nach Merge von Docs-only-PR #331  
**Produktion:** nicht ausgeführt  
**Mitarbeiter-UAT:** nicht gestartet  
**Staffel 2027:** nur gelesen, nicht verändert  

## Status getrennt

| Arbeitspaket | Status |
|---|---|
| WP-01 Operative Staffel 2027 | **technisch geprüft, fachliche PO-Abnahme offen** – Staffel aktiv und rechnerisch stimmig; GLB-14 bleibt offen |
| WP-02 Produktionskosten Live-Übersicht | **umgesetzt** – Darstellungsproblem; Serverrechnung enthielt Produktion bereits |
| WP-03 Produktion bei Festpreis | **umgesetzt** – Gate für Spot Classic × Durchschnitt × Festpreis aufgehoben |
| WP-04 Flugzeitraum / Zeitraum-Ausnahme | **umgesetzt** – Checkbox am Flugzeitraum; Datenfelder bei Ausnahme ausgeblendet |
| WP-05 Tests und Abnahme | **VERIFIED** – lokal und CI `ci` / `mysql` / `e2e-spt008` PASS |
| WP-06 Branch, Doku, PR | **PR #332 offen, kein Merge** |

## 0. Abschlussstatus Docs-only-PR #331

- PR: [#331](https://github.com/MORE-m/dispo/pull/331) **MERGED**
- Titel: `docs(calc): PO-SPOT-INDEX-1 Merge- und Staging-Abschluss`
- Merge-Commit: `e8af0211a5d930bd328e48835107b0f6da9ece1e`
- Merge-Zeit: 2026-12-29T13:05:56Z
- Post-Merge-CI [`52526917300`](https://github.com/MORE-m/dispo/actions/runs/52526917300): **SUCCESS** (`ci` / `mysql` / `e2e-spt008`)
- Staging bleibt auf `ddcd7ed06c0d5c13e600f600ea8869396b083286`; Docs-Merge #331 deployed Staging nicht neu

## WP-01 – Operative Spotlängenindexstaffel 2027

Read-only auf Staging `spn26jz7_dispo_staging`. Keine Änderung der PO-Werte.

### Staffeln

| ID | Preisjahr | Scope | Inventar | Version | Status | active_scope_key | Aktiviert |
|---|---|---|---|---|---|---|---|
| 1 | 2026 | standard | – | 1 | active | `2026:standard` | 2026-12-29 12:24:32 |
| 3 | 2027 | standard | – | 1 | active | `2027:standard` | 2026-12-29 12:45:32, User 1 |

Keine individuellen Sender- oder Kombistaffeln. Die Notiz der Staffel 2027 enthält noch den historischen 2026-Migrationstext; dieser Auftrag ändert ihn nicht.

### Bänder 2027, Staffel 3

| min_seconds | max_seconds | index_value |
|---|---|---|
| 1 | 15 | 112.0000 |
| 16 | 24 | 108.0000 |
| 25 | 34 | 100.0000 |
| 35 | unbegrenzt | 95.0000 |

Prüfung: Start bei 1, lückenlos, überschneidungsfrei, letzter Bereich unbegrenzt.

### Bänder 2026, Staffel 1 (unverändert)

| min_seconds | max_seconds | index_value |
|---|---|---|
| 1 | 15 | 110.0000 |
| 16 | 24 | 105.0000 |
| 25 | 34 | 100.0000 |
| 35 | unbegrenzt | 95.0000 |

### Buchbarkeit indexpflichtiger Profile

LiveBookability auf Staging für Average und Calendar: `spot_classic`, `spot_first`, `spot_last`, `spot_single`, `spot_tandem`, `spot_tridem`, `jobspot`, `barter` = buchbar. Aktive Spotpreislisten 2027 existieren für Inventare 1, 2, 3, 4, 5, 6, 9, 10.

### Produktionspreise 2027 (Staging und lokal gleich)

| Inventar | Listenpreis | rabattfähig | AE-fähig |
|---|---|---|---|
| MORE Hamburg-Kombi | 600,00 | nein | nein |
| MORE Hamburg-Kombi+ | 600,00 | nein | nein |
| Radio Hamburg | 600,00 | nein | nein |
| ROCK ANTENNE Hamburg | 400,00 | nein | nein |
| 80er 90er OLDIE ANTENNE Hamburg | 400,00 | nein | nein |
| CARAVAN.fm | 400,00 | nein | nein |
| ffn Hamburg Plus | 400,00 | nein | nein |
| RADIO BOLLERWAGEN DAB+ Hamburg | 400,00 | nein | nein |

Keine Spotproduktionslisten 2027 für Online Audio, Podcast und Event-Kombis (Inventare 7, 8, 11–14). Es wurden keine Preise ergänzt.

Lokal `dispo_mat_core` hat dieselben Produktionslisten 2027, aber **keine** Staffel 2027. Die lokale Browser-Abnahme nutzte deshalb Preisjahr 2026. Es wurde keine lokale 2027-Staffel angelegt.

### Unabhängige Referenzrechnung

Formel ohne Rabatt/AE: `Sekundenpreis × Länge × (Index/100) × Spots`.  
Radio Hamburg 2027, Stunde 8, Mo–Fr, Sekundenpreis `62,00`, 10 Spots.

| Fall | Index | Erwartung | Staging-Preview |
|---|---|---|---|
| Classic 15 s | 112 | 10.416,00 | 10.416,00 |
| Classic 16 s | 108 | 10.713,60 | 10.713,60 |
| Classic 20 s | 108 | 13.392,00 | 13.392,00 |
| Classic 24 s | 108 | 16.070,40 | 16.070,40 |
| Classic 25 s | 100 | 15.500,00 | 15.500,00 |
| Classic 30 s | 100 | 18.600,00 | 18.600,00 |
| Classic 34 s | 100 | 21.080,00 | 21.080,00 |
| Classic 35 s | 95 | 20.615,00 | 20.615,00 |
| Classic 40 s | 95 | 23.560,00 | 23.560,00 |
| Erstplatzierung 30 s | 100 | 24.180,00 | 24.180,00 |
| Letztplatzierung 30 s | 100 | 24.180,00 | 24.180,00 |
| Single-Spot 30 s | 100 | 27.900,00 | 27.900,00 |
| Tandem 20+10, shared_total_length | 100 | 18.600,00 | 18.600,00 |
| Kalender 20 s | 108 | 13.392,00 | 13.392,00 |
| Festpreis 20 s, NN 250 | 108 | Media 13.392,00 / NN 250,00 | gleich |
| Kombi 30 s, Sekundenpreis 79,00 | 100 | 23.700,00 | 23.700,00 |
| Classic 2026 30 s, Sekundenpreis 56,00 | 100 | 16.800,00 | 16.800,00, Staffel 1 |
| Trailer 2027 | unpinned | 2.100,00 | 2.100,00, keine Staffelbindung |

Budget 2027 Radio Hamburg 20 s, Mo–Fr 6–18 exklusiv: 57 Spots, `used_nn` 49.485,60, Index 108 in den Stundenbuckets.

Speichern/Wiederöffnen/Dispo auf dem **aktuell deployten** Staging-Code `ddcd7ed0`: Kalkulation 54 / Dispo 51, 20 s × 10, Index 108, Staffel 3, 13.392,00. Diese WP-01-Belege bleiben auf Staging; keine pauschale Bereinigung.

**GLB-14 bleibt offen**, bis der PO die operative Staffel 2027 fachlich abnimmt.

## WP-02 – Produktionskosten in der rechten Live-Übersicht

Befund: Die Servervorschau lieferte `production_gross`, `production_nn_invest`, `production_lines` und `media_nn_invest` bereits und addierte Produktion in `nn_invest`. Die rechte Übersicht zeigte diese Werte nicht. Es lag ein Darstellungsproblem vor, kein separates Berechnungsproblem.

Soll jetzt:

- Media-N/N und Produktionskosten getrennt
- einzelne Leistungen mit Bezeichnung, Menge und Betrag
- Gesamtinvestment aus Server-`nn_invest` ohne zweite Addition
- Rabatt- und AE-Flags der Produktionsliste unverändert serverseitig
- Aktualisierung bei Hinzufügen, Ändern, Entfernen, Speichern/Wiederöffnen, mehreren Positionen

Lokale Browser-Abnahme 29.12.2026: Radio Hamburg 2026, 30 s × 10, Produktion 1 × 600,00; Übersicht zeigte `Spotproduktion × 1: 600,00 €`, Produktion N/N 600,00, Media N/N 12.000,00.

## WP-03 – Produktion bei Festpreis

Die bisherige Sperre in Frontend-`productionSupported()` und `ProductionPriceResolver` ist für Spot Classic × Durchschnitt × Festpreis aufgehoben. Kalender bleibt OUT.

Kaufmännischer Vertrag, lokal und in Feature-Tests:

- Media-Festpreis N/N 5.000,00 bleibt 5.000,00
- Produktion N/N 600,00
- Gesamt 5.600,00
- Payfaktor 41,6667 % aus Mediabrutto 12.000,00 und Media-Festpreis 5.000,00, nicht aus 5.600,00
- Wechsel auf Festpreis und zurück behält die Produktionszeile
- Dispo: Trägerzeile 5.000,00, S-Zeile Spotproduktion 600,00, Auftrag 5.600,00

Sonderfreigaberegeln für abweichende Produktionspreise und Festpreis bleiben in den bestehenden Production-/Approval-Tests.

## WP-04 – Flugzeitraum und Zeitraum-Ausnahme

Kalkulationswizard: Checkbox sitzt direkt unter den Flugdaten. Bei Aktivierung verschwinden Beginn und Ende; das Begründungsfeld erscheint. Payload und Server setzen `position_flight_period=null` und `period_open=true`. Kampagnenableitung ignoriert ausgeblendete Flugdaten; Kalenderdaten bleiben. Unvollständiger Flug ohne Ausnahme bleibt speicherseitig ungültig.

Dispo-Ansicht: Zeitraum-Ausnahme sitzt im Bereich Einsatzzeitraum. Operative Flugfelder bleiben der spätere Konkretisierungspfad und wurden nicht als Kalkulationsflug umgebaut. Submit verlangt weiter konkreten Zeitraum oder begründete Ausnahme.

## WP-05 – Tests

Lokal ausgeführt:

- `PoPreUatUx03Test`, `SpotProductionBlP502aTest`, `PoSpotIndex1CalculationTest`, `PoSpotIndex1OnlineAudioRegressionTest`: 68 passed
- Vitest Summary/Produktion/Kampagnenzeitraum: 19 passed
- `tsc --noEmit`, Pint, PHPStan auf den geänderten PHP-Dateien: PASS
- Playwright `playwright.blp502a.config.ts`: 6 passed; `playwright.dispo-ux-02-period.config.ts`: 10 passed

Verpflichtende CI-Gates auf PR [#332](https://github.com/MORE-m/dispo/pull/332), HEAD `8a7b0454`, Lauf [`52531646593`](https://github.com/MORE-m/dispo/actions/runs/52531646593):

- `ci` PASS
- `mysql` PASS
- `e2e-spt008` PASS

Der erste PR-Lauf `52531393511` scheiterte am Canonical-Frontend-Check wegen Formatierung in `wizard.tsx`; der Folgelauf nach Formatkorrektur ist grün.

## WP-06 – Branch, Screenshots, PR

- Branch: `feat/po-pre-uat-ux-03`
- PR: [#332](https://github.com/MORE-m/dispo/pull/332)
- HEAD: `8a7b04546640a768dae9ecdda5674e5b4a0ef576`
- Kein Merge, kein Deployment

Screenshots unter `docs/readiness/artifacts/po-pre-uat-ux-03-2026-12-29/screenshots/`:

- `live-uebersicht-netto-festpreis-produktion.png`
- `live-uebersicht-summen-festpreis-produktion.png`
- `festpreis-mit-produktion.png`
- `zusammenfassung-festpreis-produktion.png`
- `dispo-festpreis-produktion.png`
- `flugzeitraum-checkbox-deaktiviert.png`
- `flugzeitraum-checkbox-aktiviert.png`

Kein Merge, kein Staging-Deploy, keine Produktionsänderung, keine Mitarbeiter-UAT, keine Staffeländerung 2027.

## Nächster PO-Schritt

Fachliche Abnahme der operativen Staffel 2027 und Review des UX-03-PR. Merge und Staging erst nach gesondertem PO-GO.
