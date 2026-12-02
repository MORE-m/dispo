# WP-P2-01 – Contest-Reparatur und SWF-Konfigurationscluster

**Datum:** 2026-12-02  
**Basis:** Masterplan 1.5.0 / Buchbarkeitsmatrix 2026-12-02  
**Status:** Code-Reparatur vorbereitet; **kein** Apply auf `dispo_mat_core` ohne separates PO-GO

## 1. Contest – Änderungsvorschau (Dry-Run gegen `dispo_mat_core`)

Natürlicher Schlüssel: `advertising_media.code = contest_payoff`

| Feld | Ist | Soll | Begründung |
|---|---|---|---|
| `kind` | `swf_contest` | `swf_contest` | unverändert (PO-SWF-CONTEST-1) |
| `calculation_method_mode` | `inherit` | `override` | Inherit zieht Kategorieprofil `swf_trailer` → Mismatch |
| `default_calculation_method_id` | `null` | `average` | Default laut Contest-/Calendar-Vertrag |
| Medium-Assignment sort 10 | fehlt | `average` @ `swf_contest` active | PO-SWF-CONTEST-1 |
| Medium-Assignment sort 20 | fehlt | `calendar` @ `swf_contest` active | PO-SWF-CALENDAR-1 |

Betroffene Inventare (aktive Regeln, unverändert): Radio Hamburg, ROCK ANTENNE, OLDIE ANTENNE, CARAVAN.fm (25 s / +50 %).

Abhängigkeiten: keine Preislistenänderung; Spotpreislisten der vier Inventare bleiben Grundlage für Average/Calendar.

Erwartete Buchbarkeit: 4 Zeilen Contest×average und 4 Zeilen Contest×calendar von BLOCKED(C) → PARTIAL(H) nach Apply (READY erst nach Abnahmeevidenz).

Konflikt-/Referenzrisiko: niedrig – Zustand `inherit`+leer ist der bekannte Fresh-Vorzustand des Ensurers; Allonge/Promo bereits korrekt (Dry-Run `unchanged`).

Mechanismus: vorhandenes `dispo:repair-swf-method-overrides` + `SwfLengthMediumOverrideEnsurer` (Contest in Target-Liste ergänzt). Keine neue Engine, keine Migration, keine Guard-Aufweichung.

Dry-Run-Befehl (schreibfrei):

```bash
php artisan dispo:repair-swf-method-overrides \
  --dry-run --confirm-database=dispo_mat_core \
  --report-dir=storage/logs/wp-p2-01-reports
```

Apply erst nach PO-GO mit `--apply` und gleichem Confirm.

## 2. SWF-Fehlercluster (`kind=spot_classic` + Kategorieprofil `swf_trailer`)

Effektives Profil bei Inherit: Kategorie `special_advertising_formats` → `average/calendar` @ `swf_trailer`.  
Erwartetes Profil aus `kind=spot_classic`: `spot_classic` → LiveBookability-Mismatch (**Ursache C**).

| Medium | Kind Ist | Profil effektiv | Kind Soll (Evidenz) | Profil Soll | Methoden | Aktive Inv. | Blockierte Matrixzeilen (avg+cal) | Klasse |
|---|---|---|---|---|---|---:|---:|---|
| `trailer_station_voice` | `swf_trailer` | `swf_trailer` (inherit OK) | `swf_trailer` | `swf_trailer` | avg, cal | 4 | 0 | — OK |
| `allonge` | `swf_allonge` | override OK | `swf_allonge` | `swf_allonge` | avg, cal | 4 | 0 | — OK |
| `promo_moderation` | `swf_promo` | override OK | `swf_promo` | `swf_promo` | avg, cal | 4 | 0 | — OK |
| `contest_payoff` | `swf_contest` | `swf_trailer` (falsch) | `swf_contest` | `swf_contest` | avg, cal | 4 | **8** | **A** |
| `abbinder` | `spot_classic` | `swf_trailer` | ungeklärt | ungeklärt | avg, cal | 4 | 8 | **B** |
| `opener`/`bumper`/`stinger`/`closer` | `spot_classic` | `swf_trailer` | ungeklärt | ungeklärt | avg, cal | 1–4 | 2–8 | **B** |
| `event_tip`/`event_announcement` | `spot_classic` | `swf_trailer` | Events vs. SWF ungeklärt | — | avg, cal | 1–4 | 2–8 | **B** |
| `preseller`, `special_broadcast`, Influencer-/Visual-/Presenting-Spots, Online-SWF | `spot_classic` | `swf_trailer` | Katalog-Bootstrap `kind=spot_classic`; keine Spezial-PO | — | avg, cal | 1–4 | 2–8 | **B** |

**Gruppe A (in diesem Auftrag reparierbar):** nur `contest_payoff`.

**Gruppe B (PO-Entscheidung nötig):** alle übrigen SWF mit `kind=spot_classic`. Optionen je Cluster: (1) Kind auf passendes SWF-Profil, (2) Medium-Override auf `spot_classic`, (3) Free-Position/Festpreis, (4) bewusst NOT_APPLICABLE. Keine pauschale Umstellung.

**Gruppe C/D:** in diesem Cluster nicht als „fehlende Engine“ gewertet, solange Average/Calendar-Engines existieren – Blocker ist Konfiguration/Kind.

## 3. Isolierte Verifikation

- Feature-Tests `SwfMediumMethodOverrideRepairTest`: 15/15 PASS (inkl. Contest LiveBookability average+calendar, Idempotenz, Dry-Run ohne Write, Export, Trailer unberührt).
- Isoliertes In-Memory-Apply: Contest vorher nicht buchbar → nach Repair buchbar (`swf_contest`×average/calendar); Allonge unverändert buchbar.

## 4. Matrix-Differenz (Contest)

| Zustand | Contest-Zeilen in Matrix | Status |
|---|---|---|
| 1. Vor Apply (Basis-Artefakt) | 4 × average | BLOCKED / C |
| 2. Isolierter Teststand | LiveBookability 4 Inv. × avg/cal = 8 | PASS |
| 3. Nach lokalem Apply | 4 × average in Matrix | PARTIAL / H (READY=0) |

Gesamtmatrix 379 Zeilen: BLOCKED 197→**193**, PARTIAL 136→**140**.  
Hinweis: frühere −8/+8-Schätzung zählte Calendar-Kombinationen mit; Calendar war in der Basis-Matrix nicht als eigene BLOCKED-Zeilen geführt.

## 5. Spot-Festpreis vs. Settlement (Kurz)

Siehe Abschnitt im Abschlussbericht / `PO-GO-WP-P2-01-fixed-price-vs-settlement-2026-12-02.md`.
