# Gate C – Abdeckung AT-01…AT-21 (final)

Legende: H=Harness · B=Browser · R=Rechnung · P=Persistenz · D=Dispo · Ro=Rollen

| AT | Ergebnis | Umfang | B | R | P | D | Ro | Einschränkung |
|---:|---|---|---|---|---|---|---|---|
| 01 | **PASS** | Average RH 2027 inkl. Prod 600; Brutto 33600; N/N media 22848; Gesamt 23448 | ja (UI Konditionen) | ja | ja | ja | sales | UI-Closure: Produktion + 23448 Browser PASS |
| 02 | **PASS** | Calendar Zellensumme 6048 | repräsentativ | ja | — | — | — | Persist/Dispo über Spot-Repräsentanten |
| 03 | **PASS** | Festpreis Settlement nn=10000, Listenbrutto stabil | — | ja | — | — | — | |
| 04 | **PASS** | Tandem/Tridem Preview | — | ja | — | — | — | |
| 05 | **PASS** | Single Preview | — | ja | — | — | — | |
| 06 | **PASS** | 18 SWF Previews | — | ja | — | — | — | Profile repräsentieren Matrix-SWF |
| 07 | **PASS** | Contest avg+cal bookable | — | ja | — | — | — | |
| 08 | **PASS** | OA-TKP 41/41 + Browser Pre-Stream 100k×56=5600 Save/Dispo | ja | ja | ja | ja | — | UI-Closure AT-08; CI TKP-E2E ergänzend |
| 09 | **PASS** | Native free_price | B-exist. | ja | — | — | — | |
| 10 | **PASS** | Off-Air free_price | — | ja | — | — | — | |
| 11 | **PASS** | Sondersendung C 4 Inventare | — | ja | — | — | — | |
| 12 | **PASS** | Barter B + Werbewert | — | ja | — | — | — | |
| 13 | **PASS** | BAR-07 Filter Alle/B/Ohne + Summen | ja | — | — | — | sales | nach Asset-Rebuild |
| 14 | **PASS** | 17 LA; 15 Combos UI; 4 Plattform-Workflows; S4 1500 | ja | ja | ja | ja | — | F-UI-03 als Testfehler geschlossen |
| 15 | **PASS** | 8/8 Prod 2027 Preise | — | DB | — | — | — | |
| 16 | **PASS** | 75×2 Sparse + Negativrequest | — | DB/API | — | — | — | |
| 17 | **PASS** | Mixed Calc→Dispo | — | — | ja | ja | sales | |
| 18 | **PASS** | Statusmodell + CI Freigabe/Revision/Sonderfreigabe | ja | — | — | ja | disp | Abnahme-Stichprobe + CI-E2E-Zuordnung |
| 19 | **PASS** | Rückfrage/Kundenbestätigung via CI-E2E; Mail=log | — | — | — | — | — | bl-p8-02b/c, bl-p9-01a |
| 20 | **PASS** | Materialupload CI-E2E (Spot/OA) | — | — | — | — | — | bl-p9-01b, po-calc-tkp-d3d4 |
| 21 | **PASS** | Historische Werte stabil bei Reload | — | — | ja | — | — | |

**Gesamt:** 21/21 adressiert; nach UI-Closure vollständige PASS-Zuordnung, kein FAIL/BLOCKED.
