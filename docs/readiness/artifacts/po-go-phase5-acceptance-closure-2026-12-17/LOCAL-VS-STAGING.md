# Schreibfreier Differenzbericht – Lokal (`dispo_mat_core`) vs Staging (`[STAGING_DB]`)

**Stand:** 2026-12-17  
**Lokal-Code:** `dispo-main` @ `e96ca6ab` (+ lokale Logo-/Migrationsdateien zum Zeitpunkt der Messung)  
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
| CRM | — | [REDACTED_COUNT] | Staging-only betrieblich; lokal typisch anders |
| Release-Codebasis | e96ca6ab | e96ca6ab | gleich; Staging hat Zusatzmigration + Assets |

## Nur Staging (geschützter PO-Bestand)

| Bereich | Staging | Hinweis |
|---------|--------:|---------|
| influencers | **10** | Namen redigiert; inkl. eines doppelten Stammdatensatzes |
| influencer_inventory | 11 | Radio Hamburg / ROCK ANTENNE / CARAVAN |
| influencer_advertising_medium | 10 | überwiegend Medium 33 = Online Instagram (Influencer) |
| social_price_lists | **12** (Stand Acceptance; Final Closure später 44 active) | Jahr 2027, influencerbezogen |
| social_booster_price_lists | 0 | noch keine Booster-Standards |
| social_addon_policies | **23** | neu konfiguriert je Social-Medium (Hidden/Optional/Required) |
| configuration_snapshots | 13 | höher als Cutover-Stand |
| Migration 87 logo-backfill | ja | Datei auf Host; nicht im ursprünglichen Deploy-Tarball enthalten |

### Social-Preise (Staging – geschützt)

Konkrete Influencer-Namen und Listenbeträge **nicht** in GitHub.  
Calculator-Standardpreis-Übernahme hängt vom Listenstatus ab; Tests dürfen Status auf Staging nicht ändern.

### Addon-Policies (Staging, Auszug)

- Instagram Influencer (33): Influencer-Gruppen **required**; Booster optional; Influencer-Kosten optional; Fremd/Other hidden  
- Facebook/Instagram regulär / TikTok: Influencer-Gruppen meist **hidden**; Booster optional  

## Nur lokal

| Bereich | Lokal | Staging |
|---------|------:|--------:|
| influencers | 0 | 10 |
| social_addon_policies | 0 | 23 |
| social_price_lists | historisch abweichend | Staging führend |

Lokal enthält **keine** der PO-Influencer/Preise/Policies. Staging ist hier führend.

## Widersprüche / Vorsicht

1. **Migration 87** auf Staging ohne neues RELEASE_SHA → Code/Schema-Drift dokumentieren; kein Rollback dieser Migration ohne GO.  
2. **Social-Preislisten-Status** vs. operative Erwartung „Standardpreis übernehmen“ → fachlich aktivieren = PO-Aufgabe.  
3. **Doppelter Influencer-Stammdatensatz** (ein inaktiv Multi-Inventar, ein aktiv CARAVAN) – fachlich so belassen, nicht „reparieren“.  
4. Bewegungsdaten Staging: K-23 / DA-23 – **geschützt**, absolute nn-Werte nicht in GitHub; vor Cleanup gesondert prüfen.

## Dateibasierte Assets

Alle 14 Sender-Logos unter `public/images/senders/` – lokal und Staging **bitidentisch**. Storage `storage/app` enthält keine separaten Logo-Kopien (Pfade zeigen auf public).

## Schlussfolgerung für Go-live-Vorbereitung

- **Führender fachlicher Social-/Logo-Bestand: Staging.**  
- Lokal nur für Code-Entwicklung; Influencer/Preise nicht von lokal nach Staging spiegeln.  
- Späterer Prod-Cutover muss Staging-Social-Konfiguration + Logos explizit mitnehmen (eigenes PO-GO).
