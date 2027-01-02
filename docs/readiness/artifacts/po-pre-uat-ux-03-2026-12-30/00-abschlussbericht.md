# PO-PRE-UAT-UX-03 – Abschlussbericht Finale Erweiterung der Produktionskosten

**Stand:** 30.12.2026  
**Auftrag:** Finale Erweiterung der Produktionskosten nach verbindlichen Entscheidungen PRO-01 bis PRO-09  
**Branch:** `feat/po-pre-uat-ux-03`  
**PR:** [#332](https://github.com/MORE-m/dispo/pull/332) bleibt offen  
**Bisheriger verifizierter HEAD vor dieser Erweiterung:** `d9c59f0f73203a1849d41ead4fe4406878115617`  
**Produktion:** nicht ausgeführt  
**Mitarbeiter-UAT:** nicht gestartet  
**Staffel 2027:** nur gelesen, nicht verändert  
**Merge / Staging:** nicht ausgeführt, kein GO  

> **Historische Kennzeichnung 31.12.2026:** Aussagen in diesem Bericht zu fehlender finaler CI, offenen PO-Entscheidungen, fehlendem Merge und `NOT TESTED`-Resten beschreiben den Stand vom 30.12.2026. Unabhängig verifiziert danach: PR #332 HEAD `a425ffff1617849b31a92b7cce7e5491334cf2ea`, CI-Lauf `52780719817` (`ci` / `mysql` / `e2e-spt008` PASS). Der damalige Playwright-Fehler BL-P5-02a gilt nach Folgelauf 6/6 PASS als behoben. Finaler PR-HEAD, Merge, Post-Merge-CI und Staging-Abnahme stehen in [`../po-pre-uat-ux-03-2026-12-31/00-abschlussbericht.md`](../po-pre-uat-ux-03-2026-12-31/00-abschlussbericht.md).  

Statuswerte: **PASS**, **FAIL**, **BLOCKED**, **NOT TESTED**.

## 1. Umsetzung PRO-01 bis PRO-09

| Entscheidung | Umsetzung | Status |
|---|---|---|
| PRO-01 | Verkäufer dürfen Spotproduktion und andere Produktionsleistungen ohne Preisliste individuell bepreisen. `spot_production` muss dafür nicht auf Sonstiges wechseln. | PASS |
| PRO-02 | Admin kann optionale Produktionspreislisten für geeignete Inventare einschließlich Online Audio, Podcast und Events anlegen. Es wurden keine operativen Preise angelegt oder geschätzt. | PASS |
| PRO-03 | Freie Positionen speichern ein explizit gewähltes Preisjahr. Neue Positionen dürfen das Kalenderjahr vorauswählen. Wiederöffnen bestimmt das Jahr nicht neu. Historische Positionen ohne Jahr bleiben ohne spekulative Zuordnung. | PASS |
| PRO-04 | Standardangebote dürfen Produktionsleistungen enthalten. Übernahme löst Listenpreise neu auf, kennzeichnet individuelle Preise und verlangt Bestätigung. | PASS |
| PRO-05 | Social Media behält Social-Media-Produktion, Influencer-Produktion, Fremdkosten und Sonstiges. | PASS |
| PRO-06 | Individuelle Produktionsleistungen sind bei den freigegebenen Werbemitteln möglich. Social nutzt den bestehenden Zusatzkostenpfad. | PASS |
| PRO-07 | Individuell vereinbarte Produktionskosten ohne Preisliste sind serverseitig nicht rabattfähig. | PASS |
| PRO-08 | Individuell vereinbarte Produktionskosten ohne Preisliste sind serverseitig nicht AE-fähig. | PASS |
| PRO-09 | Abweichungen vom vorhandenen Listenpreis behalten Begründung und Sonderfreigabe. Ein Wechsel der Preisquelle umgeht die Sonderfreigabe nicht. | PASS |

Freigegebene Werbemittel bleiben nicht von der individuellen Produktionskostenfunktion ausgeschlossen. Social Media verwendet dafür die bestehenden Zusatzkostentypen, nicht `spot_production`.

## 2. Technische Architektur

Preisquellen:

- `list`: aktive Produktionspreisliste des Inventars und Preisjahres
- `list_override`: Abweichung vom Listenpreis mit Begründung und Sonderfreigabe
- `individual`: individuell vereinbarter Preis ohne Preisliste

Der bestehende Resolver, Editor und die Zusatzzeilen `production_lines` bleiben der einzige Produktionsmechanismus. Es gibt keine fiktive Preisliste und keine automatische Nullpreisberechnung. Mehrdeutige aktive Listen bleiben fail-closed.

Persistenz:

- `calculation_position_production_lines.price_source`
- `calculation_position_production_lines.requires_adoption_confirmation`
- `calculation_positions.price_year` für freie Positionen
- `dispo_order_positions.production_price_source` und `price_year`
- `calculations.production_takeover_review`

Standardangebote frieren Produktion in Materialisierungsversion 5 ein. Versionen 1 bis 4 bleiben hydratisierbar. Die Übernahme erzeugt neue Positions-`client_key`-Werte, damit dieselbe Vorlage mehrfach übernommen werden kann.

## 3. Erforderliche Migrationen

Lokales Backup vor Migration: `/tmp/dispo-ux03-backups/dispo_mat_core-before-ux03-final-20261230-143533.sql`.

Migration: `database/migrations/2026_12_30_150000_po_pre_uat_ux_03_final_production.php`.

Lokal ausgeführt. Bestehende Produktionspreise 2026 und 2027 unverändert. Operative Staging- oder Produktionsmigration: **NOT TESTED**, weil nicht beauftragt.

## 4. Vollständige Produkt- und Methodenmatrix

Feature-Nachweis über `PoPreUatUx03ProductionMatrixTest` und zugehörige Regressionen. Browsernachweis lokal auf `127.0.0.1:8000`. Nicht jedes Profil wurde zusätzlich im Browser gespeichert und in die Dispo übernommen; wo nur Feature-Nachweis vorliegt, ist das ausgewiesen.

| Profil | Ohne Produktion | Eine / mehrere | Standardpreis | Listenabweichung | Individuell ohne Liste | Rabatt / AE | Sonderfreigabe | Live-Übersicht | Speichern / Wiederöffnen / Bearbeiten | Dispo | Gesamtsummen |
|---|---|---|---|---|---|---|---|---|---|---|---|
| Spot Classic | PASS Feature | PASS Feature + Browser RH | PASS Feature + Browser 600 | PASS Feature + Browser Override/Begründung | PASS Feature | PASS Feature Flags | PASS Feature + Browser | PASS Browser | PASS Feature + Browser | PASS Browser DA-2026-00020-01 / 00021-01 | PASS |
| Durchschnitt | PASS Feature | PASS Feature | PASS Feature | PASS Feature | PASS Feature | PASS Feature | PASS Feature | PASS Browser | PASS Feature | PASS Feature/Browser Spot | PASS |
| Kalender | PASS Feature | PASS Feature | PASS Feature | über Override-Pfad | über Individual-Pfad | bestehend | bestehend | Browser Methodenwechsel unsaved | PASS Feature | über Spot-Pfad | PASS Feature |
| Festpreis | PASS Feature | PASS Feature | PASS Feature | über Override-Pfad | über Individual-Pfad | Media-Festpreis unverändert | bestehend | PASS Browser | PASS Feature | über Spot-Pfad | PASS Feature/Browser |
| Erstplatzierung | PASS Feature | PASS Feature | PASS Feature | über Override-Pfad | über Individual-Pfad | bestehend | bestehend | NOT TESTED Browser einzeln | über Spot-Pfad | über Spot-Pfad | PASS Feature |
| Letztplatzierung | PASS Feature | PASS Feature | PASS Feature | über Override-Pfad | über Individual-Pfad | bestehend | bestehend | NOT TESTED Browser einzeln | über Spot-Pfad | über Spot-Pfad | PASS Feature |
| Single-Spot | PASS Feature | PASS Feature | PASS Feature | über Override-Pfad | über Individual-Pfad | bestehend | bestehend | NOT TESTED Browser einzeln | über Spot-Pfad | über Spot-Pfad | PASS Feature |
| Tandem | PASS Feature | PASS Feature | PASS Feature | über Override-Pfad | über Individual-Pfad | bestehend | bestehend | NOT TESTED Browser einzeln | über Spot-Pfad | über Spot-Pfad | PASS Feature |
| Tridem | PASS Feature | PASS Feature | PASS Feature | über Override-Pfad | über Individual-Pfad | bestehend | bestehend | NOT TESTED Browser einzeln | über Spot-Pfad | über Spot-Pfad | PASS Feature |
| Jobspot | PASS Feature | PASS Feature | PASS Feature | über Override-Pfad | über Individual-Pfad | Media-Kennzahlen unverändert | bestehend | NOT TESTED Browser einzeln | über Spot-Pfad | über Spot-Pfad | PASS Feature |
| Sonderwerbeformen | PASS Feature Trailer/Allonge/Promo/Contest | PASS Feature | PASS Feature | über Override-Pfad | über Individual-Pfad | bestehend | bestehend | NOT TESTED Browser einzeln | PASS Feature Promo | über SWF-Pfad | PASS Feature |
| Online Audio | PASS Feature | PASS Feature + Browser | keine OA-Liste lokal | n/a ohne Liste | PASS Feature + Browser 250 | PASS Flags nicht rabatt-/AE-fähig | keine allein wegen fehlender Liste | PASS Browser TKP unverändert | PASS Feature + Browser | PASS Browser DA-2026-00017-01 | PASS 5.850 |
| Podcast | PASS Feature | PASS Feature + Browser | keine Podcast-Liste lokal | n/a ohne Liste | PASS Feature + Browser 85 | PASS Flags | keine allein wegen fehlender Liste | PASS Browser | PASS Feature + Browser | PASS Browser DA-2026-00019-01 | PASS 2.585 |
| Social Media | bestehende Tests | PASS Feature Zusatzkosten | Social-Individualpreise | bestehend | PASS über Zusatzkostenpfad | Social ohne Rabatt/AE | bestehend | PASS Browser Typen | PASS Feature | PASS Feature Dispo | PASS Feature |
| Events / Free Position | PASS Feature | PASS Feature + Browser | keine Event-Liste lokal | n/a ohne Liste | PASS Browser 180 | PASS Flags | keine allein wegen fehlender Liste | PASS Browser Preisjahr | PASS Feature + Browser | PASS Browser DA-2026-00018-01 | PASS 1.180 |
| Barter | PASS Feature | PASS Feature | PASS Feature | über Override-Pfad | über Individual-Pfad | bestehende Barter-Regeln | bestehend | NOT TESTED Browser einzeln | über Spot-Pfad | über Spot-Pfad | PASS Feature |
| Noch nicht freigegebene Werbemittel | unverändert gesperrt | – | – | – | – | – | – | – | – | – | – |

Zusatzfälle:

| Fall | Status | Nachweis |
|---|---|---|
| Standardangebote mit Produktion | PASS | SA-2026-00001 Freeze v5, NN 12.640, zwei Produktionszeilen |
| Übernahme eines Standardangebots in ein anderes Preisjahr | NOT TESTED Browser; Feature prüft Listen-Neuauflösung | Adopt nutzt das eingefrorene Preislistenjahr; ein anschließender Jahreswechsel ist der praktische Pfad |
| Jahreswechsel bei freien Positionen | PASS Feature + Browser Events 2026→2027 | individuelles Eventpreis 180 blieb, weil weiterhin keine Event-Liste existiert |
| Jahreswechsel Spot nach 2027 lokal | BLOCKED | lokal fehlt die Spotlängenindexstaffel 2027; Staffel wurde nicht angelegt |
| Inventarwechsel | PASS Browser unsaved | RH 600 → ROCK 400 |
| Methodenwechsel | PASS Browser unsaved | Average → Calendar behält Produktion 400 |
| Wechsel Normal/Festpreis | PASS Browser unsaved | Festpreis 4.000 + Produktion 400 |
| Historische Snapshot-Stabilität | PASS Feature | Pin bleibt nach Listenänderung stabil |
| Manipulierte Rabatt- und AE-Flags im API-Payload | PASS Feature | Flags prohibited / serverseitig gesetzt |
| Versuch, Sonderfreigaben zu umgehen | PASS Feature | bestehende Liste kann nicht durch individuelle Preisquelle umgangen werden |
| Regression Flugzeitraum-Ausnahme | NOT TESTED in diesem Slice erneut | frühere UX-03-Playwright-Prüfung bleibt Bezug |
| Regression Spotlängenindex 2026/2027 | PASS unverändert gelesen | Staging-Staffel 2027 nicht verändert; lokale 2027-Staffel fehlt |
| Nicht freigegebene Werbemittel bleiben gesperrt | PASS bestehend | Produktionsfreigabe öffnet keine Buchbarkeit |
| Historische freie Position ohne Preisjahr | PASS Browser Wiederöffnen „Preisjahr fehlt“ | Speichern nach bewusster Jahreswahl: NOT TESTED |
| Podcast nur Übersichtstest | PASS widerlegt | Persistenz und Dispo nachgewiesen |

Eine eigene Kalkulations-Duplizierfunktion wurde nicht entwickelt.

## 5. Admin- und Verkäufer-Workflows

Admin:

- Produktionspreisverwaltung listet geeignete Inventare einschließlich Radio, Kombi, Online Audio, Podcast und Events.
- Anlegen bleibt optional. Ohne gespeicherte Liste entstehen keine operativen Preise.
- Preisjahr, Produktionsart, Standardpreis, Rabattfähigkeit, AE-Fähigkeit, Versionierung, Aktivierung und Archivierung bleiben erhalten.

Verkäufer:

- Bei vorhandener Liste wird der Standardpreis angeboten.
- Abweichung braucht Begründung und kann Sonderfreigabe auslösen.
- Ohne Liste ist individuelle Preiseingabe möglich. Die Media-Kalkulation bleibt möglich.
- Rabatt- und AE-Fähigkeit sind im Editor sichtbar.
- Live-Übersicht weist einzelne Produktionsleistungen und die Produktionsgesamtsumme aus.

## 6. Standardangebotsintegration

- Kalkulation mit Produktion kann als Standardangebot vorgeschlagen werden.
- Admin kann Entwurf mit Produktionszeilen speichern, prüfen und veröffentlichen.
- Freeze v5 enthält die Produktionszeilen.
- Vertrieb und Admin können die Vorlage übernehmen.
- Individuelle Übernahmepreise müssen bestätigt oder bearbeitet werden.
- Speichern ohne Bestätigung wird abgewiesen.
- Dieselbe veröffentlichte Vorlage kann mehrfach übernommen werden.

## 7. Berechnungsbeispiele

Radio Hamburg Spot Classic, 10 Spots, Media 12.000,00:

```text
Media-N/N                 12.000,00
Spotproduktion Liste         600,00
Sonstiges individuell         40,00
Gesamtinvestment N/N      12.640,00
```

Online Audio ohne Produktionsliste:

```text
Media-N/N                  5.600,00
Spotproduktion individuell   250,00
Gesamtinvestment N/N       5.850,00
TKP unverändert
```

Events Free Position, Preisjahr 2027:

```text
Media-N/N                  1.000,00
Produktion individuell       180,00
Gesamtinvestment N/N       1.180,00
```

Podcast Native-Ad:

```text
Media-N/N                  2.500,00
Spotproduktion individuell    85,00
Gesamtinvestment N/N       2.585,00
```

Festpreis ROCK, unsaved Browser:

```text
Media-Festpreis N/N        4.000,00
Spotproduktion Liste         400,00
Gesamtinvestment N/N       4.400,00
```

Produktion verändert Media-Festpreis, TKP, Sekundenpreis und Spotlängenindex nicht.

## 8. Screenshots

Ordner: `docs/readiness/artifacts/po-pre-uat-ux-03-2026-12-30/screenshots/`

- `produktionsverwaltung-index.png`
- `produktionsverwaltung-anlegen-oa.png`
- `produktionseditor-listenpreis.png`
- `produktionseditor-listenpreis-abweichung.png`
- `produktionseditor-oa-individuell.png`
- `live-uebersicht-produktion.png`
- `freie-position-preisjahr.png`
- `freie-position-legacy-preisjahr-fehlt.png`
- `podcast-individuell.png`
- `standardangebot-mit-produktion.png`
- `standardangebot-produktion-editor.png`
- `standardangebot-uebernahme-editor.png`
- `standardangebot-uebernahme-bestaetigung.png`
- `standardangebot-uebernahme-vertrieb-hinweis.png`
- `standardangebot-uebernahme-vertrieb-editor.png`
- `dispo-uebernahme-produktion.png`

## 9. Automatisierte Tests und Browser-Abnahme

Lokale Qualitätsläufe dieses Slices:

- Pint dirty: PASS
- PHPStan `--memory-limit=1G`: PASS, 0 errors
- `npx tsc --noEmit`: PASS
- `npx vp check`: PASS
- Vitest: PASS, 84 Dateien / 516 Tests
- Browser-Abnahme der Kernpfade: PASS, soweit in Abschnitt 4 ausgewiesen

Vollständige lokale Pest-Suite nach den letzten Editor-, Übernahme- und `client_key`-Korrekturen: **PASS** `{"tests":3084,"passed":2949,"assertions":23828,"duration_ms":772767,"skipped":135,"risky":2}`.

CI `ci` / `mysql` / `e2e-spt008` auf dem finalen PR-HEAD: **NOT TESTED**, solange der finale Commit noch nicht gepusht ist.

> **Historisch.** Nach dem Push wurde HEAD `a425ffff` mit CI-Lauf `52780719817` unabhängig als PASS bestätigt.

## 10. Finaler PR-HEAD und CI-Nachweise

- Branch: `feat/po-pre-uat-ux-03`
- Letzter zuvor verifizierter HEAD: `d9c59f0f73203a1849d41ead4fe4406878115617`
- Letzte zuvor verifizierte CI: `52587616220` (`ci` / `mysql` / `e2e-spt008` PASS)
- Finaler HEAD dieser Erweiterung: noch nicht committed
- Finale CI dieser Erweiterung: **NOT TESTED**
- **Historisch 31.12.2026:** späterer verifizierter HEAD `a425ffff1617849b31a92b7cce7e5491334cf2ea`, CI `52780719817` PASS. Der Final-Gate-HEAD nach der S-Zeilen-Preisjahrkorrektur ist gesondert zu dokumentieren.

## 11. Verbleibende Risiken und Blocker

- GLB-14 bleibt offen bis zur gesonderten fachlichen PO-Abnahme der Staffel 2027.
- Lokal fehlt die Spotlängenindexstaffel 2027. Spot-Jahreswechsel nach 2027 ist lokal **BLOCKED**. Die Staffel wurde nicht angelegt.
- Übernahme eines Standardangebots in ein anderes Preisjahr wurde im Browser nicht separat ausgeführt.
- Historische freie Position wurde mit fehlendem Preisjahr wieder geöffnet, aber nicht nach bewusster Jahreswahl gespeichert.
- Regression der Flugzeitraum-Ausnahme wurde in diesem Slice nicht erneut per Playwright ausgeführt.
- Einzelne Profile sind per Feature-Test, nicht einzeln per Browser-Dispo nachgewiesen.
- Spot-Dispo-S-Zeilen lokaler Radio-Hamburg-Übernahmen zeigten `price_year` leer, obwohl die Media-Preisliste 2026 gilt. Freie Positionen und Podcast speichern das Jahr.
- Kein Merge, kein Staging-Deploy, keine Produktionsänderung, keine Mitarbeiter-UAT.
- Erneutes Merge- und Staging-GO erst nach erfolgreichem Abschluss und PO-Review.

## Arbeitspaketstatus

| Arbeitspaket | Status |
|---|---|
| WP-07 Individuelle Produktionspreise | PASS |
| WP-08 Einheitlicher Produktionseditor | PASS |
| WP-09 Produktionspreisverwaltung | PASS |
| WP-10 Preisjahr bei freien Positionen | PASS mit ausgewiesenen NOT TESTED-Resten |
| WP-11 Produktionsleistungen in Standardangeboten | PASS |
| WP-12 Kaufmännische Integrität | PASS für geprüfte Pfade |
| WP-13 Vollständige Abnahmematrix | nicht pauschal PASS; Matrix in Abschnitt 4 |
| WP-14 Dokumentation und CI | Dokumentation PASS; finale CI NOT TESTED |
