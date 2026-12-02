# WP-P2-01 – Contest Apply Closure (lokal)

**Datum:** 2026-12-02  
**Code:** PR #284 MERGED (`d8a3a23…`)  
**DB:** ausschließlich `dispo_mat_core`  
**Status:** lokaler Apply `VERIFIED`; kein Staging; kein READY/ACCEPTED

## Apply

```bash
php artisan dispo:repair-swf-method-overrides \
  --apply --confirm-database=dispo_mat_core
```

Ergebnis: nur `contest_payoff` geändert (`inherit`→`override`, average+calendar @ `swf_contest`). Allonge/Promo unchanged.

## Backup

`local-backups/wp-p2-01-contest-apply-20261202-131436/`  
Full dump SHA-256: `f7cf22472b4fee68d9dbc3f550fffe6cefcc7a007b9e8bdd6c647b1333cfbafa` (~8.2M)

## LiveBookability (8 Kombinationen)

RH / ROCK / OLDIE / CARAVAN × average/calendar: alle `bookable=true`, Profil `swf_contest`, Aufschlag 50 %, Länge 25 s.

## Matrix

4 Contest×average-Zeilen: BLOCKED/C → PARTIAL/H.  
Aggregation: BLOCKED 197→193, PARTIAL 136→140, READY 0.  
Abweichung −8/+8: Calendar-Contest nicht als eigene BLOCKED-Zeilen in der Basis-Matrix.

## Tests (isoliert)

- `SwfMediumMethodOverrideRepairTest` 15/15  
- `SwfContestAverageAcceptanceTest` + `SwfContestCalculationTest` 11/11  
- Keine Schreib-Smokes in `dispo_mat_core`
