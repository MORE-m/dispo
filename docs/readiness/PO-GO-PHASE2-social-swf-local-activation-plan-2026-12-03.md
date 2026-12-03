# Phase 2 – Lokaler Aktivierungsplan Social + SWF (schreibfrei)

**Datum:** 2026-12-03  
**Main:** `f3c6f563753aeb3602493777411a47413c5233f4` (nach PR #287 + #292)  
**DB-Ziel (später):** ausschließlich `dispo_mat_core`  
**Status:** Plan / Dry-Run-Vorbereitung – **kein Apply-GO**

## 0. Reihenfolge (verbindlich bei späterem PO-GO)

1. Voll-Backup `dispo_mat_core` + Restore-Probe  
2. Migration Social  
3. Dry-Run Social-Repair → Apply Social-Repair  
4. Dry-Run SWF-Override-Repair → Apply  
5. Dry-Run Free-Position-Repair (Online-SWF) → Apply  
6. Admin-Stammdaten Social (Leistungsarten/Preise) oder MDT-Inhalts-Apply (Draft)  
7. Matrix-Reconciliation / LiveBookability-Nachweis  
8. STOP bis Fachabnahme (kein READY)

Keine parallelen Writes. Bei Fehler: Restore aus Backup, kein „Weiterflicken“.

---

## A. Migration

| Migration | Wirkung |
|---|---|
| `2026_12_02_140000_wp_p2_03_social_media` | Neu: `social_service_types`, `social_price_lists`; Calc-/Dispo-Social-Kinder (`*_social_groups/lines/boosters`) |

**Auswirkungen auf Bestand:** nur neue Tabellen + FKs auf bestehende `advertising_media` / `inventories` / Calc-/Dispo-Positionen. Keine Änderung bestehender Spot-/OA-/SWF-Zeilen.

**Backup/Restore:** Full dump vor `migrate`; Restore-Skript im Backup-Ordner. Fehlschlag → Restore, Migration nicht „halb“ belassen.

**Hinweis:** Ohne diese Migration schlägt Social-Repair/Admin an fehlenden Tabellen fehl. Dry-Run des Social-Repairers auf realer DB vor Migration nur sinnvoll, wenn Schema bereits da ist; sonst isoliert (SQLite/Test) nachweisen.

---

## B. Social-Konfiguration

```bash
# Dry-Run (Default)
php artisan dispo:repair-social-media-media --json

# Apply (nur mit separattem PO-GO; kein confirm-database-Gate im CLI)
php artisan dispo:repair-social-media-media --apply --json
```

**Ziele (4):** `online_facebook`, `online_instagram`, `online_instagram_influencer`, `online_tiktok`  
**Soll:** `kind=social_media`, Mode Override, Assignment `social_media` @ Profil `social_media`.

**Erwartung laut Feature-Dry-Run:** `would_change=4`, `applied=0` (vor Apply).

**Danach Datenpflege (nicht Teil Config-Repair):**
- Admin Leistungsarten (`social_service_types`) je Medium  
- Standardpreislisten Draft/Active (Familie `social`) **oder** Individualpreise ohne Liste (S05)  
- Rabatt/AE bleiben aus

---

## C. SWF-Konfiguration

```bash
# Dry-Run
php artisan dispo:repair-swf-method-overrides --confirm-database=dispo_mat_core

# Apply (separates PO-GO)
php artisan dispo:repair-swf-method-overrides --apply --confirm-database=dispo_mat_core

# Online-SWF Free Position (3 Medien)
php artisan dispo:repair-free-position-media --confirm-database=dispo_mat_core
php artisan dispo:repair-free-position-media --apply --confirm-database=dispo_mat_core
```

**17 freigegebene Medien (SWF-Override, ohne Online):**  
Trailer-Familie 8 (`abbinder`…`preseller`) → `swf_trailer` avg+cal  
Spot Classic 4 + Single 2 → `spot_classic` avg+cal  

**Online Free Position 3:** `online_ad_container`, `online_gws`, `online_special_broadcast` → `free_position`

**Artifakt-Referenz (Dry-Run isoliert/historisch):**  
`docs/readiness/artifacts/wp-p2-06-swf-individual-2026-12-02/swf-method-override-repair-20261202174336.json`  
`docs/readiness/artifacts/wp-p2-06-swf-individual-2026-12-02/free-position-media-repair-20261202174336.json`

**Erhalten:** Aufschläge/Längen/Buchungskennzeichen unverändert (keine Erfindung).  
**Ausgeschlossen:** `special_broadcast` (PO-DETAIL-OPEN).

---

## D. Bestandsschutz

Unverändert lassen / fail-closed schützen:

| Bereich | Schutz |
|---|---|
| Contest / Allonge / Promo / Trailer Station Voice | bestehende Overrides; Repairer nur Sollzustand |
| Off-Air / Native | Free-Position-Repair ändert nur Online-SWF-Targets |
| Barter | bereits applied; nicht Teil WP-P2-06-Targets |
| Reguläre Spots | Kategorie `spots`; keine pauschale Kind-Öffnung darüber hinaus |
| Social nach Apply | nur die 4 Social-Codes |
| CRM / Preise / Calc / Dispo / User | keine Mutation durch diese Repairer |
| MDT-Gates | Pin/One-Active/Receipt unverändert; operativer Transfer STOP |

---

## E. Erwartete Matrix-Wirkung (erst nach Apply)

| Nach | Erwartung (Richtwert) | READY |
|---|---|---|
| Ist jetzt | PARTIAL 164 / BLOCKED 137 / NA 90 / n=391 | 0 |
| + Social Apply (4 Medien × Methoden) | BLOCKED→PARTIAL für Social-Zeilen (Genauzählung nach Apply) | weiter 0 |
| + SWF 17 Apply (+ Calendar-Zeilen analog Contest) | weitere PARTIAL; n steigt bei neuen Calendar-Zeilen | weiter 0 |

Kein READY ohne Fachabnahme. S4 Social-Kaufmännisch bleibt Abnahmelücke.

## STOP

Kein Apply, keine Migration, keine Preise, kein MDT-Apply, kein Staging – bis separates operatives PO-GO.
