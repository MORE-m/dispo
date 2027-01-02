# PO-PRE-UAT-UX-03 – Abschlussbericht

**Stand:** 29.12.2026  
**Auftrag:** Fachliche Korrekturen aus dem PO-Staging-Test inkl. ergänzender verbindlicher Produktionsfreigabe  
**Branch:** `feat/po-pre-uat-ux-03`  
**Basis:** `main` `e8af0211` nach Merge von Docs-only-PR #331  
**Produktion:** nicht ausgeführt  
**Mitarbeiter-UAT:** nicht gestartet  
**Staffel 2027:** nur gelesen, nicht verändert  

> **Historische Kennzeichnung 31.12.2026:** Aussagen in diesem Bericht zu offenem PR, fehlendem Merge und damals noch offenen PO-Listenfragen beschreiben den Stand vom 29.12.2026. PRO-01 bis PRO-09 wurden am 30.12.2026 entschieden und umgesetzt. PR #332 ist gemergt; der finale Stand steht in [`../po-pre-uat-ux-03-2026-12-31/00-abschlussbericht.md`](../po-pre-uat-ux-03-2026-12-31/00-abschlussbericht.md).  

## Status getrennt

| Arbeitspaket | Status |
|---|---|
| WP-01 Operative Staffel 2027 | **technisch geprüft, fachliche PO-Abnahme offen** – Staffel aktiv und rechnerisch stimmig; GLB-14 bleibt offen |
| WP-02 Produktionskosten Live-Übersicht | **umgesetzt** – Media und Produktion getrennt; Serverrechnung bleibt maßgeblich |
| WP-03 Produktion bei Festpreis | **umgesetzt** – Media-Festpreis unverändert, Produktion additiv |
| WP-04 Flugzeitraum / Zeitraum-Ausnahme | **umgesetzt** – Checkbox am Flugzeitraum; Datenfelder bei Ausnahme ausgeblendet |
| UX03-05 Produktion für alle freigegebenen Profile | **lokal umgesetzt und getestet** – kein pauschales PO-GO; offene Listen-/Preisfragen bleiben ausgewiesen |
| WP-05 Tests und Abnahme | **VERIFIED** – lokal und CI `ci` / `mysql` / `e2e-spt008` PASS |
| WP-06 Branch, Doku, PR | **PR #332 offen, kein Merge** |

Kein freigegebenes Produktprofil bleibt ohne optionalen Produktionspfad. Spotproduktion ohne vorhandene Preisliste bleibt fail-closed. Online-Audio-, Podcast- und Event-Inventare haben lokal und auf Staging keine Spotproduktionslisten; dort ist der bestehende Sonstiges-Pfad der individuelle Preisweg.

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

## Bestandsanalyse der Produktionsmechanismen

Wiederverwendet, kein paralleler Mechanismus:

- `ProductionPriceResolver` löst `spot_production` und `other` auf; Medium, Methode und Settlement steuern die Freigabe nicht mehr.
- Social Media bleibt auf `social_media_production`, `influencer_production`, `external_costs` und `other`.
- `CalculationWriter` hängt Produktion nach der Media-Rechnung an OA, Free Position und Spot/SWF an.
- `CalculationEngine::calculateProductionTotals()` bleibt die gemeinsame Produktionsrechnung.
- `PositionResult::withAddedProduction()` addiert Produktions-N/N, ohne Media-Kennzahlen zu ändern.
- Live-Übersicht liest `media_nn_invest`, `production_nn_invest` und `production_lines`.
- Dispo-Mapper schreibt Media-N/N auf die Trägerzeile und Produktion auf S-Zeilen.
- Standardangebote lehnen Kalkulationen mit Produktionszeilen weiter ab.
- Spotplanungs-Export SPT-008 bleibt ein Planungs-Export der Trägerpositionen; Rechnungsgrundlage ist der Dispoauftrag mit Träger- und S-Zeilen.

## WP-02 – Produktionskosten in der rechten Live-Übersicht

Soll:

- Media-N/N und Produktionskosten getrennt
- einzelne Leistungen mit Bezeichnung, Menge und Betrag
- Gesamtinvestment aus Server-`nn_invest` ohne zweite Addition
- Rabatt- und AE-Flags der Produktionsliste unverändert serverseitig
- Aktualisierung bei Hinzufügen, Ändern, Entfernen

Lokale Browser-Abnahme 29.12.2026, Preisjahr 2026:

- Single-Spot Radio Hamburg, 10 × 30 s, Produktion 1 × 600: Media 18.000,00 / Produktion 600,00 / Gesamt 18.600,00
- Online Audio Pre-Stream 100.000 Impressions, Basis-TKP 50, Sonstiges 80: Final-TKP 50 unverändert, Media 5.000,00 + 80,00 = 5.080,00
- Podcast In-Stream behielt die Produktionszeile in der Übersicht
- Event Off-Air 2.500,00 + Sonstiges 80,00 = 2.580,00
- Social Media Online Facebook zeigte den bestehenden Zusatzkostenpfad und behielt Sonstiges 80,00

## WP-03 / UX03-05 – Produktion optional für alle freigegebenen Profile

Kaufmännischer Vertrag:

- Media-Festpreis bleibt Media-Festpreis
- Produktion wird separat addiert
- Gesamtinvestment N/N = Media-Festpreis N/N + Produktionskosten N/N
- Payfaktor und effektiver Media-Rabatt bleiben aus Mediabrutto und Media-Festpreis
- TKP, Sekundenpreis und Spotlängenindex bleiben medienrein
- Wechsel Normal ↔ Festpreis und Average ↔ Calendar behält Produktionszeilen
- Inventar-, Medium- oder Preisjahrwechsel prüft die Produktionsbindung neu; gespeicherte Pins bleiben stabil, solange Inventar und Jahr passen

Lokales Festpreisbeispiel Spot: Media-Festpreis 5.000,00 + Produktion 600,00 = 5.600,00.

## Produkt- und Methodenmatrix

Statuswerte: **umgesetzt** = Produktionspfad vorhanden; **Feature** = Feature-Test; **Browser** = lokale Wizard-Prüfung; **Liste** = lokale Spotproduktionsliste; **Sonstiges** = individueller Preis ohne Liste.

| Profil | Methoden / Settlement | Ohne Produktion | Eine / mehrere Zeilen | Standardpreis | Individueller Preis | Speichern / Wiederöffnen | Dispo | Gesamtinvestment | Rabatt / AE | Keine Doppelrechnung | Listenlage |
|---|---|---|---|---|---|---|---|---|---|---|---|
| Spot Classic | Average, Calendar, Normal, Festpreis | Feature | Feature, mehrere Zeilen + Dispo | Feature | Feature Override + Begründung | Feature | Feature | Feature | bestehende BLP502a-Tests | Feature | Liste 2026/2027 Inventare 1–6, 9, 10 |
| Erstplatzierung | Average, Calendar, Festpreis soweit Spot Classic | Feature | Feature | Feature | bestehender Override-Pfad | über Spot-Pfad | über Spot-Pfad | Feature | bestehend | Feature Preview | Liste der Radio-/Kombi-Inventare |
| Letztplatzierung | Average, Calendar, Festpreis soweit Spot Classic | Feature | Feature | Feature | bestehender Override-Pfad | über Spot-Pfad | über Spot-Pfad | Feature | bestehend | Feature Preview | Liste der Radio-/Kombi-Inventare |
| Single-Spot | Average, Calendar, Festpreis | Feature | Feature | Feature | bestehender Override-Pfad | über Spot-Pfad | über Spot-Pfad | Feature | bestehend | Feature Preview | Liste der Radio-/Kombi-Inventare; Browser Single |
| Tandem | Average, Calendar | Feature | Feature | Feature | bestehender Override-Pfad | über Spot-Pfad | über Spot-Pfad | Feature | bestehend | Feature Preview | Liste der Radio-/Kombi-Inventare |
| Tridem | Average, Calendar | Feature | Feature | Feature | bestehender Override-Pfad | über Spot-Pfad | über Spot-Pfad | Feature | bestehend | Feature Preview | Liste der Radio-/Kombi-Inventare |
| Jobspot | Average, Calendar | Feature | Feature | Feature | bestehender Override-Pfad | über Spot-Pfad | über Spot-Pfad | Feature | bestehend | Feature Preview | Liste der Radio-/Kombi-Inventare |
| Barter | Average, Calendar | Feature | Feature | Feature | bestehender Override-Pfad | über Spot-Pfad | über Spot-Pfad | Feature | bestehende Barter-Regeln | Feature Preview | Liste der Radio-/Kombi-Inventare |
| SWF Trailer | Average, Calendar, Festpreis | Feature | Feature | Feature | bestehender Override-Pfad | Mediumwechsel behält Zeile | über Spot-Pfad | Feature | bestehend | Feature | Liste der Radio-/Kombi-Inventare |
| SWF Allonge | Average, Calendar, Festpreis | Feature | Feature | Feature | bestehender Override-Pfad | über SWF-Pfad | über Spot-Pfad | Feature | bestehend | Feature Preview | Liste der Radio-/Kombi-Inventare |
| SWF Promo | Average, Calendar, Festpreis | Feature | Feature | Feature | bestehender Override-Pfad | Feature Speichern | über SWF-Pfad | Feature | bestehend | Feature | Liste der Radio-/Kombi-Inventare |
| SWF Contest | Average, Calendar, Festpreis | Feature | Feature | Feature | bestehender Override-Pfad | über SWF-Pfad | über SWF-Pfad | Feature | bestehend | Feature Preview | Liste der Radio-/Kombi-Inventare |
| Online Audio | TKP Normal, Festpreis | Feature | Feature | keine OA-Liste | Feature Sonstiges | Feature Writer-Preview | Feature | Feature; TKP unverändert | OA-Regeln unverändert | Feature Dispo | keine Liste Inventar 7; Browser |
| Podcast | TKP wie OA, In-Stream / Native-Ad | Browser | Browser Sonstiges | keine Podcast-Liste | Browser Sonstiges | nicht separat gespeichert | OA-/Free-Pfad | Browser Übersicht | OA-/Free-Regeln | Browser Übersicht | keine Liste Inventar 8 |
| Social Media | Social Media | bestehende Social-Tests | bestehender Zusatzkostenpfad | Social-Individualpreise | bestehend | Feature | Feature | Feature 640,00 | Social ohne Rabatt/AE | Feature Dispo 600+40 | Zusatzkosten, keine Spotliste nötig; Browser |
| Events / Free Position | Free Position Normal | Feature | Feature | keine Event-Liste | Feature Sonstiges | Feature | Feature | Feature | Free-Regeln unverändert | Feature Dispo | keine Liste Inventare 11–14; Browser Off-Air |
| Noch nicht freigegebene Werbemittel | – | unverändert nicht buchbar | – | – | – | – | – | – | – | – | Produktionsfreigabe öffnet keine Buchbarkeit |

Eine eigene Duplizierfunktion für Kalkulationen existiert nicht. Persistenz ist über Speichern, Wiederöffnen und Bearbeiten nachgewiesen.

Regression: Flugzeitraum-Playwright `playwright.dispo-ux-02-period.config.ts` 10 passed. Spotlängenindex 2026/2027 bleibt durch die bestehenden PO-SPOT-INDEX-1-Tests und die unveränderte Staging-Staffel 2027 abgesichert.

## Offene PO-Entscheidungsbedarfe

> **Historisch (Stand 29.12.2026).** Die nachfolgenden fünf Punkte sind durch die verbindlichen Entscheidungen PRO-01 bis PRO-09 vom 30.12.2026 abgelöst. Aktueller Stand: [`../po-pre-uat-ux-03-2026-12-30/00-abschlussbericht.md`](../po-pre-uat-ux-03-2026-12-30/00-abschlussbericht.md) und der Final-Gate-Bericht vom 31.12.2026. Dieser Abschnitt bleibt als damaliger Entscheidungsbedarf erhalten.

Diese Punkte wurden nicht still festgelegt:

1. Darf Spotproduktion ohne vorhandene Produktionspreisliste individuell bepreist werden? Aktuell fail-closed; Sonstiges bleibt der bestehende Individualpreis.
2. Sollen Online-Audio-, Podcast- und Event-Inventare eigene Produktionspreislisten erhalten? Es wurden keine Preise erfunden.
3. Freie Preispositionen haben kein eigenes `price_year`. Die Produktionsliste wird derzeit über das aktuelle Kalenderjahr gesucht.
4. Dürfen Standardangebote künftig Produktionszeilen übernehmen? Bis zu einer neuen Entscheidung bleibt die bestehende Sperre.
5. Social Media lehnt den Typ `spot_production` weiter ab und nutzt die vorhandenen Zusatzkostentypen.

## WP-04 – Flugzeitraum und Zeitraum-Ausnahme

Kalkulationswizard: Checkbox sitzt direkt unter den Flugdaten. Bei Aktivierung verschwinden Beginn und Ende; das Begründungsfeld erscheint. Payload und Server setzen `position_flight_period=null` und `period_open=true`. Kampagnenableitung ignoriert ausgeblendete Flugdaten; Kalenderdaten bleiben. Unvollständiger Flug ohne Ausnahme bleibt speicherseitig ungültig.

Dispo-Ansicht: Zeitraum-Ausnahme sitzt im Bereich Einsatzzeitraum. Operative Flugfelder bleiben der spätere Konkretisierungspfad und wurden nicht als Kalkulationsflug umgebaut. Submit verlangt weiter konkreten Zeitraum oder begründete Ausnahme.

## WP-05 – Tests

Lokal ausgeführt für die Ergänzung:

- `PoPreUatUx03ProductionMatrixTest` plus UX-03-, BLP502a-, Single-, SWF-, OA-, Free- und Social-Regression: 116 passed / 1139 assertions
- Playwright `playwright.blp502a.config.ts`: 6 passed
- Playwright `playwright.dispo-ux-02-period.config.ts`: 10 passed
- Pint und PHPStan auf den geänderten PHP-Dateien: PASS

Verpflichtende CI-Gates auf PR [#332](https://github.com/MORE-m/dispo/pull/332), HEAD `c89098ad`, Lauf [`52570098938`](https://github.com/MORE-m/dispo/actions/runs/52570098938):

- `ci` PASS
- `mysql` PASS
- `e2e-spt008` PASS

Der erste Ergänzungslauf `52566026130` scheiterte am Social-S4-Dispo-Nachweis, weil die Trägerzeile nach der Produktionstrennung medienrein 950,00 statt 1.500,00 führt. Der Folgelauf nach der Testkorrektur ist grün. Der erste UX-03-Slice war zuvor mit CI `52531646593` grün.

## WP-06 – Branch, Screenshots, PR

- Branch: `feat/po-pre-uat-ux-03`
- PR: [#332](https://github.com/MORE-m/dispo/pull/332)
- Produkt-HEAD der Ergänzung: `c89098ad`
- Kein Merge, kein Deployment

Screenshots des ersten Slices unter `docs/readiness/artifacts/po-pre-uat-ux-03-2026-12-29/screenshots/` bleiben gültig für Live-Übersicht, Festpreis und Flugzeitraum.

Kein Merge, kein Staging-Deploy, keine Produktionsänderung, keine Mitarbeiter-UAT, keine Staffeländerung 2027.

## Nächster PO-Schritt

Review des UX-03-PR, Entscheidung der offenen Produktionsfragen und fachliche Abnahme der operativen Staffel 2027. Merge und Staging erst nach gesondertem PO-GO.
