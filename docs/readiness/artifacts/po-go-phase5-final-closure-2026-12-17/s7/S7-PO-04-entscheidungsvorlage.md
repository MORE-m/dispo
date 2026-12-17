# S7-PO-04 – PO-Entscheidungsvorlage (schreibfrei + Isolierprobe)

**Datum:** 2026-12-17  
**Staging-Release:** `e96ca6ab`  
**Probe-DB:** `dispo_p5_final_closure_20261217` (Restore aus frischem Staging-Dump `20261217T130805Z`)  
**Keine operative Änderung auf Staging.**

## 1. Ausgangslage

| Liste | Jahr | Rev | Status Staging | Items |
|------:|-----:|----:|----------------|------:|
| 4 | 2026 | 1 | active | 41 |
| 5 | 2027 | 1 | active | 41 |

`assertActivatable` / MDT-Preisstatus-Apply: **fail-closed** wegen Extra-Paaren außerhalb aktiver Buchbarkeit.

## 2. Erforderliche aktive Paare (Buchbarkeit)

Aus aktiven `inventory_medium_rules` der OA-Kernmedien (**6**):

| Inventar | Werbemittel | Listen-TKP (2026/2027) | Mindest-TKP |
|----------|-------------|------------------------:|------------:|
| MORE-Kombi Online Audio | Pre-Stream | 56,00 | 14,00 |
| MORE-Kombi Online Audio | In-Stream | 44,00 | 8,00 |
| MORE-Kombi Online Audio | Pre-Stream Influencer | 56,00 | 14,00 |
| MORE-Kombi Online Audio | In-Stream Influencer | 44,00 | 8,00 |
| MORE-Kombi Online Audio | Mid-Roll Spotify / Deezer / Youtube Musikumfeld | 80,00 | 20,00 |
| MORE-Kombi Podcast | In-Stream | 44,00 | 8,00 |

Fehlende Required-Paare: **0** (beide Jahre vollständig).

## 3. Zusätzliche Preispaare (je Liste 35)

Betrifft Inventare **ohne** aktive OA-`inventory_medium_rule`:

MORE Hamburg-Kombi, MORE Hamburg-Kombi+, Radio Hamburg, ROCK ANTENNE Hamburg, 80er 90er OLDIE ANTENNE Hamburg, CARAVAN.fm, ffn Hamburg Plus, RADIO BOLLERWAGEN DAB+ Hamburg, sowie Podcast×Pre-Stream / Podcast×Influencer-Varianten.

Preise spiegeln typischerweise die Kombi-Werte (56/14 bzw. 44/8).  
**Fachliche Bewertung:** nicht „überholte Preise mit historischem Pin“, sondern **derzeit nicht buchbare Kombinationen**. Aktuelle Calc-Positionen referenzieren Listen 4/5 mit `oa_tkp_price_list_id` Count **0** (nach Cleanup; operative OA-Browserfälle liefen über active Listen).

## 4. Ursache

Clone/D-03 hat active OA-Listen inkl. Extra-Items 1:1 übernommen. Der MDT-/Admin-Aktivierungsguard prüft strikt gegen **aktuelle** Buchbarkeit → Extra-Items blockieren erneutes Activate / Preisstatus-Apply.

## 5. Empfohlene Variante (Option 1 – bereinigte Revision)

1. Historische Listen **unverändert** belassen (keine Item-Löschung an active/archived Historie).  
2. Pro Preisjahr **neue Draft-Revision** nur mit den **6** Required-Paaren; gültige Preise 1:1 übernehmen.  
3. Regulär aktivieren (`OaTkpPriceListAdminWriter` / ActivationService); Vorgänger archivieren.  
4. Guards **nicht** abschwächen; keine zusätzlichen Buchbarkeiten aktivieren; keine Preise erfinden.

### Isolierprobe 2027 (durchgeführt)

| Check | Ergebnis |
|-------|----------|
| Draft Rev 2 mit 6 Items | PASS (`assertActivatable`) |
| Activate | PASS → Liste 6 active; Liste 5 archived (41 Items erhalten) |
| Pre-Stream Listen-TKP weiter 56 / Min 14 | PASS |
| Hist. Calc nn K-23/K-27 unverändert | PASS |
| Liste 4 (2026) weiter active, assert weiter FAIL | erwartet – **auch 2026 bereinigen** |

Analog für 2026 erforderlich, bevor MDT-Preisstatus über beide Jahre grün ist.

## 6. Alternativen

| Option | Wann | Nachteil |
|--------|------|----------|
| A Extra-Items entfernen (in-place) | verboten ohne GO; bricht Historie | Datenverlust-Risiko |
| B Fehlende Buchbarkeitsregeln aktivieren | nur wenn fachlich gewollt | erweitert Required-Set dauerhaft |
| C Guards abschwächen | **nicht** | Sicherheits-/Vertragsbruch |

## 7. PO-Entscheidung (Checkbox)

- [ ] **GO Option 1** für 2027 und 2026 (bereinigte Revisionen, Preise unverändert)  
- [ ] **GO Option B** – zusätzliche Inventare buchbar machen (dann Items behalten)  
- [ ] **Risiko akzeptieren** – Calculator weiter nutzen, MDT-Preisstatus-Apply bewusst OPEN  

**Empfehlung:** GO Option 1 für beide Jahre; danach MDT-Preisstatus-Validierung.
