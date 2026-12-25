# DISPO-UX-02 – Lesende Nachprüfung 2026-12-25

**Auftrag:** Abschlussdokumentation, keine neuen Produkttests, kein Deployment.  
**Methode:** GitHub unabhängig gelesen; lokal und Staging nur gelesen.  
**Operativer Bericht:** [`00-abschlussbericht-A-L.md`](00-abschlussbericht-A-L.md)  
**Phase 5:** `IN_PROGRESS` · **nicht** ACCEPTED  
**Phase 6:** **nicht** freigegeben  

Erfolgreiche Läufe vom 22.12.2026 wurden nicht wiederholt.

---

## 1. GitHub

| Item | Unabhängig bestätigt 25.12.2026 |
|---|---|
| PR #321 | MERGED 2026-12-22T14:30:16Z |
| Feature-HEAD | `39429e41534b0cd9e7ecce7a9f88617efd72615a` |
| Merge-SHA / `origin/main` | `f2b6a7bc77167ba15e34e743de02ffb4059d9bc6` |
| Pre-Merge-CI `51071985998` | SUCCESS · Jobs `ci` / `mysql` / `e2e-spt008` |
| Post-Merge-CI `51082832909` | SUCCESS · Jobs `ci` / `mysql` / `e2e-spt008` |

---

## 2. Lokales Release

| Item | Ist 25.12.2026 |
|---|---|
| `dispo-main` HEAD | `f2b6a7bc77167ba15e34e743de02ffb4059d9bc6` |
| DB | `dispo_mat_core` |
| Migrationen | **88** · letzte `2026_12_18_123403_add_period_unknown_exception_to_positions` |
| Calc / Dispo / CRM / Users | 14 / 15 / 3460 / 8 |
| Inventare / Logo-Pfade | 14 / 14 |
| Frontend | `public/build/manifest.json` vorhanden |
| Backup | `~/dispo-local-backups/dispo-ux-02-final-20261222/local/dispo_mat_core-20261222T154200Z.sql` |
| Backup SHA256 | `a3bfd5050309fa14b521ecd79e957f56768a633c7e4c0c3000177ba752c4c5e8` |
| Restore-Kopie `dispo_mat_core_restore_ux02_20261222` | vorhanden · jetzt 88 Migrationen nach damaliger Probe 87→88 |

Lokale Testdatenbereinigung auf `dispo_mat_core` wurde am 22.12. bewusst nicht ausgeführt. Lokale Influencer-/Social-Bestände sind nicht der Staging-PO-Bestand.

---

## 3. Staging-Release

| Item | Ist 25.12.2026 |
|---|---|
| URL | `https://staging.dispo.more-marketing.de` |
| `RELEASE_SHA.txt` | `f2b6a7bc77167ba15e34e743de02ffb4059d9bc6` |
| DB | `spn26jz7_dispo_staging` |
| Migrationen | **88** · letzte `2026_12_18_123403_add_period_unknown_exception_to_positions` |
| HTTPS `/login` | 200 |
| HTTP→HTTPS | 301 |
| `APP_DEBUG` | false |
| `MAIL_MAILER` | log |
| Maintenance | nein |
| robots.txt | `Disallow: /` |
| `X-Robots-Tag` | `noindex, nofollow` |

---

## 4. Backup und Restore

| Artefakt | Nachweis 25.12.2026 |
|---|---|
| Pre-Deploy Host | `/files/dispo-staging/backups/20261222T154311Z-ux02-final/` vorhanden |
| Pre-Deploy Dump SHA256 | `e3d73794aedefc2cfd546f54598c9fe718fa6a030ce9089b571f6b70be8db4cc` · lokal und Host identisch |
| Pre-Cleanup Host | `/files/dispo-staging/backups/20261222T162028Z-ux02-precleanup/` vorhanden |
| Pre-Cleanup Dump SHA256 | `03b8dd003c353021b3a4f75c8db0602adfd5fe1bb4762897a1f521068bf240b6` · lokal und Host identisch |
| Restore-Nachweis Pre-Deploy 22.12. | 87 Migrationen · Calc 3 · Dispo 5 · CRM 3486 |
| Restore-Kopie heute `dispo_staging_restore_ux02_20261222` | 88 Migrationen · Calc 11 · Dispo 13 · CRM 3494 · nach der Probe migriert und für isolierte Abschlussnachweise verwendet |
| Restore-Nachweis Pre-Cleanup | Kopie `dispo_staging_precleanup_ux02_20261222` · 88 / 16 / 15 / CRM 3499 · unverändert gegenüber Bericht |

Die Restore-Nachweise vom 22.12. bleiben gültig. Die Pre-Deploy-Kopie ist kein unveränderter Snapshot mehr.

---

## 5. Bestandsschutz PO-Stammdaten Staging

Lesend bestätigt, ohne Schreibzugriff:

| Bereich | Ist 25.12.2026 | Bewertung |
|---|---|---|
| Inventarlogos | 14 Dateien, SHA256 identisch zum Nachweis 22.12. und lokal↔Staging | unverändert |
| Influencer | 10 · Zuordnungen 11 / 10 | unverändert |
| Social-Preislisten | 47 · 44 active / 3 archived | unverändert |
| Booster-Preislisten | 13 · 11 active / 2 draft | unverändert |
| Zusatzbereich-Policies | 23 | unverändert |
| CRM | 3486 Accounts · 3 Imports · letzter Apply 02.12.2026 · 0 provisional | unverändert · kein neuer PO-Import |
| Users | 3 | Anzahl unverändert |
| OA-Listen S7 | Liste 4/2026 Rev.1 active 41 Items · Liste 5/2027 Rev.1 active 41 Items | unverändert · keine operative Freigabe |

K-23 und K-27 `lock_version=1`. K-28 `updated_at` weiter 2026-12-17, `lock_version=1`.

---

## 6. Bewegungsdaten nach dem Bericht 22.12.

Der operative Bericht nannte nach UX02-Cleanup: Calc 3 · Dispo 5 · Snapshots 37.

Lesend am 25.12.2026:

| Bestand | Ist |
|---|---|
| Kalkulationen | 3 · K-2026-00023 / 00027 / 00028 |
| UX02-Marker-Kalkulationen | 0 |
| Dispos | **6** · zusätzlich `DA-2026-00028-03` (id 38) |
| `DA-2026-00028-03` | aus geschütztem K-2026-00028 · Admin user_id 1 · 2026-12-22 16:25:11 · Status `draft` · Audit `dispo_order.created` id 4009 |
| Snapshots | **39** · neu id 163/164 zu `DA-2026-00028-03` |
| Audit max | 4010 · zusätzlich `user.admin.updated` auf User 4 am 2026-12-23 12:46:24 |
| Nummernkreis Kalkulation | `last_seq=41` |

Die UX02-Markerbereinigung ist nachvollziehbar. `DA-2026-00028-03` lag außerhalb des Cleanup-Filters, weil K-28 geschützt blieb. In diesem Auftrag keine Löschung.

Klassifikation: Restbewegung / unvollständige Bereinigung relativ zum Bericht, kein Produktfehler.

---

## 7. FINAL-01…03

Keine Wiederholung. Abschluss mit vorhandener Evidenz aus dem operativen Bericht:

| ID | Evidenz | Status |
|---|---|---|
| FINAL-01 Produktionsabschluss | Feature-Test PASS; Live-Staging Submit ohne Zeitraumfehler; Restore-Kopie bis Abgeschlossen ohne Override; Screenshot `FINAL-01-production-completed.png` | `VERIFIED` |
| FINAL-02 OA-Abschluss | Live-Staging Submit ohne Zeitraum/Ausnahme abgelehnt; Restore-Kopie mit hinterlegtem Calc-Flight bis Abgeschlossen; Screenshot `FINAL-02-oa-complete-without-reentry.png` | `VERIFIED` mit Finding |
| FINAL-03 Revision/Persistenz | Feature-Test PASS; Staging Save/Reopen und Dispo-Übernahme | `VERIFIED` |

Finding FINAL-02: OA-/Social-Wizard zeigt die Calc-Flight-Felder weiter nicht. Übernahme wirkt, sobald ein Calc-Flight gespeichert ist. Ohne Zeitraum bleibt Submit fail-closed.

---

## 8. AT-09 / AT-11 / AT-20

| AT | Status 25.12.2026 | Evidenz | Fehlend |
|---|---|---|---|
| AT-09 | PASS / `FULLY_EVIDENCED` | Restore-Kopie: Unter-Mindest-TKP speicherbar, Sonderfreigabe, Vier-Augen; OA-Festpreis 5.000 immer Sonderfreigabe. Screenshots `AT-09-*` | kein Staging-Mitarbeiterlauf; nicht erforderlich für diesen Nachweis |
| AT-11 | `NEEDS_SUPPLEMENT` | Spotproduktion Menge 1, Listenpreis 600 read-only. Screenshot `AT-11-spot-production-readonly.png` | PRO-005: Spot-UI ohne Typ Sonstiges und ohne reguläre Preisüberschreibung mit Begründung/Sonderfreigabe. Social-Sonstiges ersetzt das nicht |
| AT-20 | PASS / `FULLY_EVIDENCED` | Live-Staging: Ansicht ohne Audit-Anstieg; Kommentar, Export, Upload, Download protokolliert. Screenshots `AT-20-*` | keine |

AT-11 ist nach der Probe nicht nur ein fehlender Test. Der Katalogweg PRO-005 ist in der Spot-UI nicht vorhanden.

---

## 9. STOP dieses Laufs

Kein Deployment. Keine OA-Preislistenänderung. Kein CRM-Import. Keine Änderung an PO-Stammdaten. Keine Mitarbeitertests. Keine Produktionsänderung. Keine Testdatenlöschung. Phase 5 nicht ACCEPTED. Phase 6 nicht freigegeben.
