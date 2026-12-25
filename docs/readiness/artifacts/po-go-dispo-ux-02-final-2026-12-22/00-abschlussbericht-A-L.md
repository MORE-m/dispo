# PO-GO DISPO-UX-02 – Abschlussbericht A–L

**Datum:** 2026-12-22  
**PR:** [#321](https://github.com/MORE-m/dispo/pull/321) MERGED  
**Feature-HEAD:** `39429e41534b0cd9e7ecce7a9f88617efd72615a`  
**Merge-SHA:** `f2b6a7bc77167ba15e34e743de02ffb4059d9bc6`  
**Staging:** `https://staging.dispo.more-marketing.de` · DB `spn26jz7_dispo_staging`  
**Masterplan:** `1.9.22`  
**Phase 5:** weiter `IN_PROGRESS` · **nicht** ACCEPTED  
**Phase 6:** **nicht** freigegeben  

**Sicherung 2026-12-25:** Dieser operative Bericht bleibt der Nachweis vom 22.12.2026. Abschnitt L ist historisch. Die einzige verbindliche Phase-5-Freigabevorlage ist [`01-phase5-freigabevorlage.md`](01-phase5-freigabevorlage.md). Lesende Nachprüfung von Release, Migration, Backup und Bestand: [`02-readonly-nachpruefung-2026-12-25.md`](02-readonly-nachpruefung-2026-12-25.md).

Der frühere Review-Bericht `dispo-ux-02-period-2026-12-18/03-abschlussbericht.md` mit HEAD `79aa2f1a` und CI `50665212832` ist historisch.

---

## A. FINAL-01…03 und Regressionstests

### FINAL-01 – Produktionspositionen und Auftragsabschluss

- `DispoOrderCampaignPeriodDeriver` bleibt auf Medienpositionen beschränkt.
- `DispoOrderCompletionReadiness::checkInvoiceEndMonths()` überspringt Produktions-/Zusatzkosten ohne eigenen Einsatzzeitraum.
- Medienpositionen mit konkretem Zeitraum behalten die Pflicht „Rechnung per Ende“.
- Keine neue automatische Rechnungsmonatsregel.

Nachweise:

| Lauf | Ergebnis |
|---|---|
| Feature `DispoUx02FinalIntegrationTest` FINAL-01 | PASS |
| Live-Staging Radio+Flight+Produktion Submit ohne Zeitraumfehler | PASS (`DA-2026-00037-01`, danach bereinigt) |
| Isolierte Restore-Kopie: gleicher Auftrag bis **Abgeschlossen** ohne Admin-Override | PASS (`FINAL-01-production-completed.png`) |
| Vier-Augen: Ersteller kann nicht selbst freigeben | PASS |

### FINAL-02 – OA-Flight und Abschlussvalidierung

- `OperationalFlightContract::collectMissingFlightMessages()` prüft den effektiven Positionszeitraum.
- Bereits hinterlegter Calc-Flight gilt als übernommen; operative Felder müssen nicht erneut gefüllt werden.
- Nachträglich gesetzter operativer Zeitraum bleibt maßgeblich.
- Unbekannter Zeitraum bleibt begründet einreichbar.
- OA-Gates vor disponiert/abgeschlossen bleiben erhalten.

Nachweise:

| Lauf | Ergebnis |
|---|---|
| Lokaler Browser FINAL-02 | PASS |
| Live-Staging OA ohne Zeitraum/Ausnahme: Submit abgelehnt | PASS |
| Isolierte Restore-Kopie: hinterlegter Calc-Flight 01.04.–30.04.2027 bis **Abgeschlossen**, operative Felder leer, Status „Kalkulationszeitraum übernommen“ | PASS |

**Finding (kein Merge-Rollback):** Der OA-/Social-Wizard rendert die Calc-Flight-Felder weiterhin nicht (`!isTkpPosition && !isFreePosition && !isSocialMedia`, Bestand seit 2026-11-17). Schema liefert `position_flight_period` sichtbar. Auf der Restore-Kopie wurde der Calc-Flight deshalb über den bestehenden `CalculationWriter`-Vertrag hinterlegt und danach ausschließlich im Browser bis zum Abschluss geführt. Ohne hinterlegten Zeitraum bleibt die Einreichung fail-closed.

### FINAL-03 – Persistenz und Revision

- Calc-Header `campaign_period` wird serverseitig aus den gespeicherten Positionen persistiert und beim Lesen daraus geliefert.
- Keine neuen redundanten Zeitraumfelder.
- Revision behält operative Flights und Ausnahmehistorie gemäß bestehendem Vertrag.
- Keine Rückschreibung in die Quellkalkulation.

Regression: `DispoUx02FinalIntegrationTest` FINAL-03 PASS; Staging Save/Reopen und Dispo-Übernahme PASS.

---

## B. Finaler PR-HEAD, Merge-SHA und CI

| Item | Stand |
|---|---|
| PR #321 | MERGED 2026-12-22T14:30:16Z |
| Feature-HEAD | `39429e41534b0cd9e7ecce7a9f88617efd72615a` |
| Pre-Merge-CI | [`51071985998`](https://github.com/MORE-m/dispo/actions/runs/51071985998) SUCCESS (`ci` / `mysql` / `e2e-spt008`) |
| Merge-SHA | `f2b6a7bc77167ba15e34e743de02ffb4059d9bc6` |
| Post-Merge-CI | [`51082832909`](https://github.com/MORE-m/dispo/actions/runs/51082832909) SUCCESS (`ci` / `mysql` / `e2e-spt008`) |
| Security-/PHPStan-Ausnahmen | keine |

Lokale MariaDB-Pest: 2 vorbestehende Abweichungen gegenüber GitHub-MySQL (`DROP CHECK field_set_assignment_target_xor`; Default-Literal `'NULL'` vs `null` in `SwfTrailerCatalogMigrationTest`). GitHub-Job `mysql` ist maßgeblich und SUCCESS. Hostnahe Migration 87→88 auf Restore-Kopien PASS; Staging-MariaDB 11.8 hat Migration 88 angewandt.

PERIOD-T01…24 und die zwölf UX-02-Browsertests bleiben erhalten. Nach FINAL-01…03 nur die betroffenen Abschluss-/OA-/Persistenzpfade erneut geprüft.

---

## C. Lokale Release-Aktivierung

| Schritt | Nachweis |
|---|---|
| `dispo-main` | `f2b6a7bc77167ba15e34e743de02ffb4059d9bc6` |
| Backup `dispo_mat_core` | `~/dispo-local-backups/dispo-ux-02-final-20261222/local/dispo_mat_core-20261222T154200Z.sql` SHA256 `a3bfd5050309fa14b521ecd79e957f56768a633c7e4c0c3000177ba752c4c5e8` |
| Isolierter Restore | `dispo_mat_core_restore_ux02_20261222` · 87 Migrationen vor Probe |
| Restore-Migration | 87→88 · letzte Migration `2026_12_18_123403_add_period_unknown_exception_to_positions` |
| Live-Migration `dispo_mat_core` | 88 · Calc 14 · Dispo 15 · CRM 3460 · Users 8 |
| Frontend | `public/build/manifest.json` vorhanden |
| Testdatenbereinigung lokal | nicht ausgeführt |
| DB-Kopie Lokal→Staging | nicht ausgeführt |

Worktrees und lokale Änderungen außerhalb des Release-Checkouts blieben unangetastet.

---

## D. Staging-Deployment und Migrationen

| Item | Stand |
|---|---|
| Ausgang | zuletzt `e96ca6ab`; Migration 87 bereits angewandt |
| Zielrelease | `f2b6a7bc77167ba15e34e743de02ffb4059d9bc6` |
| Migration 87 | nicht erneut ausgeführt, Eintrag belassen |
| Neue Migration | `2026_12_18_123403_add_period_unknown_exception_to_positions` |
| Endstand | **88** Migrationen |
| `migrate:fresh` / Seeds / Tabellenersatz | nicht ausgeführt |
| Backend+Frontend | gleicher Release |
| `APP_KEY` / `.env` / Storage | erhalten |
| `config:cache` über `/www/...` | nicht ausgeführt · `CONFIG_CACHED=no` |
| HTTPS Login | 200 |
| HTTP→HTTPS | 301 |
| `APP_DEBUG` | false |
| `MAIL_MAILER` | log |
| robots.txt | `Disallow: /` |
| `X-Robots-Tag` | `noindex, nofollow` (nach rsync aus Pre-Deploy-Backup wiederhergestellt) |

Pre-Deploy-Restore-Kopie `dispo_staging_restore_ux02_20261222`: 87 Migrationen, 3 Calc, 5 Dispo.

---

## E. Backup, Restore und Bestandsschutz

### Pre-Deploy

| Artefakt | Wert |
|---|---|
| Host-Backup | `/files/dispo-staging/backups/20261222T154311Z-ux02-final/` |
| Dump SHA256 | `e3d73794aedefc2cfd546f54598c9fe718fa6a030ce9089b571f6b70be8db4cc` |
| Restore-Nachweis | 87 Migrationen · Calc 3 · Dispo 5 · CRM 3486 |

### Pre-Cleanup

| Artefakt | Wert |
|---|---|
| Host-Backup | `/files/dispo-staging/backups/20261222T162028Z-ux02-precleanup/` |
| Dump SHA256 | `03b8dd003c353021b3a4f75c8db0602adfd5fe1bb4762897a1f521068bf240b6` |
| Restore-Nachweis lokal | `dispo_staging_precleanup_ux02_20261222` · 88 / 16 / 15 / CRM 3499 |

### Fingerprints nach Cleanup = Pre-Deploy

Inventories, Logos, Influencer inkl. Zuordnungen, Social-Preislisten inkl. Status/Revision, Booster, Zusatzbereich-Policies, Users, CRM 3486, K-23/K-27/K-28, Dispos DA-2026-00023-01 / 00027-01/02 / 00028-01/02, Snapshots 37: **unverändert**.

K-23 und K-27 `lock_version=1`.

---

## F. DISPO-UX-02 Staging-Browsernachweise

Marker: `UX02-FINAL-20261222`. Alle Läufe durch Cursor. PO-Stammdaten unverändert.

| ID | Nachweis | Ergebnis |
|---|---|---|
| A | Drei Werbemittel 01.03.–14.03. / 08.03.–21.03. / 20.03.–28.03.2027 → 01.03.–28.03.2027; Save/Reopen; Dispo-Übernahme; Logo Radio Hamburg; Zeitstempel | PASS |
| B | Manueller Positionszeitraum 10.03.–22.03.2027 Save/Reopen | PASS |
| C | Submit ohne Zeitraum abgelehnt; Ausnahme ohne Begründung abgelehnt; Ausnahme mit Begründung einreichbar | PASS |
| D | Kampagne und Produkt/Titel; RE-Pflicht; nach RE-Setzen einreichbar | PASS |
| E | Radio+Flight+Produktion Submit ohne künstliche Produktions-Zeitraumpflicht; Vier-Augen | PASS |
| F | OA Calc/Dispo, kompakte Karte mit Logo; Submit ohne Zeitraum/Ausnahme abgelehnt | PASS |
| G | Social ohne Auto-Zeitraum; kompakte Social-Karte | PASS |
| H | Rechnung per Ende manuell, keine Vorbelegung; fehlender Monat blockiert Abschluss | PASS auf Restore-Kopie |
| I | FINAL-01 Abschluss ohne Override | PASS auf Restore-Kopie |
| J | FINAL-02 Abschluss ohne erneute Zeitraum-Eingabe, sobald Calc-Flight hinterlegt ist | PASS auf Restore-Kopie |

Live-Staging konnte Vier-Augen-Abschluss nicht mit demselben Admin fahren. Deshalb Abschlussnachweise auf der isolierten Restore-Kopie, ohne Mitarbeiterkonten auf Staging.

---

## G. Screenshots der finalen Dispo-Oberfläche

Ablage: `docs/readiness/artifacts/po-go-dispo-ux-02-final-2026-12-22/screenshots/`

- `G-staging-calc-derived-period-full.png` – abgeleiteter Kampagnenzeitraum 2027-03-01–2027-03-28
- `G-staging-dispo-spot-position.png` – kompakte Spot-Karte mit Logo und Positionszeitraum
- `G-staging-dispo-oa-position.png` – kompakte OA-Karte
- `G-staging-dispo-social-position.png` – kompakte Social-Karte
- `G-staging-dispo-production-lines.png` – Produktion ohne eigenen Einsatzzeitraum
- `FINAL-01-production-completed.png` / `FINAL-02-oa-complete-without-reentry.png`

---

## H. AT-09 / AT-11 / AT-20

### AT-09 – PASS

Isolierte Restore-Kopie, keine Preislistenänderung:

- Basis-TKP 10 unter Mindest-TKP 14: Speichern möglich, Hinweis Unter-Minimum, Sonderfreigabe, Vier-Augen, Freigabe durch zweiten Clone-Admin.
- OA-Festpreis 5.000: Speichern möglich, Sonderfreigabe immer erforderlich, Freigabe durch zweiten Clone-Admin.

### AT-11 – teilweise / weiter `NEEDS_SUPPLEMENT`

- Reguläre Spotproduktion: Menge 1, Listenpreis 600,00 € read-only.
- UI bietet weder Typ „Sonstiges“ noch Überschreibung mit Begründung/Sonderfreigabe für den regulären Produktionspreis.
- Social-Zusatzkosten kennen „Sonstiges“ mit freiem Einzelpreis; das ersetzt PRO-005 für Spotproduktion nicht.

Keine Stammdaten- oder Preisänderung.

### AT-20 – PASS

Live-Staging:

- Reine Ansicht von K-23, DA-2026-00023-01, K-27, DA-2026-00027-01: Audit unverändert (`max_id=4004`).
- Kommentar auf Testauftrag: `dispo_order.comment.created`.
- Export Testauftrag DA-2026-00029-01: `dispo_order.spot_planning.exported`.
- Upload+Download Kundenbestätigung: `dispo_order.upload.created` / `dispo_order.upload.downloaded`.

---

## I. Testdatenbereinigung

Gelöscht auf Staging:

- K-2026-00029…00041 und zugehörige Dispos DA-2026-00029-01…00041-01
- 13 provisorische CRM-Konten `UX02-FINAL-20261222*`
- Test-Upload und Kommentar der Testaufträge
- 12+ Test-Snapshots vom 22.12.; Snapshot-Count wieder 37

Belassen:

- K-23 / K-27 / K-28 und deren Dispos
- Audit-Historie der Testläufe
- Nummernkreis Kalkulation `last_seq=41` (nächste Nummer K-2026-00042)

Nach Cleanup: Calc 3 · Dispo 5 · CRM 3486 · Users 3 · Migration 88.

---

## J. Masterplan

Fortschreibung auf `1.9.22`. DISPO-UX-02 gemerged, lokal aktiviert, Staging deployed. Phase 5 bleibt `IN_PROGRESS`. Phase 6 nicht freigegeben.

---

## K. Verbleibende tatsächliche Blocker und PO-Entscheidungen

1. **S7-PO-04** – OA-Preislistenrevisionen 2026/2027; keine operative Änderung ohne PO-GO.
2. **Automatische Vorbelegung Rechnung per Ende** – Varianten A–D weiter offen; Ist bleibt manuell (C).
3. **UI-STALE-01** – nicht reproduziert, weiter OPEN.
4. **CRM-Nachweis** – Import ausschließlich manuell durch den PO.
5. **OA/Social-Wizard ohne Calc-Flight-Felder** – FINAL-02-Übernahme wirkt, sobald ein Calc-Flight gespeichert ist; die Ersterfassung im OA-/Social-Wizard fehlt.
6. **AT-11 / PRO-005** – reguläre Produktionspreisüberschreibung und Spot-Typ Sonstiges in der aktuellen UI nicht vorhanden.
7. **Formale Phase-5-Abnahme** – ausstehend.

---

## L. Konsolidierte Vorlage zur formalen Phase-5-Abnahme

Der PO kann Phase 5 formal abnehmen, wenn folgende Punkte bewusst entschieden sind:

- [ ] DISPO-UX-02 inkl. FINAL-01…03 auf Staging `f2b6a7bc` fachlich bestätigt
- [ ] Finding OA/Social-Wizard ohne Calc-Flight-Felder akzeptiert oder als Folgeauftrag priorisiert
- [ ] AT-09 und AT-20 als nachgezogen bestätigt; AT-11/PRO-005 akzeptiert als Teilscope oder Folgeauftrag
- [ ] S7-PO-04 entschieden oder bewusst zurückgestellt
- [ ] Rechnung-per-Ende-Vorbelegung A–D entschieden oder Variante C bestätigt
- [ ] UI-STALE-01 bestätigt oder weiter OPEN belassen
- [ ] CRM-Import durch den PO nachgewiesen oder weiter OPEN belassen
- [ ] Testdatenbereinigung UX02 bestätigt
- [ ] Phase 5 ACCEPTED **oder** weiter IN_PROGRESS
- [ ] Phase 6 weiterhin **nicht** freigegeben, bis Phase 5 ACCEPTED

**STOP.** Kein CRM-Import. Keine OA-Preislistenänderung. Keine automatische Fakturierungsregel. Keine Mitarbeiterkonten. Keine Mitarbeitertests. Keine Produktionsänderungen. Kein MDT-Apply. Kein erneuter Stammdatentransfer.
