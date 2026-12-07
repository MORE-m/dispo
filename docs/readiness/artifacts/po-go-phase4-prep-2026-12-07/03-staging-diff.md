# Staging-Differenzbericht (Simulation)

**Kennzeichnung:** Simulation auf isolierter lokaler Kopie des frischen Staging-Bestands (`dispo_test` nach Restore + Social-Migration).  
**Ersetzt nicht** den späteren maßgeblichen Ziel-Dry-Run auf `spn26jz7_dispo_staging` nach Code-Deploy.

## Warum keine Staging-Dry-Run-CLI

- Staging-Code (`2283d5f…`) kennt Schema/Processing 2.1.0/2.2.0 und Social-Tabellen nicht.
- Operativer Dry-Run auf Staging würde Upload/Remote-Paket oder alten Code erfordern → **nicht freigegeben**.
- Stattdessen: schreibfreier Live-Bestand erfasst + Transferprüfung lokal.

## Familien-Diff (Package vs. Staging-Kopie)

| Familie | Package | Staging-Sim | Erwartung |
|---|---:|---:|---|
| Inventare | 14 | 1 | ~13 INSERT |
| Werbemittel | 42 | 27 | ~15 INSERT + **17 CONFLICT** |
| inventory_medium_rules | 202 | 27 | überwiegend INSERT |
| Spot-Preislisten | 17 | 2 | überwiegend INSERT (Drafts) |
| Produktionspreislisten | 17 | 1 | überwiegend INSERT (Drafts) |
| OA-TKP-Preislisten | 2 | 0 | 2 INSERT |
| Social-Leistungsarten | 17 | 0 | 17 INSERT |
| Social-Preislisten | 0 | 0 | keine |
| OA-Plattformen | 5 | 0 | 5 INSERT |

CRM/Benutzer/Kalkulationen/Dispo: **nicht** im Paket; Staging-Bestand bleibt.

## Verbindliche Konflikte (MDT fail-closed)

`dispo:import-master-data --dry-run` (Simulationspfad) → **STOP**:

17× `advertising_medium Konflikt` – vorhandene Staging-Medien mit abweichendem Inhalt, u. a. `kind`:

| Codes (Auszug) | Typische Abweichung |
|---|---|
| abbinder, bumper, closer, opener, stinger, event_announcement, … | Staging `kind=spot_classic` vs. Package `swf_trailer` |
| special_broadcast, online_ad_container, online_gws, online_special_broadcast | Staging `kind=spot_classic` vs. Package `free_position` |
| contest_payoff, influencer_*, presenting_spot, visual_*, … | Metadaten/Zuordnung weichen ab |

Laut Code (`MasterDataImporterV2`) werden existierende Medien bei Feldabweichung **nicht** aktualisiert, sondern als **Konflikt** behandelt (kein stilles UPDATE).

**Folge:** Operativer Inhalts-Apply ist mit dem aktuellen Staging-Medienbestand **blockiert**, bis die Konflikte fachlich/operativ gelöst sind. Keine eigenmächtige Überschreibung in diesem Auftrag.

### Empfohlene Lösungsrichtung (nur Vorschlag)

1. Zuerst Staging-Code deployen (Schema inkl. Social).
2. Frischen Ziel-Dry-Run auf Staging wiederholen.
3. Separates PO-GO zur Konfliktklärung (z. B. kontrollierte Korrektur der 17 Medien-Kinds vor Apply **oder** dokumentierte Ausnahmestrategie) – **ohne** neue Transferarchitektur.

## Preisstatus

Nach Inhalts-Apply wären Quell-Drafts weiterhin Drafts (S7-PO-05). Aktivierung nur über separaten Status-Apply mit Backup B, Receipt und Pin-Schutz. Social hat keine Standardpreislisten.

Sparse Spotzellen: 75/Jahr bewusst fehlend – keine Nullpreise, keine Ergänzung im Transfer.
