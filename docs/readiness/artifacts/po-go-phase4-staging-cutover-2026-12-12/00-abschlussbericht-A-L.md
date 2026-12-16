# PO-GO Phase 4 – Operativer Staging-Cutover – Abschlussbericht A–L

**Datum:** 2026-12-12  
**Auftrag:** Operativer Staging-Cutover gemäß PO-08/PO-09 und D-01/D-02/D-03/D-06/D-08  
**Ziel:** `https://staging.dispo.more-marketing.de` / DB `spn26jz7_dispo_staging`  
**Funktionsrelease:** `6950d1703db345efbf13ba9e9a4f4f6451210e70`  
**Evidenzverzeichnis (lokal, nicht im Repo):** `~/dispo-local-backups/po-09-staging-cutover-20261212/`  
**Gesamtverdict Gates A–J:** **PASS**  
**Staging-Tabellenersatz:** **VERIFIED**  
**Phase 4 Gesamtstatus:** weiter **IN_PROGRESS** (CRM-Import und abschließende Synchronisationsverifikation offen)  
**Produktion / `dispo_mat_core`:** unberührt  

Offen unverändert: **UI-STALE-01**, **OA-Aktivierungswiderspruch S7-PO-04** (D-03: Status 1:1 übernommen, keine zusätzlichen OA-Kombinationen aktiviert).

---

## A. Finaler Staging-Release und Deployment-Evidenz

| Feld | Wert |
|---|---|
| Deployed SHA | `6950d1703db345efbf13ba9e9a4f4f6451210e70` |
| Host-Release-Marker | `RELEASE_SHA.txt` = gleicher SHA |
| Release-Verzeichnis | `files/dispo-staging/releases/6950d170…` |
| Laravel | 13.46.0 |
| PHP | 8.4.28 |
| Composer | 2.8.8 (`/usr/bin/composer`, Lock respektiert) |
| Frontend | Build aus demselben freigegebenen Release |
| Staging `.env` / `APP_KEY` / Storage | erhalten |
| Seeds / `migrate:fresh` | nicht ausgeführt |
| Wartungsmodus | während Cutover aktiv (zeitlich begrenzter Bypass-Secret; Wert hier redigiert); nach PASS beendet und Bypass **ungültig** |

Docs-only Merge **PR #315** → `cfe414d1` (nach Cutover; Staging-Code bleibt Funktionsrelease `6950d170`).

---

## B. Quellstand und Paket-Hash

| Feld | Wert |
|---|---|
| Paket | `~/dispo-local-backups/po-09-final-release-20261212/final-transfer-package/` |
| Paket-SHA256 | `f460674e012e4e7c556bd5bb371631fed6e6f8febe33ebda1702036eb00fcb0b` |
| Gate A | **PASS** – Paket wiederverwendet |
| Inhaltliche Identität | Inventare/Medien/Regeln/Methoden/OA/SWF/Spot-/Produktionspreise/Feldsets vs. `dispo_mat_core` inhaltlich deckungsgleich (CHECKSUM) |
| Einzige Abweichung Quelle→Paket | `social_price_lists`: lokal 1 bestätigte Testzeile („Festpreeeis“ 1234) – im Paket 0 (**D-06**) |
| SWF | „Promo Radio Hamburg“ vollständig (id=1, medium/inventar/06–19/`mo_fr`/aktiv) |

---

## C. Frisches Pre-Deployment-Backup und Restore-Nachweis

| Feld | Wert |
|---|---|
| Pre-Deploy-Dump SHA256 | `327393ea2cab46816e8093ea8bc49787a13ccc4bfac7834ff0e42bb1afa9ea6f` |
| Größe | 8 476 359 Bytes |
| Zeitpunkt | `20261212T183231Z` |
| Schema vor Deploy | 80 Migrationen |
| Restore-Nachweis | isolierte DB `dispo_initial_clone_restoreproof_cutover12` **PASS** (CRM 3486, Users 1, Calc/Dispo 0, 1 Legacy-Snapshot) |
| Code/Assets | Host-Code-Backup unter `files/dispo-staging/backups/` (ADR-003) |
| Älterer Dump 10.12. | **nicht** als operative Sicherung verwendet |

---

## D. Deployment und Migrationen

| Feld | Wert |
|---|---|
| Deploy | ADR-003/Speedit-Vertrag **PASS** |
| Migrationen | 80 → **84**, keine offenen Release-Migrationen |
| Neue Migrationen | Social-Config 01/02/03, SWF-Schedule 01/02 |
| Nach Migration | CRM 3486, Users 1, Calc/Dispo 0 unverändert; kein Bewegungsdaten-Anfall |
| Schema-Fingerprint | an Transferpaket gebunden (COL-Fingerprint MariaDB-`EXTRA`-Differenz `dispo_order_uploads.uploaded_at` im Apply-Vertrag ausgerichtet) |

---

## E. C3 Legacy-Snapshot-Bereinigung

| Feld | Wert |
|---|---|
| GO C3 | erteilt und ausgeführt |
| Bestand vor C3 | genau 1 Snapshot (`legacy_backfill`) |
| Aktion | Snapshot + ausschließlich abhängige Kinddatensätze entfernt |
| Nach C3 | `configuration_snapshots=0` |
| CRM/Users/Calc/Dispo | unverändert |
| Lokale Snapshots | unberührt |

---

## F. Pre-Apply-Backup und Ziel-Baseline

| Feld | Wert |
|---|---|
| Pre-Apply-Dump SHA256 | `f94620535583b0fad276dda39d835a48a7b524d0cdad18348611888aeaaa7f54` |
| `CUTOVER_TARGET_BASELINE_SHA` | `37bcd5061a2366fcdcf47f569a64db7884aaae6576063fa6d9249cd5e91f351c` |
| Preflight | an tatsächlich geprüften Zielzustand gebunden; kein automatisches Drift-Update |

---

## G. Operativer Apply und Transaktionsgates

| Feld | Wert |
|---|---|
| Wrapper | freigegebener Apply aus verifiziertem Paket |
| Env | `CUTOVER_ALLOW_STAGING=1`, `CUTOVER_CONFIRM_TARGET=spn26jz7_dispo_staging`, Baseline wie F |
| CRM-Mode | `exclude` (**D-02**) |
| Exit | `APPLY_EXIT=0` |
| Preserve-Fingerprint | `ecf0af7b4075a0517acc129805b2b12c200ef1470c93281a0456e908a085907f` **OK** |
| Post-Apply-Dump SHA256 | `af5b8bb33485b8bfe7410982ad28be718734f9ae97a4f8f08669e7f2b670ab19` |

---

## H. Fachlicher Soll-/Ist-Abgleich

| Bereich | Erwartung | Ist | Verdict |
|---|---|---|---|
| Inventare | 14 | 14 | PASS |
| Werbemittel | 42 | 42 | PASS |
| Inventarregeln | 202 | 202 | PASS |
| Social-Leistungsarten | 17 | 17 | PASS |
| Produktionspreise 2027 | 8/8 | 8/8 | PASS |
| OA-TKP 2026/2027 | aktiv (D-03) | beide `active` | PASS |
| Social-Medienstandardpreise | ohne Testzeile (D-06) | 0 | PASS |
| SWF-Zeitschienen | lokaler Bestand | Promo Radio Hamburg | PASS |
| Spot 2026/2027 | inkl. Items | 8+8 aktiv; Items CHECKSUM = lokal | PASS |
| Bewusst nicht buchbare Spotzellen | 75/Jahr | 75/Jahr (576−501) | PASS |
| LiveBookability READY | 285 | **285/285** (akzeptierte Matrix) | PASS |
| Booster-Standardbeträge | Schema vorhanden | UI erreichbar; Bestand 0 wie Quelle (ohne Testzeile) | PASS |
| Social-Zusatzbereich-Policies | übertragbar | Admin UI OK | PASS |

Inhaltliche CHECKSUM-Gleichheit vs. `dispo_mat_core` für: `inventories`, `advertising_media`, `inventory_medium_rules`, `social_service_types`, `calculation_methods`, `oa_tkp_price_lists`, `oa_tkp_price_list_items`, `swf_schedules`, `production_price_lists`, `price_lists`, `price_list_items`.

---

## I. Bestandsschutz

| Bestand | Ist | Verdict |
|---|---|---|
| CRM | 3486, IDs/Historie erhalten | PASS |
| Benutzer | 1 (`staging-admin@…`, admin, aktiv) | PASS |
| Nummernkreise | erhalten (Preserve-Gate) | PASS |
| Audit / geschützte Daten | Preserve OK | PASS |
| Staging-Storage / `.env` | erhalten | PASS |
| Kalkulationen / Dispoaufträge | 0 / 0 | PASS |
| Keine lokalen Testbenutzer/Bewegungsdaten | bestätigt | PASS |

---

## J. Runtime-Smoke, Login, Indexierungsschutz

| Check | Verdict |
|---|---|
| HTTPS | PASS |
| App-Login (regulär) | PASS |
| Dashboard / Kalkulationen / Wizard / Dispo / Administration | PASS (keine Schreibvorgänge) |
| Preislisten / SWF / Social-Zusatz / Booster / Inventare | PASS |
| `robots.txt` | `User-agent: *` / `Disallow: /` |
| `X-Robots-Tag` | `noindex, nofollow` (Host `.htaccess`) |
| `APP_ENV` / `APP_DEBUG` / `MAIL_MAILER` | `staging` / `false` / `log` |
| Öffentliche Secrets/Dumps | `.env`/`dump.sql` → 404 |
| Basic Auth | nicht eingeführt |
| Wartungsmodus | nach PASS beendet |

---

## K. Rollback-Bereitschaft, CI, Masterplan

| Thema | Stand |
|---|---|
| Rollback-Pfad | Pre-Deploy-Dump + Code-Backup + Pre-Apply-Dump vorhanden; Restore vor Deploy nachgewiesen |
| Feature-CI #313 | Run `48991485306` SUCCESS (Vorgeschichte) |
| Post-Merge #313 | Run `48998260756` SUCCESS |
| Docs-PR #315 | MERGED (`cfe414d1`); CI SUCCESS; Scope docs/screenshots only |
| Masterplan | auf **1.9.16** fortgeschrieben |
| Staging-Tabellenersatz | **VERIFIED** |
| Phase 4 | **IN_PROGRESS** bis CRM-Import + Sync-Verifikation |
| Phase 5 | **nicht** vorweggenommen |

---

## L. Genau ein nächster empfohlener PO-Schritt

**Nächster PO-Schritt:** Freigabe und Durchführung des **regulären CRM-Imports** auf Staging (PO-CRM-IMPORT-PATH-1) inklusive Importdatei-/Qualitätsgates, danach abschließende Synchronisationsverifikation – als Voraussetzung für **Phase-5-Abnahme** (schreibende Browser-Funktionsprüfungen).

**STOP jetzt:** kein CRM-Import ohne neues GO, keine Mitarbeiterkonten, keine neuen Staging-Testaufträge, keine Produktionsänderungen, keine produktiven Mails, keine Änderungen an `dispo_mat_core`, keine neuen Features.
