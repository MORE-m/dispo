# Fehlende Preise 2027 – Lieferliste für den PO

**Datum:** 2026-12-02  
**Quelle:** `dispo_mat_core` read-only  
**Keine Preise erfunden oder geändert**

## 1. Spot-Werbepreise 2027

Für alle acht Spot-/Kombi-Inventare mit 2026-Listen existieren **aktive 2027-Listen** mit gleicher Item-Anzahl (42–72).  
**Keine Spotpreis-Stunden-Lücke 2027** in diesem Bestand.

Importweg: bestehende Preisanlieferung XLSX / Admin-Preislisten-Import (unverändert).

## 2. Produktionspreise 2027 (`spot_production`)

Einheit: EUR je Spotproduktion (wie 2026).  
Fachlich eigenständige Listen je Inventar (keine gemeinsame Zuordnung im Schema).

| Inventar | Preisjahr | Preisart | Einheit | Status | 2026-Referenz (nur Orientierung, kein Sollwert) | Ursache |
|---|---:|---|---|---|---:|---|
| MORE Hamburg-Kombi | 2027 | Produktionspreis `spot_production` | EUR | **vorhanden** (600,00) | 600,00 | — |
| MORE Hamburg-Kombi+ | 2027 | Produktionspreis `spot_production` | EUR | **FEHLT** | 600,00 | keine active Liste 2027 |
| Radio Hamburg | 2027 | Produktionspreis `spot_production` | EUR | **FEHLT** | 600,00 | keine active Liste 2027 |
| ROCK ANTENNE Hamburg | 2027 | Produktionspreis `spot_production` | EUR | **FEHLT** | 400,00 | keine active Liste 2027 |
| 80er 90er OLDIE ANTENNE Hamburg | 2027 | Produktionspreis `spot_production` | EUR | **FEHLT** | 400,00 | keine active Liste 2027 |
| CARAVAN.fm | 2027 | Produktionspreis `spot_production` | EUR | **FEHLT** | 400,00 | keine active Liste 2027 |
| ffn Hamburg Plus | 2027 | Produktionspreis `spot_production` | EUR | **FEHLT** | 400,00 | keine active Liste 2027 |
| RADIO BOLLERWAGEN DAB+ Hamburg | 2027 | Produktionspreis `spot_production` | EUR | **FEHLT** | 400,00 | keine active Liste 2027 |

Pflegeweg: Admin Produktionspreislisten / bestehende Lieferwege laut PO-BLP502; **Importfunktion nicht ändern**.  
PO-04: vor Mitarbeiter-UAT vollständig.

OA-/Podcast-/Event-Kombis: keine Spotproduktionslisten 2026 → für 2027 hier nicht als Lücke geführt (außer PO fordert explizit eigene Typen).

## 3. OA-TKP 2027

Active Liste 2027.1 mit 41 Items – **vollständig** gegenüber 2026.1.

## 4. Sonderwerbeform- / Aufschlags-„Preise“

SWF nutzt Spot-Sekundenpreise + `surcharge_percent` auf der Inventarregel (Trailer 30 %, Allonge 30 %, Promo 50 %, Contest 50 %).  
Keine separate SWF-Preisfamilie 2027. Aufschläge lokal gesetzt – **keine Aufschlagslücke 2027** in den vier Kern-SWF.

## 5. Social / Events / Barter

Keine Preisfamilien im System. Nach PO-Entscheidung zu Methode/Preismodell separate Lieferliste.

## 6. Zusammenfassung für den PO

Bitte liefern:

1. Sieben Produktionspreise 2027 (Inventare oben, Typ Spotproduktion, EUR, Rabatt-/AE-Flags analog Vorgabe).  
2. Keine Spotstunden 2027 nachliefern (Bestand ok).  
3. Social/Events/Barter-Preise erst nach Methodenentscheidung.
