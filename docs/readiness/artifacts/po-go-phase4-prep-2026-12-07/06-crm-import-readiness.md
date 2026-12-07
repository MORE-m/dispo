# CRM-Import-Readiness (kein Import durchgeführt)

**Vertrag:** `PO-CRM-IMPORT-PATH-1` · fünfspaltig · UTF-8 · Semikolon · **nicht** über MDT

## Quelldatei

| Feld | Wert |
|---|---|
| Dateiname | `Acc Meridian_Dispotool-2026-12-05-08-00-10.csv` |
| Fundort | lokale Downloads (Kopie unter `phase4-prep-20261207/crm/`) |
| SHA256 | `d784a6a99adc9b4ea0dafb3c7ea501f38ba20e31afc44c68fd906bb7c17bf30d` |
| Bytes | 309 519 |
| Kodierung | UTF-8 (BOM/`utf-8-sig`) |
| Trenner | `;` |

### Header (exakt)

`Accountname`;`Meridian-ID`;`Account-ID`;`Rechnungs-E-Mail`;`Account-Datensatztyp`

## Qualitätsprüfung

| Prüfung | Ergebnis |
|---|---|
| Datensätze | **3749** |
| Account-ID Länge | alle **18** |
| Account-ID Duplikate (non-empty) | 0 |
| Meridian-ID leer | 1837 |
| Meridian-ID Duplikat-Schlüssel | **3** |
| Rechnungs-E-Mail leer | 2731 |
| Datensatztypen | KUNDE 3100 · AGENTUR 360 · KUNDE RAHHG 220 · AGENTUR RAHHG 40 · SONSTIGE 22 · GESELLSCHAFTER 7 |

Historische ~3460 ist **kein** aktuelles Soll. Staging hat derzeit **3486** CRM-Accounts.

## Gates vor Import

- Separates PO-GO für CRM-Import
- Frisches Staging-Backup
- Konfliktprüfung gegen referenzierte Staging-Accounts
- Keine Provisionals ohne Prüfung
- Kein MDT-CRM, keine neue Salesforce-Schnittstelle

**Import in diesem Auftrag: nicht ausgeführt.**
