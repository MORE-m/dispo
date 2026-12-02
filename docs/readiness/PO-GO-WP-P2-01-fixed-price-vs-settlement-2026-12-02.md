# Spot-Festpreis-Methode vs. Settlement – Abgrenzung

**Datum:** 2026-12-02 (Nachzug P2-PO-01)  
**Auftrag:** WP-P2-01 Teil D / Phase-2 P2-PO-01  
**Keine Freischaltung des Method-Keys `fixed_price`**

## Entscheidung P2-PO-01 (verbindlich)

Spot-Festpreis = **Settlement** auf Average/Calendar (`pricing_settlement_mode` + `fixed_price_nn` = N/N), analog OA-Prinzip und identisch mit dem bereits releaseden Vertrag **BL-P4-02d**.

Der eigenständige Method-Key `spot_classic×fixed_price` bleibt **`planned` / OUT**.

## Was released ist

| Mechanismus | Wo | Status |
|---|---|---|
| Spot-Festpreis als **Settlement** auf `average`/`calendar` | BL-P4-02d (`pricing_settlement_mode`, `fixed_price_nn`) | **released** (PR #60; Tests grün) |
| OA-Festpreis als **Settlement** auf Methode `tkp` | OA-003 / `oa_tkp×tkp` v1 | **released** |
| Spot-/SWF-Average und Calendar | diverse Profile | **released** |
| Free Position (`free_position×free_position`) | Native-Ad (+ Off-Air vorbereitet) | **released** / Events-Repair vorbereitet |

## Was planned / OUT bleibt

| Mechanismus | Registry | Bedeutung |
|---|---|---|
| Berechnungsmethode-Key `fixed_price` am Profil `spot_classic` | `pair_status=planned` | Eigenständige Methode – **nicht** Go-live-Pfad |

## Matrixwirkung (nach P2-PO-01)

- Bisher 52× `BLOCKED` (Ursache D) für Method-Key `fixed_price` → **`NOT_APPLICABLE`** (fachlicher Bedarf über Settlement gedeckt; Method-Key nicht freigeschaltet).
- **Nicht** als READY gezählt.
- Vergleichbarkeit: 379 Zeilen unverändert; Statusverteilung BLOCKED 197→145, NOT_APPLICABLE 38→90.

## Anwenderpfad

Verkäufer wählt Average oder Calendar, plant wie bisher, schließt optional mit Festpreis-N/N ab. Reguläres Mediabrutto bleibt Referenz; effektiver Nachlass/Sonderfreigabe nach bestehendem Vertrag.
