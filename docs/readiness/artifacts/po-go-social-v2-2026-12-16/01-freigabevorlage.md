# Freigabevorlage – Social-V2 Release (eine Vorlage)

**PR:** https://github.com/MORE-m/dispo/pull/318  
**Branch:** `feat/social-v2-influencer-line-boosters`  
**Voraussetzung:** CI grün, Review OK, PO-GO ausdrücklich erteilt.

## 1. Merge

- [ ] PO-GO für Merge von #318 erteilt
- [ ] CI auf Feature-HEAD grün
- [ ] Keine Staging-Migration vor Merge nötig; Merge allein deployed nichts

## 2. Abgesicherte lokale Migration (nur isolierte DB)

- [ ] Ziel-DB ≠ `dispo_mat_core` und ≠ Staging
- [ ] Backup der Ziel-DB
- [ ] `php artisan migrate` (enthält `2026_12_16_140000_social_v2_influencers_and_line_boosters`)
- [ ] Smoke: Admin Influencer + Calculator Line-Booster

## 3. Staging-Deployment (nach gesondertem PO-GO)

- [ ] Staging-Identität `spn26jz7_dispo_staging` bestätigt
- [ ] Vollständiges Backup + isolierter Restore-Nachweis
- [ ] Backend/Frontend Deploy + Migration auf Staging
- [ ] Keine produktiven Influencer/Preise/Booster inventieren

## 4. Kontrollierte Testdatenbereinigung (optional, mit Deploy oder danach)

Freigabe laut PO-TESTDATA-CLEANUP:

- [ ] Inventar der Testkalkulationen/Dispoaufträge
- [ ] Backup + Restore-Probe auf Kopie
- [ ] Nur freigegebene Bewegungsdaten löschen
- [ ] CRM, Benutzer, Stammdaten, Preislisten, Nummernkreise, Konfigurationen erhalten
- [ ] Referenzintegrität + Fingerprints prüfen
- [ ] **Nicht** `dispo_mat_core` bereinigen

## 5. CRM-Import

- [ ] Nur durch PO manuell (PO-CRM-MANUAL)
- [ ] Cursor importiert keine Salesforce-CSV und implementiert keine SF-Schnittstelle

## 6. Phase-5-Abnahme (nach Staging-Deploy)

- [ ] Staging-Runtime-Smoke
- [ ] Social-V2 Browserregression T01…T20
- [ ] OA-Targeting-Browsercheck (unabhängig von S7-PO-04 OPEN)
- [ ] Positionsrabatte / Dispo-Übernahme Stichprobe
- [ ] UI-STALE-01 / S7-PO-04 explizit als OPEN führen oder schließen

## Ablehnung / Stoppkriterien

Merge oder Deploy stoppen bei: CI-Rot, ungeklärter Migration auf mat_core/Staging ohne GO, CRM-Autopilot, destruktiver Cleanup außerhalb freigegebener Bewegungsdaten.
