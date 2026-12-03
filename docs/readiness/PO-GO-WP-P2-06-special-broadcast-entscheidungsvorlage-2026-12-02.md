# WP-P2-06 – Entscheidungsvorlage: Sondersendung 4 × 90 Sekunden (`special_broadcast`)

**Datum:** 2026-12-02  
**Status:** PO-DETAIL-OPEN – **keine Implementierung** in WP-P2-06  
**Basis:** lokaler Bestand `dispo_mat_core` (schreibfrei) + vorhandene Berechnungsarchitektur

## Ist-Zustand (lokal)

| Feld | Wert |
|---|---|
| Key | `special_broadcast` |
| Name | Sondersendung (4x90Sek) |
| Kind | `spot_classic` |
| Method-Mode | `inherit` |
| Medium-Methoden | keine |
| Effektives Profil (Kategorie) | `swf_trailer` × average/calendar |
| Kategorie | `special_advertising_formats` |
| Aktive Inventarregeln | 4 (RH, ROCK, OLDIE, CARAVAN) |
| Aufschlag | `0.0000` (explizit) |
| Default-Länge (Regel) | 30 s (nicht 90) |
| Buchungskennzeichen | `SWF (K)` / `UC` |
| Matrix | 8× BLOCKED (average+calendar) |

**Nicht freigegeben:** keine Kind-/Methoden-/Profiländerung; kein Repair-Target.

## Beantwortung der 10 PO-Fragen

1. **Inventare:** Radio Hamburg, ROCK ANTENNE Hamburg, 80er 90er OLDIE ANTENNE Hamburg, CARAVAN.fm.
2. **Preisgrundlagen:** Spotsekundenpreislisten 2026/2027 für diese Sender vorhanden; kein separates Sondersendungs-Preispaket.
3. **Aufschläge/Längen:** Aufschlag 0 %; Regel-Länge 30 s (nicht 4×90). Keine Komponentenstruktur hinterlegt.
4. **Vier einzelne 90-s-Komponenten:** technisch über Spot-Classic-Komponentenmodell denkbar, aber aktuell kein `component_profile` und keine 90-s-Defaults.
5. **Vorhandene Komponentenlogik:** Tandem/Tridem (`SpotComponentProfile`) existieren; keine freigegebene 4-Komponenten-Variante für SWF.
6. **Feste Paketstruktur:** fachlich nahe am Namen „4 × 90“, technisch nicht vorbereitet.
7. **Average:** bei Spot-Classic mit Index; bei Trailer ohne Index. Vier Ausstrahlungen mit unterschiedlichen Stunden brauchen Planner/Calendar oder vier Positionen.
8. **Calendar:** Spot-Classic-Calendar unterstützt stundenbezogene Planung; feste Vierer-Paketlogik fehlt.
9. **Unterschiedliche Ausstrahlungsstunden:** bei einer Gesamtposition Mittelwert-/Planner-Frage; bei vier Positionen klar getrennt, Dispo sieht vier Zeilen.
10. **Dispo-Bedarf:** Kennzeichnung als Sondersendung, 4×90-Struktur oder Hinweis, Buchungskennzeichen `SWF (K)`, ggf. Komponentenrollen/Uhrzeiten, Preisgrundlage.

## Varianten (keine Auswahl)

Symbolische/fiktive Preise nur zur Illustration (`P` = Sekundenpreis, `G` = vereinbarter Gesamtpreis).

### A – Vier separat kalkulierte 90-Sekunden-Bestandteile

Vier Dispo-/Calc-Positionen à 90 s, je Spot Classic (Average oder Calendar).  
Beispiel Average (fiktiv): `spots×P×90×Index×(1+Aufschlag)`.  
**Pro:** vorhandene Engine. **Contra:** kein erzwungenes Paket; manuelle Vierfachanlage.

### B – Eine Position mit vier fest definierten Komponenten

Erweiterung analog Tandem/Tridem auf 4×90.  
Beispiel: Summe der vier Komponentenbruttos.  
**Pro:** eine Position. **Contra:** neues Komponentenprofil / Engine-Erweiterung nötig.

### C – Frei vereinbarter Gesamtpreis + Planungshinweise

`free_position` mit strukturiertem Hinweis „4 × 90 Sekunden“.  
Beispiel: `G` als `free_price`.  
**Pro:** Engine vorhanden. **Contra:** keine Sekunden-/Stundenpreisableitung.

### D – Andere vorhandene Logik

Trailer-Profil ohne Index für Gesamtlänge 360 s oder 90 s – fachlich unpassend zum Namen „4 × 90“ und zu unterschiedlichen Stunden.

## Empfehlung (nicht bindend)

Variante **A** oder **B**, je nachdem ob die Dispo ein festes Paket oder vier planbare Bestandteile braucht. Variante C nur wenn Preis immer individuell verhandelt wird.

**Kleinster nächster Schritt:** PO wählt A/B/C/D und ob Average, Calendar oder beides Pflicht sind.
