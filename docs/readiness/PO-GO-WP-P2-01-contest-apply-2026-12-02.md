# WP-P2-01 – Contest Apply Closure (lokal)

**Datum:** 2026-12-02  
**Code:** PR #284 MERGED (`d8a3a23cc70b816e68b146659bc9792379d17e8e`)  
**DB:** ausschließlich `dispo_mat_core`  
**Status:** lokaler Apply `VERIFIED`; kein Staging; kein READY/ACCEPTED  
**Quelle dieser Datei:** Evidenz aus PR #285/#289, nachgezogen auf den aktuellen Dokumentationsstand (Masterplan `1.9.0` / Matrix n=391 nach Barter). Keine erneute Contest-Reparatur. PR #285/#289 nicht mergen.

## Apply

```bash
php artisan dispo:repair-swf-method-overrides \
  --apply --confirm-database=dispo_mat_core
```

Ergebnis: nur `contest_payoff` geändert (`inherit`→`override`, average+calendar @ `swf_contest`). Allonge/Promo unchanged.  
Pre- und Post-Apply-Dry-Run: **PASS** (Post: alle Targets `unchanged`).

## Backup

`local-backups/wp-p2-01-contest-apply-20261202-131436/`  
Full dump SHA-256: `f7cf22472b4fee68d9dbc3f550fffe6cefcc7a007b9e8bdd6c647b1333cfbafa` (~8.2M)  
Restore: `RESTORE.md` im Backup-Ordner.

## LiveBookability (8 Kombinationen)

RH / ROCK / OLDIE / CARAVAN × average/calendar: alle `bookable=true`, Profil `swf_contest`, Aufschlag 50 %, Länge 25 s.

## Matrix (ohne Doppelzählung)

Siehe führend [`PO-GO-PHASE2-matrix-reconciliation-2026-12-02.md`](PO-GO-PHASE2-matrix-reconciliation-2026-12-02.md).

Kurz (rechnerische Kette bis Off-Air; Barter separat in Reconciliation):

| Stufe | READY | PARTIAL | BLOCKED | UNKNOWN | NOT_APPLICABLE | Gesamt |
|---|---:|---:|---:|---:|---:|---:|
| Basis vor Contest/Festpreis-Nachzug | 0 | 136 | 197 | 8 | 38 | 379 |
| + Contest×average (−4 B / +4 P) | 0 | 140 | 193 | 8 | 38 | 379 |
| + P2-PO-01 Festpreis-Method-Key (−52 B / +52 NA) | 0 | 140 | 141 | 8 | 90 | 379 |
| + Contest×calendar (4 neue Zeilen, nicht historisch BLOCKED) | 0 | 144 | 141 | 8 | 90 | 383 |
| + Off-Air Apply (−4 B / +4 P) | 0 | 148 | 137 | 8 | 90 | 383 |
| + Barter Apply (8 avg UNKNOWN→P + 8 cal neu) | 0 | **164** | **137** | **0** | 90 | **391** |

**Hinweis:** Die Erwartung „PARTIAL 140 / BLOCKED 141 / Gesamt 379“ gilt für Contest×average + Festpreis **ohne** Calendar-Nachzug und **ohne** Off-Air/Barter. PR #285 dokumentierte nur den Contest-Average-Nachzug und ist durch #286/#288/#294/#296 fachlich abgelöst.

## Tests (isoliert)

- `SwfMediumMethodOverrideRepairTest` 15/15  
- `SwfContestAverageAcceptanceTest` + `SwfContestCalculationTest` 11/11  
- Keine Schreib-Smokes in `dispo_mat_core` → Fachabnahme Save/Reopen/Dispo weiter **PARTIAL**
