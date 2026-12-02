# Buchbarkeitsmatrix – Reconciliation Contest + Festpreis + Off-Air + Barter

**Datum:** 2026-12-02  
**Artefakt:** `artifacts/po-go-phase2-buchbarkeit-2026-12-02/`  
**Basis-SHA Code:** `58625e01fcad6ffde853626ac84c80bbd2aba4ee` (`main` nach PR #296)  
**Contest-Apply-Evidenz:** [`PO-GO-WP-P2-01-contest-apply-2026-12-02.md`](PO-GO-WP-P2-01-contest-apply-2026-12-02.md) (aus PR #285/#289 nachgezogen; PRs nicht mergen)

## Rechnerische Kette ohne Doppelzählung (Einzelzeilen)

Ausgang Basis-Artefakt: READY 0 / PARTIAL 136 / BLOCKED 197 / UNKNOWN 8 / NOT_APPLICABLE 38 / **379**.

| Schritt | Δ PARTIAL | Δ BLOCKED | Δ UNKNOWN | Δ NA | Gesamt |
|---|---:|---:|---:|---:|---:|
| Contest×average Apply (4 Zeilen C→H) | +4 | −4 | 0 | 0 | 379 |
| P2-PO-01 Festpreis Method-Key (52 Zeilen → NA) | 0 | −52 | 0 | +52 | 379 |
| **Zwischenstand vor weiteren Applies** | **140** | **141** | **8** | **90** | **379** |
| Contest×calendar nachgezogen (neu; nie BLOCKED im Artefakt) | +4 | 0 | 0 | 0 | **383** |
| Off-Air Apply (4 Zeilen) | +4 | −4 | 0 | 0 | **383** |
| Barter Apply (8 avg UNKNOWN→P + 8 cal neu) | +16 | 0 | −8 | 0 | **391** |

Der Zwischenstand READY 0 / PARTIAL 140 / BLOCKED 141 / UNKNOWN 8 / NOT_APPLICABLE 90 / Gesamt 379 ist zeilenweise verifiziert. Führender Ist-Stand nach Barter: **PARTIAL 164 / BLOCKED 137 / UNKNOWN 0 / NA 90 / n=391**.

## Ausgang (historischer Snapshot nach Festpreis, vor Contest-Calendar)

| Status | Anzahl |
|---|---:|
| READY | 0 |
| PARTIAL | 140 |
| BLOCKED | 141 |
| UNKNOWN | 8 |
| NOT_APPLICABLE | 90 |
| **Gesamt** | **379** |

Davon: 52× Method-Key `fixed_price` → `NOT_APPLICABLE` (P2-PO-01). Zusätzlich bleiben 15× andere `fixed_price`-Zeilen `BLOCKED` (Ursache C; nicht Teil der 52 NA).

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

### Ist nach Barter-Apply (02.12.2026, lokal `dispo_mat_core`)

- **8×** `barter` × `average` × Spot-Inventare: zuvor `UNKNOWN(G)` → **`PARTIAL(H)`**
- **8×** `barter` × `calendar` neu als `PARTIAL(H)` (analog Contest-Calendar-Nachzug)
- Mode `override`; LiveBookability bookable; Kennzeichen `Gegengeschäft (B)` erhalten; READY erst nach Fachabnahme

| Status | Anzahl | Hinweis |
|---|---:|---|
| READY | 0 | unverändert |
| PARTIAL | **164** | 148 + 8 avg + 8 cal |
| BLOCKED | **137** | unverändert |
| UNKNOWN | **0** | 8 Barter UNKNOWN behoben |
| NOT_APPLICABLE | 90 | unverändert |
| **Gesamt** | **391** | +8 Calendar-Zeilen |

Social/übrige SWF unverändert. BAR-04 = Variante A (keine Matrixwirkung auf Faktura).
