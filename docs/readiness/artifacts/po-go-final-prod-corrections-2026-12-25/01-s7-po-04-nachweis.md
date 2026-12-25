# S7-PO-04 – Operativer Nachweis Option 1

**Datum:** 2026-12-25  
**Staging:** `https://staging.dispo.more-marketing.de` · DB `spn26jz7_dispo_staging`  
**Code:** `RELEASE_SHA.txt` = `f2b6a7bc77167ba15e34e743de02ffb4059d9bc6`  
**Kein MDT-Apply. Kein Code-Deploy.**

---

## 1. Backup und Restore

| Artefakt | Wert |
|---|---|
| Staging-Dump | `/files/dispo-staging/backups/20261225T132845Z-s7-oa-cleanup/spn26jz7_dispo_staging.sql` |
| SHA256 | `27cc9e85093ccd494f5a1e5d347ef7ec147f45652d5812abb25d2b0f203b023e` |
| Lokale Kopie | `~/dispo-local-backups/s7-oa-cleanup-20261225/staging/spn26jz7_dispo_staging.sql` |
| Isolierprobe | `dispo_s7_oa_cleanup_probe_20261225` |
| Restore-Nachweis | `dispo_s7_oa_cleanup_restore_20261225` |

Restore-Nachweis bleibt im Ausgangszustand: Listen 4/2026 r1 active und 5/2027 r1 active. Isolierprobe nach Option 1: Listen 4/5 archived, 6/7 active.

---

## 2. Staging nach Apply, schreibfrei nachgeprüft

| Liste | Jahr | Rev | Status | Items |
|---:|---:|---:|---|---:|
| 4 | 2026 | 1 | archived | 41 |
| 5 | 2027 | 1 | archived | 41 |
| 6 | 2026 | 2 | active | 6 |
| 7 | 2027 | 2 | active | 6 |

Aktive Paare und Preise, beide Jahre identisch:

| Inventar | Werbemittel | Listen-TKP | Mindest-TKP |
|---|---|---:|---:|
| MORE-Kombi Online Audio | Pre-Stream | 56,00 | 14,00 |
| MORE-Kombi Online Audio | In-Stream | 44,00 | 8,00 |
| MORE-Kombi Online Audio | Pre-Stream Influencer | 56,00 | 14,00 |
| MORE-Kombi Online Audio | In-Stream Influencer | 44,00 | 8,00 |
| MORE-Kombi Online Audio | Mid-Roll Spotify / Deezer / Youtube Musikumfeld | 80,00 | 20,00 |
| MORE-Kombi Podcast | In-Stream | 44,00 | 8,00 |

`OaTkpPriceListActivationService::assertActivatable`: Liste 6 PASS `n=6`, Liste 7 PASS `n=6`.  
Derselbe Guard wird von `MasterDataPriceStatusPlannerV2` genutzt. Ein vollständiger MDT-Paket-Dry-Run wurde nicht ausgeführt, weil das vorhandene Transferpaket veraltet ist. MDT-Apply bleibt STOP.

---

## 3. Bestandsschutz, schreibfrei

| Prüfung | Ist |
|---|---|
| Kalkulationen | 3 |
| Dispoaufträge | 6 |
| CRM | 3486 |
| Users | 3 |
| Social-Preislisten | 47 / 44 active |
| Booster-Preislisten | 13 / 11 active |
| Influencer | 10 |
| Social-Addon-Policies | 23 |
| Migrationen | 88 |
| RELEASE_SHA | `f2b6a7bc` |

---

## 4. Calculator

Isolierter OA-TKP-Release-Smoke lokal: Pre-Stream zeigt 56,00; Midroll-Hauptflow speichert und friert ein. 7/7 PASS.

Staging-Calculator wurde nicht mit neuem Speichern belastet. Die aktiven Staging-Preise entsprechen der PO-Tabelle; damit bleibt der AT-08-Rechenweg 56 + 25 → 81 / 8.100 auf den bereinigten Listen fachlich unverändert.

---

## 5. Lokale Abweichung

`dispo_mat_core` unverändert:

| Liste | Jahr | Rev | Status | Items |
|---:|---:|---:|---|---:|
| 4 | 2026 | 1 | active | 41 |
| 5 | 2027 | 1 | active | 41 |

Keine lokale Übertragung. Feature-Arbeit hat `dispo_mat_core` nicht beschrieben.
