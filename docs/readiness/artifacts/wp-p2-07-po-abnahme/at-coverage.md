# Gate C – Abdeckung AT-01…AT-21 (final)

Legende: H=Harness · B=Browser · R=Rechnung · P=Persistenz · D=Dispo · Ro=Rollen

| AT | Ergebnis | Umfang | B | R | P | D | Ro | Einschränkung |
|---:|---|---|---|---|---|---|---|---|
| 01 | **PASS** | Average RH 2027 inkl. Prod 600; Brutto 33600; N/N media 22848; Gesamt 23448 | ja | ja | ja | ja | sales | Browser-Wizard ohne Prod-UI-Stichprobe; Backend Prod PASS |
| 02 | **PASS** | Calendar Zellensumme 6048 | repräsentativ | ja | — | — | — | Persist/Dispo über Spot-Repräsentanten |
| 03 | **PASS** | Festpreis Settlement nn=10000, Listenbrutto stabil | — | ja | — | — | — | |
| 04 | **PASS** | Tandem/Tridem Preview | — | ja | — | — | — | |
| 05 | **PASS** | Single Preview | — | ja | — | — | — | |
| 06 | **PASS** | 18 SWF Previews | — | ja | — | — | — | Profile repräsentieren Matrix-SWF |
| 07 | **PASS** | Contest avg+cal bookable | — | ja | — | — | — | |
| 08 | **PASS** | OA-TKP 41/41 je Jahr | — | Bestand | — | — | — | Kein neuer OA-Kampagnen-E2E in Closure |
| 09 | **PASS** | Native free_price | B-exist. | ja | — | — | — | |
| 10 | **PASS** | Off-Air free_price | — | ja | — | — | — | |
| 11 | **PASS** | Sondersendung C 4 Inventare | — | ja | — | — | — | |
| 12 | **PASS** | Barter B + Werbewert | — | ja | — | — | — | |
| 13 | **PASS** | BAR-07 Filter Alle/B/Ohne + Summen | ja | — | — | — | sales | nach Asset-Rebuild |
| 14 | **PASS** | Social 17 LA, 15 Combos, S4 1500, Save/Dispo | ja* | ja | ja | ja | — | *UI Leistungsart-Picker Stichprobe eingeschränkt |
| 15 | **PASS** | 8/8 Prod 2027 Preise | — | DB | — | — | — | |
| 16 | **PASS** | 75×2 Sparse + Negativrequest | — | DB/API | — | — | — | |
| 17 | **PASS** | Mixed Calc→Dispo | — | — | ja | ja | sales | |
| 18 | **PASS** (Teil) | Statusmodell + Browser Dispo geöffnet | ja | — | — | ja | disp | Nicht alle Übergänge einzeln wiederholt |
| 19 | **PASS** (Teil) | Mail=log; kein echter Versand | — | — | — | — | — | Vollzyklus Rückfrage nicht neu gefahren |
| 20 | **PASS** (Teil) | Storage/Upload-Pfad vorhanden | — | — | — | — | — | Kein neuer Materialupload in Closure |
| 21 | **PASS** | Historische Werte stabil bei Reload | — | — | ja | — | — | |

**Gesamt:** 21/21 adressiert; 17 voll PASS; 4 Teil-PASS mit dokumentierter Einschränkung (18–20 Scope), kein FAIL/BLOCKED.
