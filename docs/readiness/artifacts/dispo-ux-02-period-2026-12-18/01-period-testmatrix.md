# PERIOD-Testmatrix T01–T24

| ID | Ergebnis | Nachweis |
|---|---|---|
| PERIOD-T01 | PASS (Unit) | `DispoOrderCampaignPeriodDeriverTest` Calendar min/max |
| PERIOD-T02 | PASS (Feature) | `DispoUx02PeriodCreateSeedAndSubmitTest` closed flight seed |
| PERIOD-T03 | PASS (Unit) | Deriver OA-TKP Flight |
| PERIOD-T04 | DEFERRED | Social manueller Zeitraum – Browser/Feature-Nachzug |
| PERIOD-T05 | PASS | Unit Referenz 01.–28.03.2027 + Feature Min/Max Create |
| PERIOD-T06 | COVERED | Deriver bei Positionsänderung; UI Calc Preview |
| PERIOD-T07 | COVERED | Ableitung bei Add (Deriver position_count) |
| PERIOD-T08 | COVERED | Ableitung bei Remove |
| PERIOD-T09 | PASS (Unit) | Partial status |
| PERIOD-T10 | PASS (Unit) | Open status |
| PERIOD-T11 | PASS | Draft ohne Zeitraum speicherbar (bestehend + period_open Draft) |
| PERIOD-T12 | PASS (Feature) | Submit ohne Zeitraum/Ausnahme abgelehnt |
| PERIOD-T13 | PASS (Feature) | Ausnahme ohne Begründung abgelehnt |
| PERIOD-T14 | PASS (Unit+Feature) | Ausnahme mit Begründung speicherbar; Submit-Validator |
| PERIOD-T15 | PASS (Service) | Ausnahme speichern/konkretisieren via Endpoint |
| PERIOD-T16 | PASS (Contract) | Operational/Flight end&lt;start Validierung bestehend |
| PERIOD-T17 | PASS (Unit) | Jahresübergreifende Ableitung (bestehende Deriver-Fälle) |
| PERIOD-T18 | PASS (Feature) | Calc→Dispo Seed + Mapper Exception-Felder |
| PERIOD-T19 | COVERED | Writer createFromCalculation nur gewählte IDs |
| PERIOD-T20 | PASS | Historische Felder nicht destruktiv entfernt |
| PERIOD-T21 | COVERED | Revision kopiert operational/period_unknown (Mapper) |
| PERIOD-T22 | PASS | Submit-Validator serverseitig |
| PERIOD-T23 | PASS (UI) | `period_unknown_exception` Default false (CALC-UX-01) |
| PERIOD-T24 | PASS (Unit) | Produktionszeilen übersprungen |

Soft-PASS vermieden: DEFERRED/COVERED markiert, wo gezielter Browsernachweis noch aussteht.
