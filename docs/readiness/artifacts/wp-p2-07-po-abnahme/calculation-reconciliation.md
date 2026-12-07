# Rechnerische Gegenprüfung (final)

Unabhängige Sollwerte aus Preislisten / Formeln (`docs/berechnungslogik.md`).

## AT-01 Spot Classic Average + Produktion

### Eingaben

RH 2027 · Spot Classic · Average · 20 s (Index 105) · Mo–Fr 06–18 · 40 Spots · Rabatt 20 % · AE 15 % · Spotproduktion qty 1 (Liste 600 EUR)

### Preisliste `mo_fr` 6…17

43+70+62+44+32+31+33+33+33+33+34+32 = 480 → Ø **40,00**

### Soll

| Stufe | EUR |
|---|---:|
| Media-Brutto = 40 × 20 × 1,05 × 40 | **33.600,00** |
| −20 % Rabatt | −6.720,00 → 26.880,00 |
| −15 % AE | −4.032,00 → Media-N/N **22.848,00** |
| + Spotproduktion (nicht AE-/Rabatt-fähig laut Vertrag) | +600,00 |
| **Gesamtinvestment (nn_invest)** | **23.448,00** |

### Ist (finaler Harness)

| Feld | Ist |
|---|---|
| media_gross | 33.600,00 |
| production line_gross | 600,00 |
| nn_invest | **23.448,00** |

**Klärung:** 22.848,00 = reiner Media-N/N. 23.448,00 = Gesamtinvestment inkl. Produktion.  
UI-Closure: Produktion auf Schritt **Konditionen** hinzugefügt; Browser zeigt **23.448** (früherer Soft-PASS ohne Produktion = Testfehler, überholt).

## AT-02 Calendar

Zellen RH 2027: (2×62 + 3×44 + 1×32) × 20 × 1,05 = **6.048,00** = Engine PASS

## AT-03 Festpreis-Settlement

Listen-Brutto Average-Basis 33.600,00 unverändert; `fixed_price_nn=10.000,00` → nn_invest **10.000,00** PASS

## AT-04 / AT-05 Tandem/Tridem/Single

Bookable + Preview RH Average PASS (Komponentenlabels vertragskonform)

## AT-06 / AT-07 SWF + Contest

18 SWF Previews PASS; Contest Average+Calendar bookable PASS

## AT-08 OA-TKP

2026/2027 je **41** Items active PASS (Preisauflösung Bestand)

## AT-09 / AT-10 / AT-11 Free Position

`free_price` ohne ×4 / ohne Sekundenindex; Sondersendung 4 Inventare à 4.000 PASS

## AT-12 Barter

Kennzeichen `Gegengeschäft (B)`; Werbewert > 0; Average PASS

## AT-14 Social S4

media_gross **800,00** · nn_invest **1.500,00** (= 800+150+200+100+250) PASS · Save/Dispo PASS
