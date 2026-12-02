# PO-GO Phase 2 – PR #286 / Off-Air-Apply Abschlussbericht

**Dokument-ID:** `PO-GO-PHASE2-OFFAIR-APPLY-ABSCHLUSS`  
**Datum:** 2026-12-02  
**DB:** lokal `dispo_mat_core`  
**Code:** `739f28e3ff74d2e0fe6c8e01bfe1581fc3888f37` (PR #286 MERGED)  
**STOP:** kein Barter-Apply, keine Social-/SWF-Implementierung, kein Staging/Deploy/CRM/Preise

---

## A. CI-Fehlerursache und Korrektur

| Item | Wert |
|---|---|
| Fehlgeschlagener Run (Feature) | `46890637024` |
| Job | `ci` → PHPStan |
| Ursache | `nullsafe.neverNull` in `FreePositionMediumRepairer` (`$kindRaw?->value` auf nie-null) |
| Fix | explizite Null-Prüfung: `$kindRaw === null ? 'null' : $kindRaw->value` (Commit `b5b3f66`) |
| Feature-CI nach Fix | Run `46893285843` – **ci / mysql / e2e-spt008 = success** |
| Keine Abschwächung | Tests, PHPStan, Audits unverändert streng |

---

## B. Finaler PR-Review (#286)

| Prüfpunkt | Ergebnis |
|---|---|
| P2-PO-01…05 Umsetzung / Doku | PASS |
| Spot-Festpreis = Settlement (BL-P4-02d); kein `fixed_price`-Key-Release | PASS |
| Events-Repairer fachlich/technisch | PASS |
| Barter-Repairer ohne spekulative Abrechnung | PASS (Apply-STOP) |
| Native-Ad Free-Position-Regression | ausgeschlossen (Tests + Post-Apply UNCHANGED) |
| Bootstrap fail-closed; keine stille Freigabe operativer Applies | PASS |
| Keine pauschale SWF / keine spekulative Social-Engine | PASS |
| Scope / Secrets / PII | PASS |
| **Review-Gesamturteil** | **PASS** → Merge-GO |

---

## C. Merge-SHA und Post-Merge-CI

| Item | Wert |
|---|---|
| PR | [#286](https://github.com/MORE-m/dispo/pull/286) MERGED |
| Merge-SHA | `739f28e3ff74d2e0fe6c8e01bfe1581fc3888f37` |
| Merge-Zeit | 2026-12-02T14:19:10Z |
| Post-Merge-CI Run | `46901203798` (Push `main`) – **success** (ci / mysql / e2e-spt008) |
| Docs-Nachzug PR #288 | Merge-SHA `e411a2011519b41647bbd755b2eaf0ca1693f7c7`; Post-Merge-CI `46902216988` **success** |

---

## D. Lokaler main-Abgleich

| Item | Wert |
|---|---|
| `dispo-main` HEAD | `739f28e` = `origin/main` |
| Untracked geschützt | `local-backups/` (Contest + Off-Air), unrelated readiness md |
| Kein erneuter Merge | bereits gemergt |

---

## E. Off-Air Pre-Apply-Backup und SHA256

**Pfad:** `dispo-main/local-backups/wp-p2-offair-apply-20261202-151929/`  
**Restore:** siehe `RESTORE.md` im Backup-Ordner.

| Datei | SHA256 |
|---|---|
| `offair-relevant-tables.sql` | `4922e5eeb7c8ef7d2dabd3da2eaf588ea11b0158367b18297d0420b2dc6455e8` |
| `dispo_mat_core-full.sql` | `ab6d282c96fa9b75f8378975fb34c38937fad7705325e3ba3abb075b4e5e8f08` |
| `pre-state.json` | `24e3dfb67ea2ecf782b6f292bbf31e5ea933198de26722f3a0054e783aeb5a07` |
| `RESTORE.md` | `0142fdbfaef5a16f5cbe765d4e972df772cefd7df697ce3bd6d0bd9b9b71a777` |

---

## F. Dry-Run, Apply und Post-Apply-Dry-Run

CLI: `php artisan dispo:repair-free-position-media` (nur `off_air`, mit Sicherheitsparametern laut Command).

| Schritt | Ergebnis |
|---|---|
| Pre-Apply Dry-Run | PASS – geplant: `off_air` `installed_fresh` (kind spot_classic→free_position, override free_position@free_position) |
| Apply | PASS – nur `off_air` geändert; mm +1 |
| Post-Apply Dry-Run | PASS – `off_air` **unchanged** |

Reports: `reports/free-position-media-repair-20261202141942.json` (pre/apply), `…1943.json` (post).

---

## G. Events-Buchbarkeit und Testergebnisse

### LiveBookability (Medium-Ebene)

| Medium | bookable | profile | method |
|---|---|---|---|
| `off_air` | yes | `free_position` | `free_position` |
| `native_ad` | yes | `free_position` | `free_position` |
| `contest_payoff` | yes | `swf_contest` | `average` |
| `allonge` | yes | `swf_allonge` | `average` |
| `promo_moderation` | yes | `swf_promo` | `average` |
| `barter` | no (erwartbar, kein Apply) | — | — |

### Event-Inventar-Regeln (`off_air`, unverändert erhalten)

| Inventar | aktiv | booking | responsibility |
|---|---|---|---|
| `inv_more_kombi_events_80er_90er_oldie_antenne_hamburg` | 1 | Events/Promotion (P) | events |
| `inv_more_kombi_events_caravan_fm` | 1 | Events/Promotion (P) | events |
| `inv_more_kombi_events_radio_hamburg` | 1 | Events/Promotion (P) | events |
| `inv_more_kombi_events_rock_antenne_hamburg` | 1 | Events/Promotion (P) | events |

### Isolierte Abnahmetests (keine neuen Calcs/Dispos in `dispo_mat_core`)

```
php artisan test --filter='Phase2MediumRepairTest|FreePositionWriterIntegrationTest|FreePositionNative5'
→ passed: 40 tests, 437 assertions
```

Abdeckung: Repairer, Writer-Integration, Native-Ad-Regression. Wizard/Dispo-UI-E2E manuell fachlich weiter offen → Matrix bleibt **PARTIAL**, nicht READY.

---

## H. Nachweis unveränderter geschützter Daten

Aus `post-state.json` `_protected_status` und `_totals_delta`:

| Medium | Status |
|---|---|
| `native_ad` | UNCHANGED |
| `contest_payoff` | UNCHANGED |
| `allonge` | UNCHANGED |
| `promo_moderation` | UNCHANGED |
| `barter` | UNCHANGED |
| `trailer_station_voice` | UNCHANGED |

Totals: media/rules/price_lists/calcs/dispo_orders/crm_accounts **0**; nur `mm` **+1** (Off-Air-Methode).

---

## I. Konsolidierte Matrix-Aggregation

Siehe [`PO-GO-PHASE2-matrix-reconciliation-2026-12-02.md`](PO-GO-PHASE2-matrix-reconciliation-2026-12-02.md).

| Stand | READY | PARTIAL | BLOCKED | UNKNOWN | NA | n |
|---|---:|---:|---:|---:|---:|---:|
| Vor Contest-Nachzug (Festpreis bereits NA) | 0 | 136 | 145 | 8 | 90 | 379 |
| Nach Contest | 0 | 144 | 141 | 8 | 90 | 383 |
| **Nach Off-Air (Ist)** | **0** | **148** | **137** | **8** | **90** | **383** |

52× `fixed_price` Method-Key bleiben `NOT_APPLICABLE` (nicht READY).

---

## J. Masterplan

Aktualisiert auf **1.8.0** in `docs/roadmap/GO-LIVE-MASTERPLAN.md`:

- PR #286 MERGED; Off-Air Apply lokal PASS
- Barter-Apply weiter OPEN/STOP
- Social/SWF: PO-Detailentscheidungen ausstehend
- Phase 2 weiter `IN_PROGRESS`
- Phase-4 Transfergates unverändert erhalten
