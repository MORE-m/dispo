# Social S4 – kaufmännische Verifikation (ACCEPTED)

**Lauf:** finaler Harness 2026-12-06 · Produkt-SHA `bbaae887…` · DB Abnahme isoliert  
**PO-Status:** **ACCEPTED** (verbindliche PO-Freigabe 06.12.2026; inkl. separater kaufmännischer S4-Freigabe)

## Verbindlicher Rechenfall (PO-ABNAHME)

| Bestandteil | Typ | EUR |
|---|---|---:|
| Leistung 1 | Social-Line | 250,00 |
| Leistung 2 | Social-Line | 250,00 |
| Leistung 3 | Social-Line | 300,00 |
| **Medienleistungen** | | **800,00** |
| Booster | `social_booster.amount` | 150,00 |
| Produktion | `social_media_production` | 200,00 |
| Fremdkosten | `external_costs` | 100,00 |
| Influencer-Kosten | `influencer_production` | 250,00 |
| **Kundeninvestment N/N** | | **1.500,00** |

## Implementierte Semantik (Ist, unverändert)

Aus `SocialMediaEngine`:

- `media_gross` = Summe Leistungszeilen (**ohne** Booster/Zusatz) = **800,00**
- `nn_invest` = media_nn + Booster + Summe production_lines = **1.500,00**
- Rabatt/AE: hard disabled (`is_discountable=false`, `is_ae_eligible=false`); Positionsrabatt → 422
- Individualpreise zulässig (keine Social-Standardpreise)
- Steuer / Weiterberechnung / Fakturierung: **außerhalb des Dispo-Tools**

Keine Änderung der bestehenden Berechnungslogik durch die Freigabe.

### Soll/Ist finaler Preview

| Feld | Soll | Ist | |
|---|---:|---:|---|
| media_gross | 800,00 | **800,00** | PASS |
| nn_invest (Kundeninvestment) | 1.500,00 | **1.500,00** | PASS |
| Rabatt 10 % | abgewiesen | abgewiesen | PASS |

Persistenz: Save + Dispo-Übernahme PASS (`calc`/`dispo` im Harness-Detail AT-14).

UI-Closure: Leistungsarten ohne Standardpreisliste wählbar (15 Combos + 4 Plattform-Workflows Browser PASS). Früherer Soft-PASS „keine Leistungsart“ = Testfehler, überholt.

## Was ist geregelt / implementiert / freigegeben?

| Frage | Antwort |
|---|---|
| Individualpreis ohne Standardliste (S05) | **ACCEPTED** |
| Rabatt/AE deaktiviert | **ACCEPTED** (fail-closed) |
| Booster additiv im Kunden-N/N | **ACCEPTED** (nicht in media_gross) |
| Produktion/Fremd/Influencer als production_lines | **ACCEPTED**, nicht rabatt-/AE-fähig |
| Steuer / Weiterberechnung / Fakturierung | **außerhalb Tool** – kein Blocker |
| UI Leistungsarten je Inventar | Browser 15 Combos + 4 Plattformen PASS |

## PO-Entscheidung

**S4 fachlich freigegeben** (06.12.2026):

1. Kundeninvestment = Medien 800 + Booster 150 + Zusatz 550 = **1.500 EUR**.
2. `media_gross` zeigt nur Medienleistungen 800 – Booster/Zusatz separat, aber im N/N enthalten.
3. Keine Standardpreisliste; keine doppelte Kostenberechnung im geprüften Fall.
4. Steuer/Faktura bewusst **OUT**.
