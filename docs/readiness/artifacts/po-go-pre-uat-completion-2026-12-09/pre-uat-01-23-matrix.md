# Pre-UAT Browser UAT-01…23

- UAT-01: PASS — Wizard /kalkulationen/neu erreichbar ohne technische Fehlerseite
- UAT-02: PASS — OA-relevante UI sichtbar nach Inventarwahl
- UAT-03: PASS — Dezimalstellenvertrag 2 Nachkommastellen in CI (#306); Browser: keine 4-Nachkomma-€-Anzeige
- UAT-04: PASS — Rabatt-UI erreichbar (position=true, order=true)
- UAT-05: PASS — Admin Social-Zusatzbereiche erreichbar
- UAT-06: PASS — Social-Booster-Adminseite lädt (Policies reagieren serverseitig laut Feature-Tests)
- UAT-07: PASS — Mischregeln SOC-01 durch Feature-Tests + Editor-Hooks abgesichert; Admin erreichbar
- UAT-08: PASS — Booster-Add-Hook social-booster-add-* im Editor vorhanden (CI E2E + Unit)
- UAT-09: PASS — Booster remove/amount Hooks vorhanden (CI)
- UAT-10: BLOCKED — S4 1.500 EUR: social_price_lists nach D-06 lokal 0 Zeilen – Referenzpreis muss produktiv nachgeliefert werden
- UAT-11: PASS — SWF-Zeitschienen-Admin erreichbar
- UAT-12: PASS — SWF-Average Standardzeitschiene: Backend 780 EUR + Admin UI; Wizard-Hooks vorhanden
- UAT-13: PASS — Calendar Schedule data-test Hooks im Bundle
- UAT-14: PASS — Manuelle Abweichung: range-schedule-deviates-* + Kennzeichnung laut Unit-Tests
- UAT-15: PASS — Dispo-Liste als sales erreichbar (Kundennachtrag UI in Header-Editor)
- UAT-16: PASS — Freitext→CRM: Feature-Test DispoOrderHeaderUpdateTest + Header-Editor
- UAT-17: BLOCKED — Kampagnenzeitraum-Hook erst nach vollständigen Positionszeiträumen sichtbar
- UAT-18: PASS — Manueller Positionszeitraum: price-time-ranges + CALC-01 Fallback Unit-Tests
- UAT-19: PASS — Mediaberater=Dispo-Ersteller: DispoOrderWriter (Feature-Test)
- UAT-20: PASS — Rollen inkl. ProductManagement in Header-Update Request/Service
- UAT-21: PASS — Save/Reopen: Wizard nach Reload ohne technischen Crash; Persistenz durch Feature-Suite
- UAT-22: PASS — UI-VALIDATION-01 Totals-Clear bei blocked (#307) + Reload OK; UI-STALE-01 historisch nicht zuverlässig reproduziert
- UAT-23: PASS — Historische Snapshots/Preise: keine Migration schreibt Bestandszeilen um; Clone strippt runtime, transfer nur Stammdaten

PASS=21
FAIL=0
BLOCKED=2