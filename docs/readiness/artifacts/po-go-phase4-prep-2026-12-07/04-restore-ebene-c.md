# Restore-Ebene C – Nachweis

**Vertrag:** `docs/readiness/EPIC-03-F-operational-runbook-2-0-0.md` (Trockenrestore isoliert, nie gegen Staging/Produktion)

## A. Historischer Staging-Dump (Gate-Referenz)

| Feld | Wert |
|---|---|
| Herkunft | `/files/dispo-staging/backups/po-refocus9/` |
| Datei | `pre-apply-20261126T080537Z-2283d5fc0c836998e2c59253d24a821373762f79.sql` |
| BACKUP_GATE | PASS · ts=2026-11-26T08:05:37Z · db=`spn26jz7_dispo_staging` |
| SHA256 | `e2bde86ea8178ef9a225f3c99a3989ac3a96c0c506f7db795e6056f94f2c8df0` |
| Größe | 358 202 Bytes |
| Lokale Kopie | `…/phase4-prep-20261207/staging-readonly/` |

Isolierte Restore-Probe: DB `dispo_staging_restore_probe_p4_20261207` → Import PASS.  
Hinweis: Counts weichen vom **aktuellen** Live-Staging ab (historischer Dump).

## B. Frischer Staging-Dump (maßgeblich für aktuellen Bestand)

| Feld | Wert |
|---|---|
| Verfahren | SSH-Pipe `mysqldump` → lokal (keine Remote-Dateischreibung) |
| Zeitpunkt (UTC) | 2026-12-07T13:01:38Z |
| Datei | `fresh-staging-20261207T130138Z.sql` |
| SHA256 | `9213cabc9ee2d396f04a3079153a7304f51b24654460006143da9ec6f4f86af5` |
| Größe | 8 712 961 Bytes |
| Header-DB | `spn26jz7_dispo_staging` |

### Isolierte Wiederherstellung

| Feld | Wert |
|---|---|
| Restore-DB | `dispo_staging_restore_probe_fresh_p4_20261207` |
| Ergebnis | **PASS** |
| Tabellen | 75 |
| inventories | 1 |
| advertising_media | 27 |
| calculations | 19 |
| dispo_orders | 18 |
| users | 1 |
| crm_accounts | 3486 |

Referenzintegrität: Import ohne Fehler; Counts deckungsgleich mit Live-Staging-Lesung.

## Einschränkungen

- Ebene C ist für den **aktuellen** Dump nachgewiesen; vor dem echten Apply ist dennoch ein **frisches operatives Backup A** mit Backup-Proof Pflicht (Max-Age beachten).
- Kein Restore auf Staging/Produktion durchgeführt.
- Kein lokales `dispo_mat_core` als Ersatz für Staging-Restore verwendet.
