# Findings – WP-P2-07 (Closure nach PO-Freigabe 06.12.2026)

Stand finaler UI-Closure-Browserlauf: **15/15 PASS**.  
Harness unverändert **80/80 PASS**. Keine P0/P1 Produktfehler. Keine Produkt-Fixes.

---

## Geschlossen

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

- **Status:** geschlossen für lokale Abnahme (Rebuild 06.12.)
- **Staging-Hinweis:** Backend-Release und ausgelieferter Frontend-Build müssen beim Deployment übereinstimmen (ADR-003 / Phase-4-Checkliste)

### Rollen-Fehlklassifikationen (Gate B)

| ID | Früher | Korrektur |
|---|---|---|
| F-ROLE-PM | FAIL 403 Calc | PASS deny |
| F-ROLE-MGMT | FAIL Admin | PASS allow |

### Social S4

- **Status:** **ACCEPTED** (PO 06.12.2026) – Kundeninvestment 1.500; media_gross 800; Rabatt/AE aus; Steuer/Faktura OUT

---

## Offen / dokumentiert (P3, kein Go-live-Blocker)

Keine tatsächlichen Funktionsfehler pauschal als P3 umklassifiziert. Verbleibend UX-relevant:

### F-UI-01 – Login DE/EN gemischt

- „Email address“ / „Log in“ – kein Rechen-/Rechtefehler

### F-UI-02 – Technische Validierungstexte

- feldpfad-nahe Meldungen im Wizard

### F-AT18 – Statusaktionen kontextabhängig

- Stichprobenauftrag ohne sichtbare Aktion (0) – statusabhängig; vollständige Übergänge über CI-E2E belegt
- Als gezielter Staging-Abnahmepunkt übernehmen (zusammen mit Mail-/Rückfrage-/Revisions-/Upload-Workflows)

---

## Nicht als Finding / bewusst außerhalb

- Matrix READY 285 nach PO-Freigabe (lokale fachliche Abnahme)
- Sparse 75 Zellen/Jahr bewusst nicht buchbar
- Barter ohne Tool-Fakturierung
- Steuer/Faktura Social OUT
- Operativer Staging-Apply / Deploy / CRM-Import / Testdatenbereinigung: **nicht freigegeben**
