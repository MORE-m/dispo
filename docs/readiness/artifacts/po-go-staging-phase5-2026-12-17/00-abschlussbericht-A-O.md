# PO-GO finales Staging-Update / Phase-5 – Abschlussbericht A–O

**Datum:** 2026-12-17  
**Scope:** staging_only  
**Release:** `e96ca6ab3e8c67a0ebf1b2975c41c7ec08fdf2fb`  
**Artefakte:** `~/dispo-local-backups/po-go-staging-phase5-20261217/`  
**Masterplan:** `docs/roadmap/GO-LIVE-MASTERPLAN.md` → **1.9.17**  
**Formale PO-Abnahme:** nicht vorweggenommen.

---

## A. Finaler Staging-Release und CI

| Feld | Wert | Status |
|------|------|--------|
| Merge-SHA | `e96ca6ab` (#316–#318) | VERIFIED |
| Feature-HEAD vor Merge | `b7f76452…` | VERIFIED (PO) |
| Pre-Merge-CI | `49882820550` SUCCESS | VERIFIED (PO) |
| Post-Merge-CI | `49897362986` SUCCESS | VERIFIED (PO) |
| Staging `RELEASE_SHA.txt` | `e96ca6ab…` | VERIFIED |
| Migrationen Staging | **86** (84→86, Batch 4) | VERIFIED |
| Enthalten | Positionsrabatt-UX #317, Social-V2 #318 | VERIFIED |

Lokales `dispo_mat_core` / `dispo-main` unverändert belassen (keine mat_core-Schreiboperationen).

---

## B. Backup, Restore und Rollback

| Schritt | Nachweis | Status |
|---------|----------|--------|
| Zielidentität | `spn26jz7_dispo_staging`, APP_ENV=staging | VERIFIED |
| Wartung | `artisan down --secret=…` vor Schreibarbeiten | VERIFIED |
| DB-Dump | `/files/dispo-staging/backups/20261217T084114Z/` | VERIFIED |
| SHA256 Dump | `d2875f1c2f6bf7cf6f2e4cd52a1abf1eedb692474bff32716353b279e31ed5cb` | VERIFIED |
| Isolierter Restore | lokal `dispo_staging_restore_phase5_20261217` (86 Tabellen, Counts match) | VERIFIED |
| Pre-Phase5-Dump | SHA `232a72976f286c6a61bf935e14157ca36e350bba8120cac3442a888546e7dc28` | VERIFIED |
| Rollback | Dump + Release-Tarball `6950d170` + storage/env Backups | VERIFIED |

**Hinweis Betrieb:** `php artisan config:cache` über SSH-Pfad `/www/...` darf **nicht** genutzt werden (open_basedir: nur `/home/users/spn26jz7/www`). Config-Cache mit `/www`-Pfaden verursachte leere HTTP-500; nach `optimize:clear` behoben.

---

## C. Bereinigung vorhandener Testbestände (Gate B)

Vor Cleanup: Kalkulationen 3 (K-2026-00020…022), Dispo 1 (DA-2026-00022-01).  
Probe auf Restore-Kopie → geschützte Fingerprints unverändert → Live-Cleanup.

| Nach Cleanup | Count |
|--------------|------:|
| calculations | 0 |
| dispo_orders | 0 |
| crm_accounts | 3486 |
| users | 2 |
| price_lists / items | 17 / 1074 |

Nummernkreise nicht zurückgesetzt. CRM/Users/Preise/SWF/Social-Config unangetastet. **VERIFIED.**

---

## D. Deployment und Migrationen

1. Probe Migrationen auf isolierter post-Gate-B-Kopie: 84→86 OK.  
2. Tarball `dispo-staging-e96ca6ab….tar.gz` SHA `f392cf0379e8ce32bbf82faa8656ba9c741a58ef869a8d6f7ae310cefa318fb3`.  
3. Rsync in `/www/staging…` mit Preserve `.env` + `storage`; APP_KEY-Fingerprint unverändert.  
4. `composer install --no-dev` (Lock-Patch Symfony 7.4.26→7.4.27 aus Lock).  
5. Live migrate:  
   - `2026_12_16_140000_social_v2_influencers_and_line_boosters`  
   - `2026_12_16_180000_social_v2_booster_model_contract`  
6. Tabellen `influencers`, `influencer_inventory`, `influencer_advertising_medium` vorhanden; FKs geprüft.  
7. `social_price_lists`-Fingerprint änderte sich erwartbar (neue Spalten `influencer_id` / `influencer_scope_id`); Fachinhalt Radio-Hamburg-TikTok 1100 EUR erhalten.

Kein `migrate:fresh`, keine Seeds, kein Tabellenersatz. **VERIFIED.**

---

## E. Geschützte Stammdaten und CRM

| Entität | Count | Status |
|---------|------:|--------|
| crm_accounts / versions | 3486 | geschützt VERIFIED |
| crm_imports | 3 | vorhanden; manueller Import-Nachweis unvollständig → Phase 4 nicht ACCEPTED |
| users | 2 (staging-admin, j.mueller) | geschützt |
| inventories / media | 14 / 42 | unverändert |
| swf_schedules | 62 | unverändert |
| social_price_lists | 1 (Allgemein TikTok 1100) | erhalten |
| social_addon_policies | 20 | unverändert |
| influencers (nach Cleanup) | 0 | PO pflegt produktiv |

Cursor hat **keinen** CRM-Import ausgeführt.

---

## F. Social-V2 SOC-V2-T01…20

| Bereich | Ergebnis | Klassifikation |
|---------|----------|----------------|
| Admin Influencer anlegen/zuordnen | Browser: PHASE5-TEST-Influencer-Aktiv + Radio Hamburg + 4 Social-Medien | VERIFIED (danach bereinigt) |
| Admin Deaktivieren | Inaktiver Test-Influencer angelegt | VERIFIED (bereinigt) |
| Social-Preise Admin | Seite `/administration/social-preise` erreichbar; Scope Influencer sichtbar | VERIFIED |
| Booster-Standards Admin | `/administration/social-booster-betraege` erreichbar; Influencer-Option sichtbar | VERIFIED |
| Engine S4 800/150/1500 | Unit `SocialMediaEngineTest` 6/6 PASS auf SHA | VERIFIED (Unit) |
| Booster-Zero per_line | Unit PASS | VERIFIED (Unit) |
| Legacy-Booster | Unit PASS | VERIFIED (Unit) |
| Calculator Browser voll (T03–T18) | Wizard Social-Editor geöffnet; zweite Leistungszeile löscht Booster-Eingabe; Persistenz via Writer ohne Schema-Fingerprint blockiert („erwartete Preisliste fehlt“) | OPEN |
| Dispo-Übernahme Browser | nicht abgeschlossen | OPEN |
| Influencer-Pflichtkosten | TikTok: „Influencer-Kosten ist Pflicht“ (Addon-Policy) – fachliche Konfiguration, kein Implementierungsfehler | dokumentiert |

**Kein Soft-PASS** für die vollständige SOC-V2-Browser-Suite.

---

## G. Online-Audio-Targeting

OA-Preislisten 2026/2027 aktiv; Items vorhanden. Browser-Referenzfall Basis-TKP 56 + Targeting 25 → Final 81 / Media 8.100 **nicht** in diesem Lauf durchgespielt. **OPEN.**  
Keine OA-Items gelöscht; keine MDT-Guards verändert. S7-PO-04 unverändert OPEN.

---

## H. Positionsrabatte

Unter Wizard „2. Werbeelemente“ nach Inventarwahl: Abschnitt „Positionsrabatte – …“ und Button „Rabatt hinzufügen“ sichtbar (kein zweites Pflege-UI unter Konditionen). **UI VERIFIED.**  
Referenzrechnung 10.000×0,80×0,90=7.200 und Save/Reopen/Dispo: **OPEN** (nicht vollständig im Browser abgeschlossen).

---

## I. Ursprüngliche PO-Anforderungen (Kurzstatus)

| Thema | Staging-Status |
|-------|----------------|
| Social-V2 Deploy+Schema | VERIFIED |
| Social-V2 volle Browserabnahme | OPEN |
| Positionsrabatt-UX | UI VERIFIED / Referenz OPEN |
| OA-Targeting Browser | OPEN |
| SWF-Zeitschienen Browser | OPEN (Admin-Route vorhanden; Workflow nicht voll) |
| Dispo-Kunde/Freitext/Advisor | OPEN (Freitextkunde im Wizard übernommen – Teilstück VERIFIED) |
| Kampagnenzeitraum-Hinweis | UI-Text sichtbar VERIFIED |
| UI-STALE-01 | OPEN |
| S7-PO-04 | OPEN |

---

## J. Fachliche Regression / Dispo-Workflow

Nicht alle AT-01…21 / 285er-Kombis im Browser. Engine S4 Unit VERIFIED. Repräsentative vollständige Browser-Regression: **OPEN**.

---

## K. Rollen / Berechtigungen

Login als Staging-Admin VERIFIED. Temporärer Testuser angelegt und wieder entfernt. Reguläre Mitarbeiterkonten unverändert. Keine Mitarbeitertests gestartet.

---

## L. UI-STALE-01 und S7-PO-04

- **UI-STALE-01:** OPEN. Hinweis: beim Hinzufügen einer zweiten Social-Leistungszeile wurde der bereits eingegebene Booster-Betrag geleert (Re-Render). Nicht als behoben deklariert; kein Hotfix.  
- **S7-PO-04:** OPEN (D-03 unverändert).

---

## M. Abschließende Testdatenbereinigung

Alle `PHASE5-TEST*`-Influencer, -Preislisten, -Booster, -User entfernt. Kalkulationen/Dispos 0. CRM 3486, Users 2, Preislisten 17/1074 unverändert. **VERIFIED.**

---

## N. Fachlicher Pflegebedarf Admin (Navigationspfade)

| Pflege | Pfad | Hinweis |
|--------|------|---------|
| Influencer | Administration → Influencer (`/administration/influencer`) | Reale Influencer + Inventar/Plattform-Zuordnung durch PO |
| Social-Standardpreise | `/administration/social-preise` | Je Leistung × optional Influencer × Jahr; keine erfundenen Preise |
| Booster-Standardbeträge | `/administration/social-booster-betraege` | Je Medium/Inventar/Leistung/Influencer |
| Zusatzbereich-Policies | Social-Zusatzbereiche | u. a. Pflicht „Influencer-Kosten“ für TikTok – operative Buchbarkeit davon abhängig |
| CRM-Import | CRM-Importfunktion | **nur PO**; Cursor importiert nicht |

Ohne reale Influencer/Standardpreise: technisch verfügbar, **nicht** uneingeschränkt operativ buchbar für Influencer-Leistungen.

---

## O. Findings und Freigabevorlage Phase 6

### Findings

1. **OPEN – SOC-V2 Browser-Suite** unvollständig (Persistenz-/Fingerprint-Hürde, kein Soft-PASS).  
2. **OPEN – OA-Targeting Browser-Referenz.**  
3. **OPEN – Positionsrabatt-Referenzrechnung + Dispo.**  
4. **OPEN – UI-STALE-01** (Booster-Clear-Hinweis).  
5. **OPEN – S7-PO-04.**  
6. **OPEN – Phase 4 CRM:** Bestand 3486, aber kein vollständiger Sync-Nachweis → nicht ACCEPTED.  
7. **VERIFIED – Deploy/Backup/Cleanup/Runtime-Hardening.**  
8. **Betriebshinweis:** kein `config:cache` über `/www`-Pfad.

### Phase-6-Freigabevorlage (nicht erteilt)

Vor Mitarbeiter-UAT empfohlen:

- [ ] SOC-V2-T01…20 Browser komplett VERIFIED inkl. S4 Persistenz/Dispo  
- [ ] OA-Referenz Browser VERIFIED  
- [ ] Positionsrabatt-Referenz Save/Reopen/Dispo VERIFIED  
- [ ] Repräsentative Regression AT/Pre-UAT Stichprobe Staging  
- [ ] CRM-Import-Nachweis durch PO (Phase 4)  
- [ ] UI-STALE-01 entschieden (fix oder bewusst OPEN)  
- [ ] Testdaten erneut 0 vor UAT  
- [ ] Explizites PO-GO für Phase 6

---

## STOP

Erfüllt: Deployment, technische Runtime, kontrollierte Bereinigungen, Masterplan 1.9.17, dieser Bericht.  

**Nicht** ausgeführt: CRM-Import/-Bereinigung, mat_core-Änderungen, Mitarbeiterkonten/-tests, produktive Mails, Produktion, MDT-Apply, Hotfix-Deploy, erneuter Tabellenersatz.
