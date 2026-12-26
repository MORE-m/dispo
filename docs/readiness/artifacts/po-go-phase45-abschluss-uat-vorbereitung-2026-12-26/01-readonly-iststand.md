# Lesender Ist-Stand – 2026-12-26

**Auftrag:** Phase-4/5-Abschluss konsolidieren, kein Deployment, keine Schreibzugriffe.  
**Methode:** GitHub unabhängig gelesen; lokal und Staging nur gelesen.  
**Phase 4:** technisch vollständig nachgewiesen nach CRM-Nachprüfung · zur PO-Abnahme bereit · **nicht** ACCEPTED  
**Phase 5:** weiter `IN_PROGRESS` · **nicht** ACCEPTED  
**Phase 6:** **nicht** freigegeben  

Der Vormittagsstand unten bleibt als damaliger Lesestand erhalten. Der CRM-Stand nach dem PO-Import steht in [`07-crm-import-nachpruefung.md`](07-crm-import-nachpruefung.md).  

Erfolgreiche frühere Testserien wurden nicht wiederholt.

---

## 1. GitHub

| Item | Unabhängig bestätigt 26.12.2026 |
|---|---|
| `origin/main` | `abe1601774bf2749b9ca117a33c74b54849569b5` |
| PR #324 | MERGED · Merge `a9ae8ebd0d951a9002f3a1ebede5e324df5b6657` |
| PR #326 | MERGED · Feature-HEAD `19ab19e1043c1fbf8a1d89f8f07f628817d609bb` · Merge `abe16017` |
| Pre-Merge-CI `51928890937` | SUCCESS · `ci` / `mysql` / `e2e-spt008` |
| Post-Merge-CI `51937344611` | SUCCESS · `ci` / `mysql` / `e2e-spt008` |
| PR #325 Dependabot | OPEN · nicht Teil dieses Auftrags |

---

## 2. Lokales Release

| Item | Ist 26.12.2026 |
|---|---|
| `dispo-main` HEAD | `abe1601774bf2749b9ca117a33c74b54849569b5` · Working Tree clean, folgt `origin/main` |
| DB | `dispo_mat_core` |
| Migrationen | **90** · letzte `2026_12_25_150000_pro_005_production_override_and_other` |
| Calc / Dispo / CRM / Users | 14 / 15 / 3460 / 8 |
| Frontend | `public/build/manifest.json` SHA256 `73b1c9bfc680ae6650db968d625c74d7c3a31bcb08f3043c9346d00ffb3cd2c1` |
| App-Login | `http://127.0.0.1:8000/login` **200** |
| OA-Listen | 4/5 archived 41 · 6/7 active 6 · `assertActivatable` 6/7 PASS |
| Backup | `~/dispo-local-backups/calc-position-identity-hotfix-20261226/local/dispo_mat_core-20261226T113959Z.sql` |
| Backup SHA256 | `c924dad11223b2db1633816a0caff08726c7dde9cd25499a88bad34453d5f7cf` |
| Restore-Kopie `dispo_mat_core_restore_hotfix_20261226` | 90 / 14 / 15 / CRM 3460 / Users 8 |

Lokale Influencer-/Social-Bestände sind nicht der Staging-PO-Bestand. `dispo_mat_core` wurde in diesem Lauf nicht beschrieben.

Die frühere S7-Abweichung lokal≠Staging ist behoben.

---

## 3. Staging-Release

| Item | Ist 26.12.2026 |
|---|---|
| URL | `https://staging.dispo.more-marketing.de` |
| `RELEASE_SHA.txt` | `abe1601774bf2749b9ca117a33c74b54849569b5` |
| DB | `spn26jz7_dispo_staging` |
| Migrationen | **90** · letzte `2026_12_25_150000_pro_005_production_override_and_other` |
| Frontend-Manifest SHA256 | identisch lokal `73b1c9bf…d2c1` |
| HTTPS `/login` | 200 · App-Login · kein `WWW-Authenticate` |
| HTTP→HTTPS | 301 |
| `APP_ENV` | staging |
| `APP_DEBUG` | false |
| `MAIL_MAILER` | log |
| Maintenance | OFF |
| Config-Cache | nein |
| robots.txt | `Disallow: /` |
| `X-Robots-Tag` | `noindex, nofollow` |

Backend-SHA und Frontend-Build gehören zum selben Release. Login-Assets lokal und Staging: `app-zTqk9U_H.css`, `app-BFM_peWV.js`, `login-DT2qpvs0.js`.

Kein erneutes Deployment: der vorgesehene finale Release ist aktiv.

---

## 4. Backup und Restore

| Artefakt | Nachweis 26.12.2026 |
|---|---|
| Pre-Deploy Host | `/files/dispo-staging/backups/20261226T114032Z-hotfix/` |
| Pre-Deploy Dump SHA256 | `7f0df8c2efd210f21772f2f24f47071489d4c3b685d2f0e3f7f14aa40483b015` |
| Restore Pre-Deploy lokal `dispo_staging_restore_hotfix_20261226` | 90 / Calc 10 / Dispo 12 / CRM 3492 / Users 3 |
| Post-Deploy-Accept Dump SHA256 | `2b7576452eeb4d2767aa5cb5c9883be83b9df252533be19ff63036b5f168c562` |
| Restore Accept lokal `dispo_staging_accept_hotfix_20261226` | 90 / 16 / 17 / CRM 3498 / Users 4 · enthält den Restore-Freigeber |
| Pre-Cleanup Host | `/files/dispo-staging/backups/20261226T114919Z-hotfix-precleanup/` |
| Pre-Cleanup Dump SHA256 | `3826177e4643b8aa621e10f89d80126bd14629d96a6963a54fe53d791e97447c` |
| Restore Pre-Cleanup lokal `dispo_staging_precleanup_hotfix_20261226` | 90 / 11 / 13 / CRM 3493 / Users 3 |

Host-Dumps und lokale Dump-Kopien 26.12. erneut SHA256-bestätigt. Restore-Kopien liegen lokal, nicht als Schema auf dem Staging-Host. Die Accept-Kopie ist kein unveränderter Snapshot mehr. Der korrigierte Restore-Freigeber-Lauf steht in [`06-restore-freigeber-email-verified-at.md`](06-restore-freigeber-email-verified-at.md).

---

## 5. S7-PO-04 und Bestandsschutz

Schreibfrei bestätigt:

| Bereich | Staging 26.12. | Bewertung |
|---|---|---|
| OA-Listen | 4/2026 r1 archived 41 · 5/2027 r1 archived 41 · 6/2026 r2 active 6 · 7/2027 r2 active 6 | Option 1 erhalten |
| `assertActivatable` | Liste 6 PASS n=6 · Liste 7 PASS n=6 | unverändert |
| Inventarlogos | 14 Dateien, SHA256 identisch lokal↔Staging und zum Nachweis 26.12. nach Cleanup | unverändert |
| Influencer | 10 · Zuordnungen Inventar 11 / Werbemittel 10 | unverändert |
| Social-Preislisten | 47 · 44 active / 3 archived | unverändert |
| Booster | 13 · 11 active / 2 draft | unverändert |
| Policies | 23 | unverändert |
| Preislisten / Items | 17 / 1074 | unverändert |
| CRM | Vormittag 3486 · nach PO-Import 3500 · 0 provisional | erwartete Importänderung, siehe Abschnitt 7 |
| Users | 3 · zwei aktive Admins, ein inaktiver Admin | unverändert, keine Mitarbeiterkonten |
| Historische Vorgänge | K-23 / K-27 / K-28 `lock_version=1`, `updated_at` unverändert 17.12. | geschützt |

Keine Preislistenbereinigung. Kein MDT-Apply. Keine Stammdatenübertragung.

---

## 6. Bewegungsdaten nach dem Hotfix-Cleanup

Nach dem markierten Cleanup vom 26.12. waren Calc 4 / Dispo 7 dokumentiert. Lesend später am 26.12.:

| Bestand | Ist |
|---|---|
| Kalkulationen | **6** · zusätzlich `K-2026-00050` und `K-2026-00051` |
| Dispos | **10** · zusätzlich `DA-2026-00050-01`, `DA-2026-00050-02`, `DA-2026-00051-01` |
| Konfigurationssnapshots | **53** |
| Audit max | 4046 |
| Nummernkreis Kalkulation | `last_seq=51` |
| Users | **3** |

`K-2026-00051` / `DA-2026-00051-01`: Calc draft, Dispo `at_disposition`, NN 19.943,28, reguläre Freigabe, Rechnungsempfänger Agentur, Zeitraum 08.–19.02.2027. Kein AT11-Marker. Nicht automatisch Testdatum.

Schreibfrei erneut 26.12.2026 vormittags: Release weiter `abe16017`, Migrationen 90, CRM 3486 / 3 Imports / letzter Apply 02.12.2026, 0 Konflikte, 0 provisional. Nachmittags nach PO-Import: CRM 3500 / 5 Imports. In diesem Auftrag keine Löschung. Inventar: [`04-restbewegungen-bereinigungsliste.md`](04-restbewegungen-bereinigungsliste.md).

---

## 7. CRM

Vormittagsstand vor dem PO-Import, unverändert als Historie:

| Item | Ist Vormittag 26.12. |
|---|---|
| Accounts | 3486 |
| Provisional | 0 |
| Imports | 3 |
| Letzter Apply | Import 3 · 02.12.2026 09:27:51 · Status `applied` · 3485 gültige Zeilen · 0 Fehler · 0 Warnungen |
| Vorherige Läufe | Import 1 und 2 · `validated` · nicht angewandt · je 260 Fehlerzeilen |
| Konflikte | 0 |

Nachmittags nach dem PO-Import, schreibfrei nachgeprüft:

| Item | Ist nach Import |
|---|---|
| Accounts | **3500** |
| Provisional | 0 |
| Imports | 5 |
| Letzter Apply | Import 5 · 26.12.2026 13:30:28 UTC · 3499 gültige Zeilen · 14 neu · 15 neue Version · 3470 unverändert |
| Konflikte | 0 |

Nachweis: [`07-crm-import-nachpruefung.md`](07-crm-import-nachpruefung.md). Anleitung: [`03-crm-import-anleitung.md`](03-crm-import-anleitung.md).

---

## 8. STOP

Kein Deployment. Keine OA-Änderung. Kein erneuter CRM-Import. Keine Testdatenlöschung. Keine Mitarbeiterkonten. Phase 4 und Phase 5 nicht ACCEPTED. Phase 6 nicht freigegeben.
