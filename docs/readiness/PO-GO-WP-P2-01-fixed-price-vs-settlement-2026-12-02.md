# Spot-Festpreis-Methode vs. Settlement – Abgrenzung

**Datum:** 2026-12-02  
**Auftrag:** WP-P2-01 Teil D  
**Keine Freischaltung, keine neue Engine**

## Was released ist

| Mechanismus | Wo | Status |
|---|---|---|
| OA-Festpreis als **Settlement** (`pricing_settlement_mode=fixed_price`) auf Methode `tkp` | OA-003 / `oa_tkp×tkp` v1 | **released** |
| Spot-/SWF-Average und Calendar | diverse Profile | **released** |
| Free Position (`free_position×free_position`) | Native-Ad | **released** |

## Was planned ist

| Mechanismus | Registry | Bedeutung |
|---|---|---|
| Berechnungsmethode-Key `fixed_price` am Profil `spot_classic` | `pair_status=planned`, keine Version | Eigenständige Spot-Festpreis-**Methode** (nicht Settlement) |

SWF-Settlement-Slice (`PO-SWF-SETTLEMENT-1`) und Method-Key `fixed_price` für SWF bleiben laut bestehenden Verträgen OUT / planned.

## Was der Anwender sieht

- **OA:** Verkäufer wählt TKP-Medium, kann Normal oder Festpreis-N/N abschließen → Settlement, Sonderfreigabe. **Funktioniert.**
- **Spot:** Matrix und Anforderungskatalog nennen „Festpreis“ als Methode. LiveBookability blockiert `fixed_price` mit „noch nicht freigegeben“ (**Ursache D**). Alternativ existiert kein freigegebener Spot-Settlement-Pfad analog OA auf `average`/`calendar`.
- **Free Position:** frei vereinbarter Preis – fachlich nah an „Festpreis“, aber anderer Method-Key und anderes Medium-Kind.

## Matrixwirkung

- Alle aktiven Spot-Medien × `fixed_price` = **52 BLOCKED-Zeilen** (Ursache D).
- Ob diese Zeilen Go-live-pflichtig sind: Anforderungskatalog ja; Registry/PO bisher **nicht released**. Keine pauschale Freischaltung.

## Offene PO-Frage (konkret)

1. Soll Spot-Festpreis als **released Method-Key** `spot_classic×fixed_price` kommen?  
2. Oder reicht ein **Settlement** auf Average/Calendar analog OA?  
3. Oder nutzen ausgewählte Fälle **Free Position**?  
4. Dürfen die 52 Matrixzeilen bis zur Entscheidung `BLOCKED`/`NOT_APPLICABLE` bleiben?

**Empfehlung:** Entscheidung vor Implementierung; kein stilles Release.
