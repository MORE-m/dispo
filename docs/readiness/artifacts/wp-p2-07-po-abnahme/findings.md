# Findings – WP-P2-07 (final Closure)

Stand finaler Läufe: Harness **80/80 PASS**, Browser **10/10 PASS**.  
Keine P0/P1 Produktfehler. Keine Produkt-Fixes in diesem Auftrag.

---

## Offen / dokumentiert

### F-ENV-01 – Veraltetes Frontend-Build (Umgebung) – **entschärft**

- **Priorität:** P1 Umgebung → nach Rebuild erledigt
- Vor Rebuild (25.11.) fehlten BAR-07/Social-UI
- Nach Rebuild 06.12. 15:17: finaler Browser PASS
- Staging-Absicherung: ADR-003 (CI baut Assets und liefert sie aus)
- **Status:** geschlossen für Abnahme; Deploy-Checkliste beachten

### F-UI-01 – Login DE/EN gemischt

- **Priorität:** P3
- „Email address“ / „Log in“ – kein Rechen-/Rechtefehler

### F-UI-02 – Technische Validierungstexte

- **Priorität:** P3
- z. B. feldpfad-nahe Meldungen im Wizard

### F-UI-03 – Social Leistungsarten-Picker (Browser-Stichprobe)

- **Priorität:** P2
- Facebook wählbar; in einer Browser-Stichprobe keine Leistungsart für Individualpreis sichtbar
- Backend S4 mit Leistungen/Booster/Zusatz **vollständig PASS** inkl. Save/Dispo
- **Empfehlung:** UI-Inventar×Leistungsart-Sichtbarkeit nachziehen – **kein S4-Rechenblocker**

### F-AT18 – Statusaktionen kontextabhängig

- **Priorität:** P3
- Disposition öffnete Dispo ohne sofort sichtbare Status-Aktion (0) – statusabhängig; kein Workflow-Bruch nachgewiesen

---

## Zurückgezogene Fehlklassifikationen

| ID | Früher | Korrektur |
|---|---|---|
| F-ROLE-PM | FAIL 403 auf Calc | PASS deny – Vertrag |
| F-ROLE-MGMT | FAIL Admin sichtbar | PASS allow – `canAccessAdministration` |

---

## Nicht als Finding

- Matrix READY=0 bis PO-Freigabe
- Sparse 75 Zellen/Jahr bewusst nicht buchbar
- Barter ohne Tool-Fakturierung (BAR-04-A)
- Steuer/Faktura Social OUT
