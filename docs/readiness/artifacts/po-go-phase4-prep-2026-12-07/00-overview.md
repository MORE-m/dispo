# Phase-4-Vorbereitung – Übersicht (2026-12-07)

**Status:** Vorbereitung `IN_PROGRESS` · **kein** operativer Staging-Apply · **kein** Deployment · **kein** CRM-Import  
**Lokale Phase 2/3:** `ACCEPTED` (PO 06.12.2026)  
**Vorgesehener Release nach Merge #305:** aktueller `main` (nach Post-Merge-CI)

## Artefakte in diesem Ordner

| Datei | Inhalt |
|---|---|
| [`01-preflight.md`](01-preflight.md) | Code-/DB-/Umgebungs-Ist |
| [`02-mdt-package-proof.md`](02-mdt-package-proof.md) | Lokales Exportpaket (anonymisierte Nachweise) |
| [`03-staging-diff.md`](03-staging-diff.md) | Erwarteter Transferplan / Konflikte |
| [`04-restore-ebene-c.md`](04-restore-ebene-c.md) | Restore-Ebene-C-Nachweis |
| [`05-generalprobe.md`](05-generalprobe.md) | Isolierte Transfer-Simulation |
| [`06-crm-import-readiness.md`](06-crm-import-readiness.md) | CRM-Datei-Qualitätsprüfung |
| [`07-staging-security-checklist.md`](07-staging-security-checklist.md) | Sicherheit schreibfrei |
| [`08-phase4-runbook.md`](08-phase4-runbook.md) | Operatives Runbook P4-A…F |
| [`09-po-freigabevorlage-naechster-schritt.md`](09-po-freigabevorlage-naechster-schritt.md) | Kompakte PO-Vorlage |

## Geschützte lokale Ablage (außerhalb Git)

`/Users/niklasfarin/dispo-local-backups/phase4-prep-20261207/`

Enthält: MDT-Paket, Staging-Dumps, CRM-Kopie, Simulationsreports. **Nicht committen.**

## Harte Abgrenzung

Erlaubt in dieser Vorbereitung: Dokumentation, lokaler Stammdatenexport, schreibfreie Staging-Inspektion, lokale Restore-/Transfer-Simulation.  
Nicht erlaubt: Staging-Deploy, Staging-Migration, Inhalts-/Status-Apply, CRM-Import, Benutzer-/Config-Änderungen, Produktion.
