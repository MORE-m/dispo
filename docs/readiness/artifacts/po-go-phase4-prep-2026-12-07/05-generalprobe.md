# Transfer-Generalprobe (isolierte Simulation)

**Kennzeichnung:** Simulation · kein echter Staging-Apply · keine Übertragung von Proofs/Receipts nach Staging

## Durchgeführt

1. Frisches Staging-Backup lokal wiederhergestellt (`dispo_staging_restore_probe_fresh_p4_20261207`).
2. Kopie in isolierte Test-DB `dispo_test` (vorgesehener sicherer Testpfad laut Operational-Guard).
3. Migration `2026_12_02_140000_wp_p2_03_social_media` **nur** auf `dispo_test` ausgeführt.
4. Inhalts-Dry-Run über `MasterDataImporterV2::dryRunOperational` mit Testing-Override (`confirm-database=spn26jz7_dispo_staging`, echte DB=`dispo_test`).
5. Ergebnis: **STOP** wegen 17 `advertising_medium`-Konflikten (fail-closed, Guards aktiv).

## Nicht durchgeführt (bewusst / blockiert)

| Schritt | Status |
|---|---|
| Pre-Apply-Backup A + Backup-Proof auf Simulation | nicht sinnvoll nach Dry-Run-STOP; operativ später frisch |
| Inhalts-Apply auf Simulation | **STOP** – Konflikte ungelöst; kein Apply gegen Konflikt |
| Apply-Receipt | entfällt |
| Status-Dry-Run / Status-Apply | entfällt bis Inhalts-Apply PASS |
| Idempotenznachweis Apply | entfällt |
| Rollback-Nachweis nach Apply | entfällt; Restore-Pfad Ebene C separat PASS |

## Bestandsschutz in der Simulation

- Kalkulationen 19 / Dispo 18 / CRM 3486 / Users 1 nach Migration unverändert vorhanden.
- Keine Guards abgeschaltet.
- Keine gefälschten Proofs/Receipts.

## Fehlende Nachweise bis operativer Lauf

- Maßgeblicher Staging-Dry-Run nach Code-Deploy
- Konfliktlösung mit PO-GO
- Frische Backup-Proofs A/B innerhalb Max-Age
- Inhalts-Apply + Receipt + Status-Apply + Reconciliation + Idempotenz auf Ziel oder erneuter vollständiger Simulation **nach** Konfliktklärung
