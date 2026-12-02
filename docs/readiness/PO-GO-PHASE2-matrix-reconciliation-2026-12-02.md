# Buchbarkeitsmatrix – Reconciliation Contest + Festpreis + Off-Air

**Datum:** 2026-12-02  
**Artefakt:** `artifacts/po-go-phase2-buchbarkeit-2026-12-02/`  
**Basis-SHA Code:** `739f28e3ff74d2e0fe6c8e01bfe1581fc3888f37` (PR #286 MERGED)

## Ausgang (Artefakt vor Contest-Nachzug)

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

### Contest-Nachzug

1. **4× Contest×average:** `BLOCKED(C)` → `PARTIAL(H)`; Mode `override`; live bookable = yes (Apply-PASS).
2. **4× Contest×calendar:** neu ergänzt als `PARTIAL(H)` anhand Post-Apply-Bookability (gleiche 4 Inventare).

### Stand nach Contest (vor Off-Air)

| Status | Anzahl | Hinweis |
|---|---:|---|
| READY | 0 | unverändert |
| PARTIAL | 144 | 136 + 4 avg + 4 cal |
| BLOCKED | 141 | 145 − 4 avg; Calendar war zuvor nicht in BLOCKED enthalten |
| UNKNOWN | 8 | unverändert |
| NOT_APPLICABLE | 90 | inkl. 52 Festpreis-Method-Key |
| **Gesamt** | **383** | +4 Calendar-Zeilen |

### Abweichung zur damaligen rechnerischen Erwartung (379 / BLOCKED 137)

Die Erwartung „8 Contest-Zeilen BLOCKED→PARTIAL bei Gesamt 379“ setzt voraus, dass Contest×calendar bereits im Artefakt lag. **Das war nicht der Fall** (nur 4 average). Daher:

- PARTIAL 144 entspricht der Erwartung.
- BLOCKED 141 statt 137: Differenz = 4 fehlende historische Calendar-BLOCKED-Zeilen.
- Gesamt 383 statt 379: +4 evidierte Calendar-Kombinationen nach Apply.

## Off-Air-Befund (Zeilenevidenz, P2-PO-03 Apply)

Nach lokalem Off-Air-Apply (`local-backups/wp-p2-offair-apply-20261202-151929`, CLI `dispo:repair-free-position-media`):

- **4×** `off_air` × `free_position` × Event-Inventare: zuvor `BLOCKED` → **`PARTIAL(H)`**
- Notes je Zeile: Apply PASS; Kind `free_position`; Override `free_position@free_position`; LiveBookability bookable; READY erst nach Fachabnahme
- Event-Regeln (4) unverändert: aktiv, Booking `Events/Promotion (P)`, Responsibility `events`

### Konsolidierter Stand nach Off-Air (Ist-Aggregation CSV/JSON)

| Status | Anzahl | Hinweis |
|---|---:|---|
| READY | 0 | unverändert; keine READY-Vergabe ohne Fachabnahme |
| PARTIAL | **148** | 144 + 4 Off-Air |
| BLOCKED | **137** | 141 − 4 Off-Air |
| UNKNOWN | 8 | unverändert |
| NOT_APPLICABLE | 90 | inkl. 52 Festpreis-Method-Key (nicht READY) |
| **Gesamt** | **383** | Contest-Calendar-Nachzug bleibt |

Festpreis-Settlement bleibt über Average/Calendar abgebildet; die 52 Method-Key-Zeilen sind `NOT_APPLICABLE`, nicht READY.

Barter-Zeilen unverändert `BLOCKED`/`UNKNOWN` (kein Apply; WP-P2-05 Dry-Run erneut PASS, Apply weiter STOP). Social/übrige SWF unverändert.

### Erwartung nach späterem Barter-Apply (nicht Ist)

- Config-Blocker für `barter` × Average/Calendar auf den 8 Spot-Inventaren durch Override behebar.
- Status dann typisch `PARTIAL(H)` (keine READY ohne Fachabnahme).
- Matrix-Ist-Zähler oben bleiben bis zum Apply unverändert (READY weiter 0).
- BAR-04 bleibt separat offen und ändert die Buchbarkeitszeilen nicht.
