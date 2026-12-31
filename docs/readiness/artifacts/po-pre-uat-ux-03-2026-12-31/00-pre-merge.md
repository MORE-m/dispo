# PO-PRE-UAT-UX-03 – Letzte technische Korrekturen vor Merge

**Stand:** 31.12.2026  
**Auftrag:** Final Gate vor bedingtem Merge von PR #332  
**Branch:** `feat/po-pre-uat-ux-03`  
**Vorheriger unabhängig verifizierter HEAD:** `a425ffff1617849b31a92b7cce7e5491334cf2ea`  
**Vorherige CI:** Lauf `52780719817` – `ci` / `mysql` / `e2e-spt008` PASS  
**Produktion / Mitarbeiter-UAT:** nicht ausgeführt  
**Staffel 2027:** nicht verändert  

## 1. Korrektur Preisjahr der Spot-Dispo-S-Zeilen

Produktions-S-Zeilen im Spot-Dispoauftrag übernahmen bisher kein Preisjahr. Die Media-Trägerzeile führt das Jahr über die gepinnte Preisliste; die S-Zeile blieb leer.

Korrektur in `DispoOrderSnapshotMapper::productionFromLine`: Die S-Zeile speichert das tatsächlich verwendete Produktionspreisjahr, ohne Neuberechnung.

Reihenfolge:

1. Jahr der gepinnten Produktionspreisliste
2. sonst gespeichertes Free-Position-`price_year`
3. sonst OA-Listenjahr
4. sonst Jahr der Media-Preisliste

Historische freie Positionen ohne Jahr bleiben ohne spekulative Zuordnung.

Lokaler Nachweis nach der Korrektur: `DA-2026-00016-01` aus `K-2026-00016`, Radio Hamburg, S-Zeilen Spotproduktion (`list`) und Sonstiges (`individual`) jeweils `price_year=2026`. Ältere Dispo-Snapshots vor der Korrektur bleiben unverändert.

## 2. Standardangebot mit Produktion bei geändertem Preisjahr

Feature-Nachweis `test_standard_offer_year_change_re_resolves_list_price_and_keeps_individual_confirmation`:

- Übernahme löst den Listenpreis neu auf
- individueller Preis bleibt und verlangt Bestätigung
- Speichern ohne Bestätigung scheitert
- anschließender Jahreswechsel bindet die Produktionsliste des neuen Jahres neu
- individueller Preis bleibt nach bestätigter Übernahme erhalten

Browser lokal: Übernahme von `SA-2026-00001` zeigte den Bestätigungshinweis. Der anschließende Wechsel auf Preisjahr 2027 blieb lokal fail-closed, weil lokal keine Spotlängenindexstaffel 2027 hinterlegt ist. Die Staffel wurde nicht angelegt. Der kontrollierte Jahreswechsel mit vorhandener Staffel ist für die Staging-Abnahme vorgesehen.

## 3. Historische freie Position ohne Preisjahr

Lokal `K-2026-00013`:

- Wiederöffnen zeigte `Preisjahr fehlt`
- bewusst `2026` gewählt
- gespeichert
- erneut geöffnet: Preisjahr `2026`

Feature-Nachweis: Speichern mit Preisjahr `0` scheitert; nach ausdrücklicher Jahreswahl bleibt das Jahr beim Wiederöffnen erhalten.

## 4. Regression Flugzeitraum-Ausnahme

Playwright `playwright.dispo-ux-02-period.config.ts`: **10/10 PASS**.

## 5. Lokale Qualitätsläufe dieses Korrekturschritts

- Pint dirty: PASS
- PHPStan `--memory-limit=1G`: PASS, 0 errors
- `PoPreUatUx03ProductionMatrixTest`: 29 passed
- `PoPreUatUx03*`: 36 passed
- Playwright Flugzeitraum: 10 passed

## 6. Screenshots

- `screenshots/legacy-free-position-preisjahr-fehlt.png`
- `screenshots/legacy-free-position-preisjahr-2026-reopen.png`
- `screenshots/standardangebot-uebernahme-bestaetigungshinweis.png`
- `screenshots/dispo-uebernahme-s-zeilen-nach-fix.png`

## 7. Noch offen vor Merge

> **Historische Kennzeichnung 31.12.2026:** Dieser Abschnitt beschreibt den Stand unmittelbar vor den letzten CI-Läufen. Danach: finaler PR-HEAD `8da3a6763697df6fc2d518911dc9ee738130f77d`, Pre-Merge-CI `52939370239` PASS, Merge `578d6bbcd03921b86c4aee4a7626a171b2665657`, Post-Merge-CI `52955772710` PASS. Siehe [`00-abschlussbericht.md`](00-abschlussbericht.md).

Die drei Pflicht-CI-Gates müssen auf dem endgültigen HEAD nach diesem Commit erfolgreich laufen. Merge und Staging folgen erst danach.
