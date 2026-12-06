# Findings – WP-P2-07 (UI-/Workflow-Abschluss)

Stand finaler UI-Closure-Browserlauf: **15/15 PASS**.  
Harness unverändert **80/80 PASS**. Keine P0/P1 Produktfehler. Keine Produkt-Fixes.

---

## Geschlossen in diesem Schritt

### F-UI-03 – Social-Leistungsarten (früher P2)

- **Klassifikation:** Testfehler (weiche Assertion + Race auf Platzhalter-Option)
- Produkt liefert Leistungsarten ohne Standardpreisliste
- Browser: 15/15 Combos + 4 Plattform-Workflows PASS
- **Status:** geschlossen

### F-UI-PROD – Spotproduktion im Wizard

- **Klassifikation:** Testfehler (falscher Wizard-Schritt; Soft-PASS „nicht angeboten“)
- Produktion auf Schritt 3 Konditionen; AT-01 Browser 23448 PASS
- **Status:** geschlossen

### F-ENV-01 – Veraltetes Frontend-Build

- **Status:** geschlossen für Abnahme (Rebuild 06.12.; ADR-003 für Staging)

### Zurückgezogene Fehlklassifikationen (Gate B)

| ID | Früher | Korrektur |
|---|---|---|
| F-ROLE-PM | FAIL 403 Calc | PASS deny |
| F-ROLE-MGMT | FAIL Admin | PASS allow |

---

## Offen / dokumentiert (P3, kein Go-live-Blocker)

### F-UI-01 – Login DE/EN gemischt

- „Email address“ / „Log in“ – kein Rechen-/Rechtefehler

### F-UI-02 – Technische Validierungstexte

- feldpfad-nahe Meldungen im Wizard

### F-AT18 – Statusaktionen kontextabhängig

- Stichprobenauftrag ohne sichtbare Aktion (0) – statusabhängig; vollständige Übergänge über CI-E2E belegt

---

## Nicht als Finding

- Matrix READY=0 bis PO-Freigabe
- Sparse 75 Zellen/Jahr bewusst nicht buchbar
- Barter ohne Tool-Fakturierung
- Steuer/Faktura Social OUT; S4-Ist 1500 wartet auf explizite PO-Kaufentscheidung
