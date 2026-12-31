# PO-PRE-UAT-UX-03 – Abschlussbericht Final Gate, Merge und Staging

**Stand:** 31.12.2026  
**Auftrag:** Letzte technische Korrekturen, bedingter Merge von PR #332 und Staging-Abnahme  
**Produktion:** nicht ausgeführt  
**Mitarbeiter-UAT:** nicht gestartet  
**Staffel 2027:** nur gelesen, nicht verändert  
**GLB-14:** bleibt offen  

## 1. Letzte Korrekturen und Nachweise

- Produktions-S-Zeilen im Spot-Dispoauftrag speichern das tatsächlich verwendete Preisjahr (`DispoOrderSnapshotMapper::productionFromLine`).
- Standardangebote mit Produktion: Listenpreis wird bei Jahreswechsel neu aufgelöst; individuelle Preise verlangen Bestätigung.
- Historische freie Position ohne Preisjahr: Öffnen zeigt `Preisjahr fehlt`; Speichern erst nach bewusster Jahreswahl.
- Flugzeitraum-Ausnahme: Playwright lokal 10/10 PASS; Staging-Vorschau auf `K-2026-00056` ungespeichert geprüft.
- Production-npm-Audit: `ws` auf `8.23.4` gepinnt, ohne fachliche Erweiterung.
- Veraltete Aussagen in den Berichten vom 29.12. und 30.12.2026 sind als historisch gekennzeichnet.

## 2. Finaler PR-HEAD, Merge und CI

| Nachweis | Wert |
|---|---|
| PR | [#332](https://github.com/MORE-m/dispo/pull/332) MERGED 31.12.2026 11:23:30Z |
| Finaler PR-HEAD | `8da3a6763697df6fc2d518911dc9ee738130f77d` |
| Pre-Merge-CI | Lauf `52939370239` – `ci` / `mysql` / `e2e-spt008` PASS |
| Merge-SHA | `578d6bbcd03921b86c4aee4a7626a171b2665657` |
| Post-Merge-CI | Lauf `52955772710` – `ci` / `mysql` / `e2e-spt008` PASS |

Merge gemäß Projektstandard als Merge-Commit.

## 3. Backup und Migrationsgeneralprobe

Vorheriger Staging-Stand: Release `ddcd7ed0`, 92 Migrationen, MariaDB 11.8.9.

| Nachweis | Wert |
|---|---|
| Backup | `/files/dispo-staging/backups/20261231T112456Z-po-pre-uat-ux-03/spn26jz7_dispo_staging.sql` |
| Größe | 13706081 Bytes |
| SHA-256 | `761ee51e8d6fcd889f32a122d1f8acc8ab343904606435f274bd6e5da5dfd5f2` |
| Restore | MariaDB 11.8.10, 92 Migrationen, Calc 2, Dispo 4, Benutzer 4, CRM 3501, Preislisten 17/1074, Produktionslisten 17, Staffeln 2/8 |
| Generalprobe | isolierte Kopie `dispo_staging_rehearsal_ux03`, Migration 92 → 93, letzte Migration `2026_12_30_150000_po_pre_uat_ux_03_final_production` |
| Bestand nach Generalprobe | Staffeln, Produktionspreise, K-54/K-55 unverändert; bestehende Produktionszeile `price_source=list`; historische Positionen ohne spekulatives Preisjahr |

Kein Datenbanktransfer von Lokal nach Staging.

## 4. Staging-Deployment

| Nachweis | Wert |
|---|---|
| Deploy-SHA | `578d6bbcd03921b86c4aee4a7626a171b2665657` |
| Release-Tarball SHA-256 | `e66ce4f1ab036242152c884f91aa1fdfca24aaf69e4ba4db661bd6d2baac80fc` |
| Migrationen | **93** |
| Login | HTTP 200, `X-Robots-Tag: noindex, nofollow` |
| `.env` / `APP_KEY` | Hashes unverändert |

## 5. Staging-Abnahmematrix (Preisjahr 2027)

Geprüft mit Staging-Admin und der aktiven Staffel 2027 `112 / 108 / 100 / 95`.

| Prüfpunkt | Ergebnis |
|---|---|
| Radio Hamburg Werbespot 20s, 2027, Durchschnitt, Index 108 | Media 13.392,00; Produktion Liste 600 + individuell 40; Gesamt 14.032,00 |
| Kalender | Produktion bleibt 640; ungespeicherte Vorschau verworfen |
| Festpreis | Media-Festpreis 10.000 + Produktion 640 = 10.640; keine Doppelberechnung |
| Mehrere Produktionsleistungen | Spotproduktion und Sonstiges getrennt |
| Standardproduktionspreis | Listenpreis 600 |
| Individueller Preis ohne Liste | OA 250, Podcast 85, Events 120 |
| Abweichung vom Listenpreis | 550 mit Begründung und Sonderfreigabe; ungespeichert zurückgesetzt |
| Rabatt / AE | 10 % und 15 % nur auf Media; Produktion bleibt 640 |
| Live-Kalkulationsübersicht | Admin sieht Media N/N und Produktion N/N getrennt |
| Standardangebot mit Produktion | `SA-2026-00001` veröffentlicht; Übernahme nach `K-2026-00057` mit Bestätigung des individuellen Preises |
| Preisjahrwechsel | 2027 → 2026: Media 11.760 / Index 105; Produktion Liste 600 bleibt |
| Speichern und Wiederöffnen | `K-2026-00056` 14.032,00 und `K-2026-00058` 5.850,00 |
| Dispoübernahme | `DA-2026-00056-01`: S-Zeilen `price_year=2027`, Quelle `list` / `individual` |
| Flugzeitraum-Checkbox und Begründung | Ausnahme blendet Daten aus und verlangt Begründung |
| Spotlängenindex 2026/2027 | unverändert |
| Nicht freigegebene Werbemittel | OA-Dropdown nur 5 Kernmedien; `native_ad` fehlt; RH-Dropdown ohne OA-Medien |
| Jobspot 2027 | Index 100, Listenproduktion 600 bleibt |
| Social | vorhandene Produktionszeilen als Social-Media-Produktion 600 und Sonstiges 40 übernommen; ungespeichert |

Browser-Stichproben: Werbespot, Jobspot, Online Audio, Podcast, Events, Social-Zusatzkosten. Weitere freigegebene Radio-Profile nutzen denselben Produktionseditor; nicht jedes Profil wurde einzeln gespeichert.

## 6. Vorher-/Nachher-Vergleich

Vergleich der Restore-Kopie (Stand vor Deploy) mit dem Staging-Bestand nach Abnahme, SHA-256 über Tabellenexport:

| Bestand | Vorher = Nachher |
|---|---|
| Spotlängenindex 2026 | `110 / 105 / 100 / 95` |
| Spotlängenindex 2027 | `112 / 108 / 100 / 95` |
| Band-Export | `b29479a2e3232deda010248d2c5ce6351a620d67d8e5c2d75f116f11628fd0e2` |
| Produktionspreislisten | `39df67a3bef6a5cfb20947bd79f8d4da7b91c525d301ca40fad93856a53c98d7` |
| Werbepreislisten | `d2ba4dee3bb2d34f9464a4d8a1075b4f3dd52d74422d42c0a9ad9928a595e9a8` |
| Preislistenpositionen | `435bd3ae9e4fcbcc87b06412749fd8014f8d27e8e9edaa7bb4d64f46b38f1ac1` |
| Benutzer | `9d21dff07a0739e96ef834526f9de812da4ea6de01ec87d54eb022ca80ee5723` |
| `K-2026-00054` / `K-2026-00055` | `15792.00` / `15964.75` unverändert |

CRM 3501 → 3502 nur durch den in dieser Abnahme erzeugten vorläufigen Kunden `UX-03-ACC-SA-Kunde`.

## 7. Testdaten

Keine pauschale Bereinigung, kein Nummernkreis-Reset. Als Nachweis belassen:

- bereits vor dem Deploy vorhandene `K-2026-00054` und `K-2026-00055` sowie die Restore-Dispos **4**
- `K-2026-00056`, `K-2026-00057`, `K-2026-00058`
- `SA-2026-00001`
- `DA-2026-00056-01`
- vorläufiger CRM-Datensatz `UX-03-ACC-SA-Kunde`

## 8. Screenshots

Ordner `docs/readiness/artifacts/po-pre-uat-ux-03-2026-12-31/screenshots/`:

Pre-Merge lokal:

- `legacy-free-position-preisjahr-fehlt.png`
- `legacy-free-position-preisjahr-2026-reopen.png`
- `standardangebot-uebernahme-bestaetigungshinweis.png`
- `dispo-uebernahme-s-zeilen-nach-fix.png`

Staging-Abnahme:

- `staging-rh-2027-produktion-liste.png`
- `staging-rh-2027-rabatt-ae-produktion.png`
- `staging-rh-2027-listenpreis-abweichung.png`
- `staging-k56-gespeichert.png`
- `staging-k56-wiedergeoeffnet.png`
- `staging-k56-kalender-produktion.png`
- `staging-k56-festpreis-produktion.png`
- `staging-k56-flugzeitraum-ausnahme.png`
- `staging-k56-preisjahr-2026-vorschau.png`
- `staging-sa-2026-00001-veroeffentlicht.png`
- `staging-k57-sa-uebernahme-bestaetigung.png`
- `staging-k57-preisjahr-2026.png`
- `staging-da-2026-00056-01.png` – CRM-Kundenname in der Repository-Fassung redigiert
- `staging-oa-2027-produktion-individuell.png`
- `staging-podcast-2027-produktion-individuell.png`
- `staging-events-2027-produktion-individuell.png`
- `staging-oa-medien-freigabe.png`
- `staging-rh-werbemittel-freigabe.png`
- `staging-jobspot-2027-produktion-liste.png`
- `staging-jobspot-2027-konditionen-liste.png`
- `staging-social-zusatzkosten-uebernommen.png`

## 9. Verbleibende Blocker

- Produktion nicht freigegeben
- Mitarbeiter-UAT nicht gestartet
- GLB-14: fachliche PO-Abnahme der Staffel 2027 offen
- Live-Login mit Verkäuferkonto weiterhin offen; Staging hat nur Admin-Konten
- Formale Phase-5-Gesamtabnahme `OPEN`
- Keine weiteren funktionalen Erweiterungen in diesem Auftrag
