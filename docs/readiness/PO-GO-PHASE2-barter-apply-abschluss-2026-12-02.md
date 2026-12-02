# WP-P2-05 – Barter Closure Apply Abschluss

**Datum:** 2026-12-02  
**Merge:** PR [#294](https://github.com/MORE-m/dispo/pull/294) → `fcd77da3034dc0b51b3ee56dd02cc219cc7a4d39`  
**Feature-HEAD:** `07eba1f9b1cc9676b2b87808a13e32218cba7180`  
**Feature-CI:** Run [`46935945471`](https://github.com/MORE-m/dispo/actions/runs/46935945471) – ci/mysql/e2e-spt008 **SUCCESS**  
**STOP:** kein Staging-Apply, kein Deploy, kein CRM, Social/SWF unberührt

## 1. CI-Evidenz

| Gate | Ergebnis |
|---|---|
| ci | SUCCESS |
| mysql | SUCCESS |
| e2e-spt008 | SUCCESS |
| Run | `46935945471` @ `07eba1f` |

Post-Merge-CI auf `fcd77da`: zum Zeitpunkt der Closure **noch kein** Run (0 Check-Suites; vermutlich verzögerter Webhook nach Actions-Outage). Inhalt durch Feature-CI abgedeckt.

## 2. Merge und Sync

| Item | Wert |
|---|---|
| PR | #294 MERGED |
| Merge-SHA | `fcd77da3034dc0b51b3ee56dd02cc219cc7a4d39` |
| `dispo-main` | ff-only auf Merge-SHA; Untracked `local-backups/` + unrelated readiness md geschützt |
| Superseded | #291, #293, #295 bereits CLOSED |

## 3. BAR-01…07

Verbindlich inkl. **BAR-04 = Variante A**. BAR-07 weiterhin **teilweise** (Datenvertrag ja; Anwender-Calc/Dispo-Filter und REP offen).

## 4. Pre-Apply-Backup

**Pfad:** `local-backups/wp-p2-05-barter-apply-20261202-203034/`  
**Restore:** `RESTORE.md` im Backup-Ordner.

| Datei | SHA256 |
|---|---|
| `dispo_mat_core-full.sql` | `11bbc88e6f5225acd11693407a166783c7e06664c77355ee1b5e2bedbbf93e76` |
| `barter-relevant-tables.sql` | `c48c4fcbfdefdbe12d92b188883d7ae14b685c0558311ba92f566129c8eec879` |
| `pre-state.json` | `b4e5c01d648e67660739c28996725efecf1b1d68895a967375fef1fd01e0a85a` |
| `RESTORE.md` | `3214c46366355c258eaf32ba6dc94c9da0edeac91ac22824110f8a9289a3e44c` |

Umgebung: `APP_ENV=local`, DB `dispo_mat_core`, Code HEAD = Merge-SHA.

## 5. Dry-Run / Apply / Post-Dry-Run

CLI: `php artisan dispo:repair-barter-method-overrides --{dry-run\|apply} --confirm-database=dispo_mat_core`

| Schritt | Ergebnis |
|---|---|
| Pre-Apply Dry-Run | PASS – `barter` `installed_fresh` (inherit→override; average+calendar @ spot_classic) |
| Apply | PASS – nur `barter` geändert; mm **+2** |
| Post-Apply Dry-Run | PASS – `barter` **unchanged** |

## 6. Buchbarkeit je Inventar × Methode

Medium `barter`: LiveBookability average/calendar = **yes** (`spot_classic`).  
8 aktive Regeln, Kennzeichen `Gegengeschäft (B)`, disc=1, ae=1, aktive Spotpreise vorhanden:

| Inventar | average | calendar |
|---|---|---|
| `inv_80er_90er_oldie_antenne_hamburg` | yes | yes |
| `inv_caravan_fm` | yes | yes |
| `inv_more_hamburg_kombi` | yes | yes |
| `inv_more_hamburg_kombi_plus` | yes | yes |
| `inv_radio_bollerwagen_dab_plus_hamburg` | yes | yes |
| `inv_rock_antenne_hamburg` | yes | yes |
| `inv_radio_hamburg` | yes | yes |
| `inv_ffn_hamburg_plus` | yes | yes |

Isolierte Tests: `BarterSpot*` + `Phase2MediumRepairTest` → 13 passed, 1 MySQL skipped.  
Keine neuen Kalkulationen/Dispoaufträge in `dispo_mat_core`.

## 7. Bestandsschutz

| Medium | Status |
|---|---|
| `barter` | CHANGED_EXPECTED |
| `contest_payoff` | UNCHANGED |
| `off_air` | UNCHANGED |
| `native_ad` | UNCHANGED |
| `trailer_station_voice` | UNCHANGED |
| `allonge` | UNCHANGED |
| `promo_moderation` | UNCHANGED |
| `spot_classic` | UNCHANGED |
| `online_facebook` / `online_instagram` / `online_tiktok` | UNCHANGED |

Totals-Delta: media/rules/prices/calcs/dispo/crm = **0**; `advertising_medium_calculation_methods` = **+2**.

## 8. Matrix vorher/nachher (Ist)

| Stand | READY | PARTIAL | BLOCKED | UNKNOWN | NA | n |
|---|---:|---:|---:|---:|---:|---:|
| Vor Apply | 0 | 148 | 137 | 8 | 90 | 383 |
| Nach Apply | 0 | **164** | 137 | **0** | 90 | **391** |

Wirkung: 8× Barter UNKNOWN → PARTIAL(H) average; +8 Calendar-Zeilen PARTIAL(H). **Kein READY** ohne Fachabnahme.

## 9. Masterplan

Version **1.9.0** – Phase 2 weiter `IN_PROGRESS`; Barter lokal applied; BAR-07 teilweise; nächster PO-Schritt Social/SWF.
