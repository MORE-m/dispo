# PERIOD-Testmatrix T01–T24 (nach REV-Korrektur und Browserabnahme)

Keine Soft-PASS. DEFERRED/COVERED sind keine Abnahme.

| ID | Ergebnis | Nachweis |
|---|---|---|
| PERIOD-T01 | PASS | Unit Calendar min/max; Browser DSP-DCP-001 `complete` Calendar+Average; SWF-Calendar-1 isoliert PASS |
| PERIOD-T02 | PASS | Feature closed Flight seed; Browser Spot-Karte zeigt übernommenen Flight |
| PERIOD-T03 | PASS | Unit OA-TKP Flight; Browser `dispo-ux-02-oa.spec.ts` Calc-Flight 01.04.–30.04.2026 |
| PERIOD-T04 | PASS | Browser Social: kein Auto-Zeitraum, manueller operativer Zeitraum 01.05.–21.05.2027 gespeichert |
| PERIOD-T05 | PASS | Browser A: drei Positionen → 01.03.–28.03.2027 in Calc, nach Save/Reopen und im Dispoauftrag |
| PERIOD-T06 | PASS | Browser B: Positionsende 21.→22.03.2027 aktualisiert Gesamtzeitraum |
| PERIOD-T07 | PASS | Browser B: Position 20.03.–28.03.2027 erweitert Gesamtende |
| PERIOD-T08 | PASS | Browser B: Entfernen der dritten Position, Gesamtende wieder 22.03.2027 |
| PERIOD-T09 | PASS | Unit Partial; Browser DSP-DCP-001 Partial mit Hinweis |
| PERIOD-T10 | PASS | Unit Open; Browser DSP-DCP-001 Open; UX-02 Draft ohne Zeitraum |
| PERIOD-T11 | PASS | Browser G: Entwurf ohne Zeitraum speicherbar |
| PERIOD-T12 | PASS | Browser G: Einreichen ohne Zeitraum/Ausnahme FAIL, Status bleibt Entwurf; Feature `period_open` allein FAIL |
| PERIOD-T13 | PASS | Browser H: Ausnahme ohne Begründung FAIL, Status bleibt Entwurf |
| PERIOD-T14 | PASS | Browser I: Ausnahme mit Begründung → Einreichen PASS |
| PERIOD-T15 | PASS | Browser J/F: Ausnahme später konkretisieren, Gesamtzeitraum 01.03.–14.03.2027, Ausnahme nicht mehr offen |
| PERIOD-T16 | PASS | Unit: Ende vor Beginn auch mit Ausnahme abgelehnt |
| PERIOD-T17 | PASS | Unit jahresübergreifende Ableitung; Invoice-End-Monate weiter manuell (Entscheidungsvorlage A–D) |
| PERIOD-T18 | PASS | Browser A/C: Calc→Dispo übernimmt Positions- und Gesamtzeitraum |
| PERIOD-T19 | PASS | Browser D: Teilübernahme nur Position 01.03.–14.03.2027, April-Position nicht übernommen |
| PERIOD-T20 | PASS | Browser K: abgelehnter historischer Auftrag behält 01.03.–28.03.2027 nach Reload |
| PERIOD-T21 | PASS | Browser K: Revision zeigt denselben Zeitraum und `Nachbesserung von`; Feature Revision kopiert Ableitung |
| PERIOD-T22 | PASS | Feature `postJson` Submit ohne Zeitraum / mit `period_open` allein abgelehnt |
| PERIOD-T23 | PASS | Browser O: neue Kalkulation, Ausnahme nicht vorausgewählt, Daten leer |
| PERIOD-T24 | PASS | Unit: Produktionszeilen ohne Zeitraum-Pflicht |

## Browser-Workflows A–P

| ID | Ergebnis | Suite |
|---|---|---|
| A | PASS | `dispo-ux-02-period.spec.ts` drei Positionen 01.03.–28.03.2027 |
| B | PASS | Position ändern/hinzufügen/entfernen |
| C | PASS | Save/Reopen und Dispo-Übernahme |
| D | PASS | Teilübernahme |
| E | PASS | `dispo-ux-02-social.spec.ts` |
| F | PASS | OA-Konkretisierung + Spot-Ausnahme konkretisieren |
| G | PASS | fehlender Zeitraum ohne Ausnahme: Einreichen FAIL |
| H | PASS | Ausnahme ohne Begründung: Einreichen FAIL |
| I | PASS | Ausnahme mit Begründung: Einreichen PASS |
| J | PASS | nachträgliche Konkretisierung |
| K | PASS | historischer Auftrag + Revision |
| L | PASS | Kampagne/Produkt speichern und wiederöffnen |
| M | PASS | Rechnungsmonate + Rechnungsempfänger |
| N | PASS | Zeitstempel + Rollen |
| O | PASS | neue Kalkulation ohne vorausgewählte Ausnahme |
| P | PASS | Spot/OA/Social inkl. Inventarlogo |

Isolierte SQLite-Ports: UX-02 Period 8048, OA 8049, Social 8050.
