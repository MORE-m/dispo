# Schreibfreier Differenzbericht – Lokal (`dispo_mat_core`) vs Staging (`spn26jz7_dispo_staging`)

**Stand:** 2026-12-17  
**Lokal-Code:** `dispo-main` @ `e96ca6ab` (+ lokale Logo-/Migrationsdateien)  
**Staging-Release:** `e96ca6ab` + zusätzliche Migration `2026_12_17_111500_backfill_inventory_logo_paths_mat_core` (Batch 5) → **87 Migrationen**

## Empfohlenes Betriebsmodell

| Umgebung | Rolle |
|----------|--------|
| **Lokal** | Entwicklung, isolierte Engine-/Feature-Tests, keine fachliche Wahrheitsquelle für Influencer/Preise |
| **Staging** | Fachliche Konfiguration (PO), Mitarbeiter-UAT, Go-live-vorbereitender Bestand |
| **Produktion** | Später freigegebener fachlicher Go-live-Bestand |

Keine automatische Rücksynchronisation; kein operativer Transfer in diesem Auftrag.

---

## Identisch / weitgehend gleich

| Bereich | Lokal | Staging | Bewertung |
|---------|------:|--------:|-----------|
| Inventar-Anzahl | 14 | 14 | identisch |
| `logo_path` je Inventar | gesetzt | gesetzt | **identische Pfade** |
| Logo-Dateien `public/images/senders/*.png` | 14 | 14 | **SHA256 identisch** (alle 14) |
| advertising_media | 42 | 42 | Counts gleich (Inhalt nicht zeilenweise diffed) |
| price_lists / items | 17 / 1074 | 17 / 1074 | Counts gleich |
| social_service_types | 17 | 17 | Counts gleich |
| CRM | — | 3486 | Staging-only betrieblich; lokal typisch anders |
| Release-Codebasis | e96ca6ab | e96ca6ab | gleich; Staging hat Zusatzmigration + Assets |

## Nur Staging (geschützter PO-Bestand)

| Bereich | Staging | Hinweis |
|---------|--------:|---------|
| influencers | **10** | Christian Stübinger, Lilly Roberts, Tim Gafron, Finn Rieken, Isaac Hoffmann, Lea Kruse, Selma Pütz, Melli Ebeling (2 Einträge), Lynn Kühner |
| influencer_inventory | 11 | Radio Hamburg / ROCK ANTENNE / CARAVAN |
| influencer_advertising_medium | 10 | überwiegend Medium 33 = Online Instagram (Influencer) |
| social_price_lists | **12** | alle Status **draft**, Jahr 2027, influencerbezogen |
| social_booster_price_lists | 0 | noch keine Booster-Standards |
| social_addon_policies | **23** | neu konfiguriert je Social-Medium (Hidden/Optional/Required) |
| configuration_snapshots | 13 | höher als Cutover-Stand |
| Migration 87 logo-backfill | ja | Datei auf Host; nicht im ursprünglichen Deploy-Tarball enthalten |

### Social-Preise (Staging, draft – geschützt)

Beispiele: Christian Stübinger Post/Reel 2500, Story 1560; Finn/Isaac/Lea Post/Story 200, Reels 400–440.  
**Nicht aktiv** → Calculator-Standardpreis-Übernahme ggf. nur nach Aktivierung durch PO; Tests dürfen Status nicht ändern.

### Addon-Policies (Staging, Auszug)

- Instagram Influencer (33): Influencer-Gruppen **required**; Booster optional; Influencer-Kosten optional; Fremd/Other hidden  
- Facebook/Instagram regulär / TikTok: Influencer-Gruppen meist **hidden**; Booster optional  

## Nur lokal

| Bereich | Lokal | Staging |
|---------|------:|--------:|
| influencers | 0 | 10 |
| social_addon_policies | 0 | 23 |
| social_price_lists | 1 (Allgemein TikTok 1100 historically) | 12 draft influencer + ggf. ältere |

Lokal enthält **keine** der PO-Influencer/Preise/Policies. Staging ist hier führend.

## Widersprüche / Vorsicht

1. **Migration 87** auf Staging ohne neues RELEASE_SHA → Code/Schema-Drift dokumentieren; kein Rollback dieser Migration ohne GO.  
2. **Social-Preise draft** vs. operative Erwartung „Standardpreis übernehmen“ → fachlich aktivieren = PO-Aufgabe.  
3. **Doppelte Melli Ebeling** (id 10 inaktiv RH+CARAVAN, id 11 aktiv CARAVAN) – fachlich so belassen, nicht „reparieren“.  
4. Bewegungsdaten Staging: K-2026-00023 / DA-2026-00023-01 (ohne Kampagne/Kunde, nn=5000) – **nicht** als PHASE5-Cursor-Testdaten klassifiziert; vor Cleanup gesondert prüfen.

## Dateibasierte Assets

Alle 14 Sender-Logos unter `public/images/senders/` – lokal und Staging **bitidentisch**. Storage `storage/app` enthält keine separaten Logo-Kopien (Pfade zeigen auf public).

## Schlussfolgerung für Go-live-Vorbereitung

- **Führender fachlicher Social-/Logo-Bestand: Staging.**  
- Lokal nur für Code-Entwicklung; Influencer/Preise nicht von lokal nach Staging spiegeln.  
- Späterer Prod-Cutover muss Staging-Social-Konfiguration + Logos explizit mitnehmen (eigenes PO-GO).
