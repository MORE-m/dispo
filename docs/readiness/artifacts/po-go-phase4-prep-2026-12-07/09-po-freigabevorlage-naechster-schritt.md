# PO-Freigabevorlage – nächster operativer Staging-Schritt

**Stand Vorbereitung:** 2026-12-07  
**Nicht** pauschal Deployment + Inhalts-Apply + Status-Apply + CRM gleichzeitig freigeben.

## Empfohlener nächster Schritt

**GO für abgesichertes Staging-Deployment** (ADR-003) des freigegebenen `main`-Stands nach Merge #305 / Post-Merge-CI:

- Backup vor Deploy
- Code + Migration (inkl. Social)
- Kongruenter Frontend-Build (F-ENV-01)
- Health-/Smoke-Checks
- **Kein** MDT-Apply, **kein** CRM-Import in demselben GO

## Bewusst danach / separat

| Schritt | Warum separat |
|---|---|
| Inhalts-Apply | 17 `advertising_medium`-Konflikte → Dry-Run STOP; braucht Konflikt-PO + frische Proofs |
| Status-Apply | abhängig von Inhalts-Apply + Backup B + Receipt |
| CRM-Import | eigene Datei-/Qualitätsgates; 3 Meridian-Duplikate + viele leere Rechnungsmails |

## Entscheidung

☐ **GO Staging-Deployment** (nur P4-B)  
☐ **STOP** – Begründung: __________________  
☐ Anderer Einzelschritt: __________________

Unterschrift PO / Datum: __________________
