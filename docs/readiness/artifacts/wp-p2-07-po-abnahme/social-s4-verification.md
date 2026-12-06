# Social S4 – kaufmännische Verifikation (final)

**Lauf:** finaler Harness 2026-12-06 · SHA `bbaae887…` · DB Abnahme isoliert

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
| **Summe additiv** | | **1.500,00** |

## Implementierte Semantik (Ist)

Aus `SocialMediaEngine`:

- `media_gross` = Summe Leistungszeilen (**ohne** Booster/Zusatz)
- `nn_invest` = media_nn + Booster + Summe production_lines
- Rabatt/AE: hard disabled (`is_discountable=false`, `is_ae_eligible=false`); Positionsrabatt → 422

### Soll/Ist finaler Preview

| Feld | Soll | Ist | |
|---|---:|---:|---|
| media_gross | 800,00 | **800,00** | PASS |
| nn_invest (Kundeninvestment) | 1.500,00 | **1.500,00** | PASS |
| Rabatt 10 % | abgewiesen | abgewiesen | PASS |

Persistenz: Save + Dispo-Übernahme PASS (`calc`/`dispo` im Harness-Detail AT-14).

UI-Closure: Leistungsarten ohne Standardpreisliste wählbar (15 Combos + 4 Plattform-Workflows Browser PASS). Früherer Soft-PASS „keine Leistungsart“ = Testfehler, überholt.

## Was ist geregelt / implementiert / offen?

| Frage | Antwort |
|---|---|
| Individualpreis ohne Standardliste (S05) | **geregelt + implementiert** |
| Rabatt/AE deaktiviert | **geregelt + implementiert** (fail-closed) |
| Booster additiv im Kunden-N/N | **implementiert** (nicht in media_gross) |
| Produktion/Fremd/Influencer als production_lines | **implementiert**, nicht rabatt-/AE-fähig |
| Steuer / Weiterberechnung / Fakturierung | **nicht im Go-live-Scope** – keine Regeln erfunden; fail-closed außerhalb Tool |
| UI Leistungsarten je Inventar | Browser: Facebook wählbar; Leistungsart-Picker inventarabhängig – Backend-S4 unabhängig PASS |

## Freigabevorlage an PO (Empfehlung)

**Empfehlung: S4 fachlich freigeben** unter folgenden Feststellungen:

1. Kundeninvestment = Medien 800 + Booster 150 + Zusatz 550 = **1.500 EUR** (additiv, wie implementiert).
2. `media_gross` zeigt nur Medienleistungen 800 – Booster/Zusatz separat, aber im N/N enthalten.
3. Keine Standardpreisliste; keine doppelte Kostenberechnung im geprüften Fall.
4. Steuer/Faktura bewusst **OUT** – kein Blocker für Tool-Go-live, sofern kaufmännische Weiterverarbeitung extern bleibt.

**Offene optionale UI-Nachbesserung (P2, nicht S4-Blocker):** Leistungsarten-Sichtbarkeit im Wizard je Inventar in Browser-Stichprobe nicht immer sofort angeboten – Backend-Pfad und Dispo nachgewiesen.
