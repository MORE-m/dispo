# Lieferliste Social-Media-Datenpflege (nach lokalem Config-Apply)

**Datum:** 2026-12-03  
**Stand:** Migration + Config-Apply auf `dispo_mat_core` PASS; **keine** realen Leistungsarten/Preise in diesem Auftrag angelegt  
**S05:** Fehlende Standardpreise dürfen individuelle Preisangebote nicht grundsätzlich verhindern

## Übersicht je Medium

| Medium | Benötigte Leistungsarten | Einheit | Inventare (aktive Regeln) | Optionaler Standardpreis | Preisjahr | Individualpreis | Dynamische Felder | Planungshinweise |
|---|---|---|---|---|---|---|---|---|
| `online_facebook` | ≥1 aktive Leistungsart am Medium | `piece` / `package` / `hour` / `day` / `other` | 4 | ja, je Inventar×Leistungsart | fachlich (typ. 2026/2027) | erlaubt ohne Liste (S05) | über Feldsets an Medium | Admin-Freitext / Feldset |
| `online_instagram` | ≥1 | ditto | 4 | optional | ditto | S05 | Feldsets | ditto |
| `online_instagram_influencer` | ≥1; Influencer-Unterpositionen möglich | ditto | 4 | optional | ditto | S05 | Feldsets | Influencer-Kosten als Produktionstyp möglich |
| `online_tiktok` | ≥1 | ditto | 3 | optional | ditto | S05 | Feldsets | ditto |

## Zwingend vs. optional

| Bedarf | Pflicht für vollständige Anwenderbuchbarkeit | Optional |
|---|---|---|
| Leistungsarten (`social_service_types`) | **ja** (mindestens eine aktive je Medium) | weitere Leistungsarten |
| Standardpreisliste (`social_price_lists` active) | **nein** (S05) | empfohlen für Standardangebote |
| Individualpreis | erlaubt ohne Standardpreis | — |
| Rabatt / AE | deaktiviert am Medium (Config) | nicht freigeben |
| Booster | Engine-Feld vorhanden | Betrag je Kalkulation |

## Admin-Schritte (Phase 3 / vor Fachabnahme)

1. Administration → Social-Leistungsarten je Medium anlegen  
2. Optional: Social-Standardpreise je Inventar/Jahr (Draft→Active)  
3. Kombinationstabelle / Buchungskennzeichen prüfen  
4. Kein erneuter Config-Repair nötig (Post-Dry-Run unchanged)

## Bewusst nicht in diesem Auftrag

- Keine erfundenen Leistungsarten oder Preise  
- Keine Preislistenaktivierung  
- Kein MDT-Inhalts-Apply  
- S4 kaufmännische Fachabnahme weiter offen
