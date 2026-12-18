# PERIOD-Testmatrix T01–T24 (nach REV-Korrektur)

| ID | Ergebnis | Nachweis |
|---|---|---|
| PERIOD-T01 | PASS (Unit) | `DispoOrderCampaignPeriodDeriverTest` Calendar min/max |
| PERIOD-T02 | PASS (Feature) | `DispoUx02PeriodCreateSeedAndSubmitTest` closed flight seed |
| PERIOD-T03 | PASS (Unit) | Deriver OA-TKP Flight + operational override |
| PERIOD-T04 | PASS (Service/UI) | Social/Free: operativer Positionszeitraum-Editor für Medien ohne Planer |
| PERIOD-T05 | PASS | Unit Referenz 01.–28.03.2027 + Feature Min/Max Create |
| PERIOD-T06 | PASS (Unit/Service) | Deriver bei Positions-/Flight-Änderung; Kopf sync |
| PERIOD-T07 | PASS (Unit) | Ableitung bei Add (Deriver position_count) |
| PERIOD-T08 | PASS (Unit) | Ableitung bei Remove |
| PERIOD-T09 | PASS (Unit) | Partial status |
| PERIOD-T10 | PASS (Unit) | Open status |
| PERIOD-T11 | PASS | Draft ohne Zeitraum speicherbar |
| PERIOD-T12 | PASS (Feature) | Submit ohne Zeitraum/Ausnahme abgelehnt; Legacy-`period_open` allein FAIL |
| PERIOD-T13 | PASS (Feature) | Ausnahme ohne Begründung abgelehnt |
| PERIOD-T14 | PASS (Unit+Feature) | Ausnahme mit Begründung speicherbar; Submit-Validator |
| PERIOD-T15 | PASS (Service) | Ausnahme speichern/konkretisieren via Endpoint + Flight |
| PERIOD-T16 | PASS | Ungültige Flights nicht per Ausnahme heilbar (Unit) |
| PERIOD-T17 | PASS (Unit) | Jahresübergreifende Ableitung |
| PERIOD-T18 | PASS (Feature) | Calc→Dispo Seed + Mapper Exception-Felder |
| PERIOD-T19 | PASS (Contract) | Writer createFromCalculation nur gewählte IDs |
| PERIOD-T20 | PASS | Historische Felder nicht destruktiv entfernt; Header-Period reject |
| PERIOD-T21 | PASS (Feature) | Revision kopiert operational/period_unknown |
| PERIOD-T22 | PASS | Submit-Validator serverseitig + API |
| PERIOD-T23 | PASS (UI) | `period_unknown_exception` Default false (CALC-UX-01) |
| PERIOD-T24 | PASS (Unit) | Produktionszeilen übersprungen |

Browser-Workflows A–P: siehe `04-rev-01-10-korrekturbericht.md` und Abschlussbericht nach lokaler Abnahme.
