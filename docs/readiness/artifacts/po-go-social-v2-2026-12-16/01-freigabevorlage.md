# Freigabevorlage – Social-V2 Release (eine Vorlage)

**PR:** https://github.com/MORE-m/dispo/pull/318  
**Branch:** `feat/social-v2-influencer-line-boosters`  
**Voraussetzung:** CI grün, Review OK, PO-GO ausdrücklich erteilt.

## 1. Merge

- [x] PO-GO für Merge von #318 erteilt (Review-Korrekturen REV-01…10, 2026-12-16)
- [x] CI auf Feature-HEAD grün (`ci`, `mysql`, `e2e-spt008`) – Run `49882820550`
- [x] Draft → Ready; Merge `e96ca6ab` ohne erneute Zwischenfreigabe
- [x] Keine Staging-Migration vor Merge nötig; Merge allein deployed nichts

## 2. Abgesicherte lokale Release-Aktivierung (nach Merge)

- [x] `dispo-main` synchronisieren (`e96ca6ab`)
- [x] Frisches Backup `local-backups/social-v2-release-20261216-213420/`
- [x] Isolierter Restore + Migration-Probe PASS
- [x] Migration auf `dispo_mat_core` (86 Migrationen)
- [x] Frontend neu gebaut
- [x] Bestandsschutz: Calcs 14 / Dispo 15 / Users 8 / CRM 3460 unverändert
- [ ] Optionaler Smoke: Admin Influencer + Calculator (keine erfundenen Produktivpreise)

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
