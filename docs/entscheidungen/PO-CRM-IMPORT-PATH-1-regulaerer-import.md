# PO-CRM-IMPORT-PATH-1 – CRM-Stammdaten über regulären Import

Status: **Akzeptiert / verbindlich**  
Datum: 02.12.2026  
Bezug: PO-01 (fachliches Ziel), GO-LIVE-MASTERPLAN, EPIC-03-F (`includes_crm=false`)

## Entscheidung

Die CRM-Stammdaten werden **nicht** über einen eigenen Transfermechanismus nach Staging/Produktion übertragen.

Stattdessen gilt:

- Nutzung der **bereits vorhandenen regulären CRM-Importfunktion** auf Staging und später in Produktion.
- Kein CRM-Transfervertrag 1.0.0.
- Kein separates CRM-Transferpaket.
- Keine neue CRM-Transfer-CLI.
- Keine Erweiterung des Master Data Transfer um CRM.
- `includes_crm=false` bleibt unverändert.
- Keine neue CRM-Transferarchitektur.
- Keine Implementierung der früheren Architektur-Empfehlung „Variante B“.
- Keine weitere CRM-Transfer-Readiness als Grundlage einer Transferimplementierung.
- Keine erneute Abfrage der früheren Fragen PO-CRM-01 … PO-CRM-04.

## Was weiter gilt (PO-01)

Das fachliche Ziel von PO-01 bleibt bestehen: Echte, geprüfte CRM-Stammdaten sollen auf Staging und später in Produktion vorhanden sein.

Geändert ist ausschließlich der **Übertragungsweg**.

## Operative Einordnung

- Regulärer CRM-Import = operativer Schritt in **Phase 4** bzw. bei der Produktionsvorbereitung.
- Vor dem Import: Importdatei, Datenqualität und bestehende Zielreferenzen prüfen.
- Die vorhandene CRM-Importfunktion wird durch diese Entscheidung **nicht** verändert.

## Historie / Ablösung

Historische CRM-Transfer-Readiness (Inventar, Qualitätsüberlegungen, Architektur-Empfehlung Variante B) bleibt nachvollziehbar erhalten und ist durch diese Entscheidung **als Grundlage einer eigenständigen Transferimplementierung abgelöst**.

Siehe auch:

- [`../roadmap/GO-LIVE-MASTERPLAN.md`](../roadmap/GO-LIVE-MASTERPLAN.md) ab Version `1.5.0`
- [`../readiness/PO-GO-PHASE2-buchbarkeitsmatrix-2026-12-02.md`](../readiness/PO-GO-PHASE2-buchbarkeitsmatrix-2026-12-02.md)
