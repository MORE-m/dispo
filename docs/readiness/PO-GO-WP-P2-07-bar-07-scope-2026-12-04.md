# BAR-07 – Verbleibender anwenderseitiger Scope

**Datum:** 2026-12-04  
**Basis:** [`BAR-01-07`](../entscheidungen/BAR-01-07-barter-gegengeschaeft.md)  
**Status:** Anwender-Calc/Dispo-Filter+Summen umgesetzt (Feature-PR); REP-Modul weiter bewusst aus

## Erfüllt

- Medium `barter` + Buchungskennzeichen `Gegengeschäft (B)`
- Filterbarkeit in der **Admin-Kombinationstabelle** nach Kennzeichen
- Werbewert über Spot Average/Calendar; Faktura außerhalb (BAR-04-A)
- Datenvertrag: filter-/summierbar auf Medium + Kennzeichen
- **Calc- und Dispo-Übersichten:** Filter `Alle` / `Nur Gegengeschäft (B)` / `Ohne Gegengeschäft`
- Separate Positions-Summen Brutto / Netto / N/N als **Werbewert** (nicht Faktura-Umsatz)
- Gemischte Aufträge: nur Positionen mit Kennzeichen B in der Gegengeschäftssumme
- Summen über alle berechtigten Treffer (nicht nur aktuelle Seite)
- Suche `q` kombinierbar mit Trade-Type-Filter; bestehende Rechte unverändert

## Abgrenzung (unverändert)

- Keine Meridian-/Invoice-Logik  
- Kein neues REP-Modul „Reporting-Plattform“ (`REP-001…007` bleibt `available: false`)  
- Keine Änderung der Barter-Berechnungsengine / keine erneute Barter-Reparatur  
- Keine Änderung bestehender Umsatzdefinitionen
