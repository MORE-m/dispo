# Operatives Staging-Cutover-Runbook (Vorbereitung)

**Status:** vorbereitet – **kein Schritt dieses Runbooks wird in diesem Auftrag ausgeführt.**  
**Voraussetzung:** finales freigegebenes Release auf `main`, grüne Post-Merge-CI, finales bereinigtes Transferpaket, separates **PO-GO Staging-Cutover**.

## Ablauf (verbindlich, fail-closed)

1. **Separate PO-Freigabe** für Staging-Deployment + Migration + Cutover (dieses Dokument allein reicht nicht).
2. **Wartungsfenster und Exklusivität** – kein paralleler Admin-/Deploy-Zugriff auf Staging während Backup → Apply → Smoke.
3. **Frisches vollständiges Staging-Backup VOR Deployment und Migration** – inkl. SHA256-Dokumentation.
4. **Restore-Nachweis** des Backups auf isolierter Kopie (nicht Live-Staging).
5. **Deployment** des finalen freigegebenen Release-Codes auf Staging.
6. **Notwendige Schema-Migrationen** auf Staging (Release-Schema; zuletzt lokal 84).
7. **Geprüfte Legacy-Snapshot-Bereinigung** gemäß `03-legacy-snapshot-loeschplan.md` – nur mit **GO C3**, falls `configuration_snapshots` = 1.
8. **Frischer Pre-Apply-Ausgangsstand** + zusätzliche Sicherung nach Migration; `CUTOVER_TARGET_BASELINE_SHA` aus `compute-target-preflight-fp.sh` erfassen.
9. **Ziel-Fingerprint und Preflight** – Schema-Fingerprints, Paket-Hash, Preconditions (Bewegungsdaten leer, Admin ≥1); Drift vs. Baseline fail-closed.
10. **Fachlicher Tabellenersatz** mit **CRM exclude (D-02)**; OA-Preislistenstatus **unverändert (D-03)**; D-06 nur aus Transferkopie entfernt.
11. **Vollständige Integritätsprüfung** (Orphans inkl. Composite-FKs, Rowcount-Gates).
12. **Bestandsschutz und Soll-/Ist-Abgleich** – Preserve-Fingerprint vor/nach Apply identisch; Transfer-Counts gemäß Postchecks.
13. **Runtime-Smoke und Authentifizierung** auf Staging.
14. **Robots-Disallow** und **X-Robots-Tag noindex** auf Staging verifizieren.
15. **Rollback-Pfad** bereithalten: vorheriger Code + Schema + Datenbestand (Backup aus Schritt 3).

## Apply-Vertrag (Wrapper)

```bash
export CUTOVER_ALLOW_STAGING=1
export CUTOVER_CONFIRM_TARGET=spn26jz7_dispo_staging
export CUTOVER_TARGET_BASELINE_SHA=<verifizierter_preflight_sha>
./apply-transfer.sh spn26jz7_dispo_staging
```

Ohne Baseline-SHA, bei Drift, Hash-/Schema-Mismatch oder nicht-leeren Bewegungsdaten: **Abbruch vor Datenänderung**.

## Bewusst nicht ausgeführt

Staging-Deployment, Staging-Migration, Live-Apply, CRM-Import, Produktion.
