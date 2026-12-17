# PO-GO Phase-5 Acceptance Closure – Abschlussbericht A–O

**Datum:** 2026-12-17  
**Scope:** staging_only (+ lokale Unit/Regression, schreibfreie Diffs)  
**Release:** `e96ca6ab3e8c67a0ebf1b2975c41c7ec08fdf2fb`  
**DB:** `[STAGING_DB]`  
**Migrationen:** **87** (Logo-Backfill Batch 5)  
**Artefakte:** `~/dispo-local-backups/po-go-phase5-closure-20261217/`  
**Masterplan:** `1.9.18`  
**Formale PO-Abnahme:** nicht vorweggenommen.

---

## Warum die vorherige Phase-5-Suite OPEN blieb

1. **Zeit-/Session-Abbruch** vor Persistenz/Dispo der Social-V2-Browserkette.  
2. **CDP-Eingaben ohne React-State** erzeugten den falschen Eindruck eines Booster-Clears.  
3. **Writer/Fingerprint** blockierte früher Speichern ohne Schema-Fingerprint.  
4. **OA-/Rabatt-Referenzfälle** und AT-Restsuite wurden nicht mehr durchgespielt.  
5. **S7-PO-04** bewusst ohne operative Preislistenänderung offen gelassen.

---

## A. Tatsächlicher Staging-Release und Ausgangsstand

| Feld | Wert | Status |
|------|------|--------|
| RELEASE_SHA | `e96ca6ab…` | PASS |
| Migrationen | **87** | PASS |
| Gates A–E (Vorgänger) | VERIFIED | wiederverwendet |
| CRM | 3486 Accounts, 3 Imports | PASS (schreibfrei) |
| Users | 2 | PASS |
| Frisches Backup vor Schreibtests | `20261217T111724Z` Dump SHA `52f957bf…` + Storage/Logos | PASS |
| Restore-Nachweis | lokal `dispo_staging_p5_closure_20261217` | PASS |
| Pre-Cleanup-Backup | `20261217T112654Z-p5-closure-pre-cleanup` SHA `f10598dd…` | PASS |

---

## B. Geschützter neuer PO-Stammdatenbestand

| Bereich | Staging | Schutz |
|---------|--------:|--------|
| Influencer | 10 | geschützt |
| Influencer×Inventar / Medium | 11 / 10 | geschützt |
| Social-Preislisten | **21** (alle **draft**, Jahr 2027, influencerbezogen) | geschützt – **nicht aktivieren** |
| Social-Booster-Preislisten | 0 | — |
| Addon-Policies | 23 | geschützt |
| Inventarlogos | 14 Pfade + 14 PNG bitidentisch lokal↔Staging | geschützt |
| CRM / Users / Nummernkreise | 3486 / 2 / unverändert | geschützt |
| K-2026-00023 / DA-2026-00023-01 | ohne PHASE5-Tag | **nicht** als Cursor-Testdaten gelöscht |

Keine lokalen Werte ungeprüft nach Staging übertragen. Keine PO-Stammdaten als Testfixtures klassifiziert.

---

## C. Lokal/Staging-Stammdatendifferenzen

Siehe `~/dispo-local-backups/po-go-phase5-closure-20261217/diff/LOCAL-VS-STAGING.md`.

| | Lokal | Staging |
|--|------:|--------:|
| Influencer / Policies / Social-Preise | 0 / 0 / historisch | **10 / 23 / 21 draft** |
| Logos | 14 SHA = Staging | führend fachlich Staging Social-Konfig |

**Betriebsmodell:** Lokal = Dev/Tests; Staging = fachliche Konfiguration + UAT; Prod = später freigegebener Go-live-Bestand. Keine Auto-Rücksync, kein MDT-Apply.

---

## D. Social-V2-Abnahme (P5-01)

| Szenario | Ergebnis |
|----------|----------|
| Inventar RH → Online Instagram (Influencer) | PASS |
| Influencer INF-B (PO-Bestand) | PASS |
| Post + individueller Preis [REDACTED] (Listen draft → kein Admin-Standard erzwungen) | PASS |
| Booster individuell 100; zweite Zeile Story; Booster Zeile1 bleibt 100 | PASS |
| Media-Brutto 200 / Booster 100 / N/N **[REDACTED]** (unabhängig nachgerechnet) | PASS |
| Speichern → K-2026-00024; Wiederöffnen Felder erhalten | PASS |
| Dispo DA-2026-00024-01: Influencer/Post/Booster/N/N [REDACTED] | PASS |
| Engine S4 Unit 6/6 (800/150/1500) | PASS (isoliert) |
| Standardpreis-Übernahme aus Admin-Liste | BLOCKED (Listen **draft**, keine Aktivierung) |
| Volle SOC-V2-T01…20 Matrix (alle Sonderfälle/2. Influencer-Element/Hidden-Policies) | OPEN (Kernworkflow PASS; Rest nicht alle einzeln belegt) |

---

## E. Booster-Clear (P5-02)

**Ergebnis:** Hinweis aus Vorbereicht **nicht reproduziert** bei korrekten React-Eingaben.

| Schritt | Ergebnis |
|---------|----------|
| Booster 100 → zweite Leistung hinzufügen | Booster bleibt [REDACTED] – PASS |
| Leistungsart Zeile2 ändern / Zeile2 entfernen | Booster Zeile1 bleibt – PASS |
| Code `addSocialLine` spread lines | bestätigt unverändert |
| Unit-Regression „bewahrt Line-Booster…“ | PASS (9/9 social-media-editor.test) |

**Ursache des früheren Hinweises:** CDP setzte DOM-Werte ohne React-`onChange` → nach Re-Render leeres State. **Kein Fix-PR** (kein Produktbug nachgewiesen).

---

## F. UI-STALE-01

| Beobachtung | Klassifikation |
|-------------|----------------|
| Preview kurz „…“ / „Noch unvollständig“ nach Debounce/Navigation | erwartetes Debounce; nach ≤3 s korrekt |
| Nach Speichern/Reload OA: Sidebar kurz unvollständig, Zusammenfassung korrekt 81/8100 | abgegrenzt |
| Persistenter Stale ohne Reload | **nicht** reproduziert |

**Status:** OPEN (belastbar abgegrenzt, nicht als behoben geschlossen). Kein Fix ohne dauerhafte Ursache.

---

## G. Online-Audio-Browsernachweis (P5-03)

| Check | Ergebnis |
|-------|----------|
| MORE-Kombi Online Audio / Pre-Stream | PASS |
| Basis-TKP 56 + DMP +25 → Final-TKP **81,00** / Media **8.100,00** | PASS |
| Targeting entfernen → Final 56 / 5.600 ohne Reload | PASS |
| Targeting wieder + Speichern/Reopen/Zusammenfassung 81/8100 | PASS |
| Dispo DA-2026-00025-01 | PASS |
| S7-PO-04 | OPEN (unabhängig) |

Listen-TKP Pre-Stream Inventar 7 = 56; Mindest 14 – passt zum Referenzfall.

---

## H. Positionsrabatte (P5-04)

| Check | Ergebnis |
|-------|----------|
| UX unter „2. Werbeelemente“ | PASS |
| Übersicht unter „3. Konditionen“ ohne zweite Pflege | PASS |
| 10.000 × 0,80 × 0,90 = **7.200** | PASS (unabhängig) |
| Save K-2026-00026 / Zusammenfassung 10.000 Brutto · 7.200 N/N | PASS |
| Dispo DA-2026-00026-01 mit 7.200 N/N | PASS |
| ≥3 rabattfähige Medien / 2 Medien gleiches Inventar | OPEN (Referenzfall 1 Position OA; Multi-Medium nicht voll) |
| Social ohne Rabatt/AE | PASS (Social-Fall D: AE 0, Rabatte 0) |
| Festpreis-Settlement | OPEN (nicht separat durchgespielt) |

---

## I. Verbleibende AT-01…21 / PO-Anforderungen (P5-05)

| Thema | Status |
|-------|--------|
| Social-V2 Kern + Dispo | PASS |
| OA-TKP Browser | PASS |
| Positionsrabatt Referenz | PASS |
| Spot Classic Average/Calendar, Tandem/Tridem, Single-Spot, SWF, Trailer/Promo/PayOff, Native, Off-Air/Events, Barter, Produktionskosten, Statuskette, Sonderfreigaben, Uploads, Revisionen, Rollenrechte (voll) | OPEN |
| Freitextkunde/Mediaberater/Kunde im Dispo | UI vorhanden; nicht alle Workflows PASS |
| Automatischer/manueller Kampagnenzeitraum | Hinweistexte VERIFIED; voller Workflow OPEN |

Bereits belegte Vorgänger-Nachweise wiederverwendet; nur fehlende Kernlücken geschlossen.

---

## J. S7-PO-04 (P5-06)

Detail: `~/dispo-local-backups/po-go-phase5-closure-20261217/s7-po-04/S7-PO-04-empfehlung.md`

- Listen 4/5 (2026/2027) **active**, je 41 Items.  
- Required: **6** aktive `inventory_medium_rules` (MORE-Kombi Online Audio + Podcast In-Stream).  
- **~35 Extra-Items** je Liste außerhalb aktiver Paare → MDT-Activate fail-closed.  
- Bestehende Kalkulationen unberührt; Calculator nutzt active-Listen.  
- **Empfehlung:** Extra-Items in eigener Revision beschneiden (Option 1); Guards nicht abschwächen; D-03 nicht neu entscheiden.  
- **Status:** OPEN.

---

## K. Betriebshinweis / Deployment-Runbook

`~/dispo-local-backups/po-go-phase5-closure-20261217/runbook/speedit-config-cache.md`

**Verbot:** `config:cache` über `/www/...` (open_basedir → HTTP 500).  
**Vertrag:** rsync in Home-Pfad, `composer install --no-dev`, migrate nur mit GO, `optimize:clear`, Healthcheck. Kein erneutes problematisches `config:cache` ausgeführt.

---

## L. Testdatenbereinigung und Bestandsschutz

| | |
|--|--|
| Pre-Cleanup-Dump | `20261217T112654Z-p5-closure-pre-cleanup` SHA `f10598dd…` |
| Gelöscht | K-24/25/26 + DA-21/22/23 (Kampagne `PHASE5-CLOSURE-%`) |
| Belassen | K-23 / DA-20 (kein Cursor-Tag) |
| Nach Cleanup | crm 3486, users 2, influencers 10, social_prices 21, policies 23, logos 14 |
| mat_core | unverändert |

---

## M. Verbleibende tatsächliche Blocker

1. **S7-PO-04** – MDT-Preisstatus-Apply fail-closed (Extra-OA-Paare).  
2. **Phase 4 CRM** – manueller PO-Import-Nachweis unvollständig (`crm_imports=3`).  
3. **Social-Preislisten draft** – Standardpreis-Übernahme BLOCKED bis PO aktiviert.  
4. **AT-Restsuite / Multi-Medium-Rabatte / Festpreis** – OPEN.  
5. **UI-STALE-01** – abgegrenzt OPEN.  
6. **Phase 5 formale PO-Abnahme / Phase-6-Freigabe** – ausstehend.

---

## N. Aktualisierter Masterplan

→ Version **1.9.18** (dieser Closure-Lauf). Phase 5 bleibt `IN_PROGRESS` (nicht ACCEPTED). Phase 6 ohne Freigabe.

---

## O. Konsolidierte PO-Abnahmevorlage Phase 5 → Phase 6

| Gate | Soll | Ist |
|------|------|-----|
| Social-V2 Kern Save/Reopen/Dispo | PASS | PASS |
| Booster-Clear | geklärt | PASS (nicht reproduziert) |
| OA-TKP 56+25→81 | PASS | PASS |
| Positionsrabatt 10k×0,8×0,9 | PASS | PASS (1 Position) |
| AT-01…21 vollständig | PASS | OPEN |
| S7-PO-04 | Entscheidung/Fix | OPEN |
| CRM-Nachweis Phase 4 | ACCEPTED | OPEN |
| Bestandsschutz PO-Stammdaten | unverändert | PASS |
| Kein ungeprüftes Deploy/Merge | — | eingehalten |

**Empfehlung nächster PO-Schritt:** (1) Formal Phase-5 Soft-Close der PASS-Gates, (2) Social-Listen aktivieren oder Standardpreis-Tests freigeben, (3) S7 Option-1 GO, (4) AT-Restpaket, (5) CRM-Nachweis, (6) erst dann Phase-6-Freigabe.

---

**STOP.** Kein Deployment, kein Merge, kein CRM-Import, kein MDT-Apply, keine PO-Stammdaten-/mat_core-Änderungen.
