# Buchbarkeitsmatrix – Reconciliation Contest + Festpreis

**Datum:** 2026-12-02  
**Artefakt:** `artifacts/po-go-phase2-buchbarkeit-2026-12-02/`

## Ausgang (Artefakt vor diesem Nachzug)

| Status | Anzahl |
|---|---:|
| READY | 0 |
| PARTIAL | 136 |
| BLOCKED | 145 |
| UNKNOWN | 8 |
| NOT_APPLICABLE | 90 |
| **Gesamt** | **379** |

Davon bereits: 52× Method-Key `fixed_price` Ursache D → `NOT_APPLICABLE` (P2-PO-01).

## Contest-Befund (Zeilenevidenz)

Im Ursprungsartefakt existierten **nur 4** Contest-Zeilen (`contest_payoff` × `average` × 4 Inventare), Status `BLOCKED` / Ursache `C`, Mode `inherit`.

**Keine** Contest×Calendar-Zeilen im 379er-Artefakt – obwohl Allonge/Promo/Trailer je average+calendar führen und der Contest-Apply (Backup `wp-p2-01-contest-apply-20261202-131436`) **8** LiveBookability-Treffer (4×average + 4×calendar) nachweist.

## Nachzug mit Evidenz

1. **4× Contest×average:** `BLOCKED(C)` → `PARTIAL(H)`; Mode `override`; live bookable = yes (Apply-PASS).
2. **4× Contest×calendar:** neu ergänzt als `PARTIAL(H)` anhand Post-Apply-Bookability (gleiche 4 Inventare).

## Konsolidierter Stand

| Status | Anzahl | Hinweis |
|---|---:|---|
| READY | 0 | unverändert |
| PARTIAL | 144 | 136 + 4 avg + 4 cal |
| BLOCKED | 141 | 145 − 4 avg; Calendar war zuvor nicht in BLOCKED enthalten |
| UNKNOWN | 8 | unverändert |
| NOT_APPLICABLE | 90 | inkl. 52 Festpreis-Method-Key |
| **Gesamt** | **383** | +4 Calendar-Zeilen |

## Abweichung zur rechnerischen Erwartung (379 / BLOCKED 137)

Die Erwartung „8 Contest-Zeilen BLOCKED→PARTIAL bei Gesamt 379“ setzt voraus, dass Contest×calendar bereits im Artefakt lag. **Das war nicht der Fall** (nur 4 average). Daher:

- PARTIAL 144 entspricht der Erwartung.
- BLOCKED 141 statt 137: Differenz = 4 fehlende historische Calendar-BLOCKED-Zeilen.
- Gesamt 383 statt 379: +4 evidierte Calendar-Kombinationen nach Apply.

Festpreis-Settlement bleibt über Average/Calendar abgebildet; die 52 Method-Key-Zeilen sind `NOT_APPLICABLE`, nicht READY.
