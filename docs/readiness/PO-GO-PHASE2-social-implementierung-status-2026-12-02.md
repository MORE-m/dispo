# WP-P2-03 Social Media – Implementierungsstatus

**Branch:** `feat/wp-p2-03-social-media`  
**Base:** `origin/main` @ `d8a3a23` (PR #286 Events/Barter bewusst nicht als Basis)  
**Phase 2:** bleibt `IN_PROGRESS` – kein ACCEPTED

## Umgesetzt in diesem Slice

- PO-Vertrag S01–S07 dokumentiert
- Datenmodell: Leistungsarten, Social-Preisfamilie, Calc-/Dispo-Social-Kinder, Booster
- Kind/Profil/Methode `social_media` (Registry released/v1)
- ProductionType um Social-Zusatzkosten erweitert (PRO-003/S04)
- SocialMediaEngine + WriterPositionResolver + CalculationWriter-Anbindung
- Admin Writer + Index-UI Leistungsarten/Preise
- Repairer + CLI Dry-Run `dispo:repair-social-media-media`
- MDT: Whitelist + Bewegungsdaten in EXCLUDED (DATA_FILES/Exporter folgen mit Schema-Erweiterung)
- Lieferliste für PO-Datenpflege
- Unit-Tests SocialMediaEngine (PASS)

## Noch offen / Folgecommits vor Merge-Empfehlung

1. Wizard-/Calculator-UI für Social-Leistungen/Booster/Influencer
2. Reload-Serialisierung der Social-Struktur in CalculationController props
3. DispoOrderSnapshotMapper Social-Übernahme vollständig
4. MDT Exporter/Importer/Validator/PriceIndex Familie `social` (Schema-Folgen)
5. Feature-/E2E-/Regressionstests gemäß Auftrag §19
6. PayloadRequest-Validierung Social-Felder end-to-end
7. Config-Apply weiterhin STOP (nur Dry-Run)

## STOP eingehalten

Kein Merge, kein Staging-Apply, kein dispo_mat_core-Schreiben, keine realen Preise.
