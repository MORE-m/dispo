# Phase 2 – SWF individuelle Entscheidungsmatrix (P2-PO-05)

**Datum:** 2026-12-02  
**Basis:** lokaler Bestand `dispo_mat_core` (nur gelesen) + Katalogdefinitionen  
**Verbindlich:** keine pauschale Umstellung; nur eindeutige Verträge reparieren  
**Fortschreibung WP-P2-06:** 17 individuelle Zuordnungen entschieden und implementiert (Dry-Run; kein Apply). `special_broadcast` bleibt PO-DETAIL-OPEN.

## 1. Bereits verbindlich geklärt (keine erneute PO-Frage)

| Medium | Key | Kind | Profil/Methoden | Vertrag |
|---|---|---|---|---|
| Trailer Station Voice | `trailer_station_voice` | `swf_trailer` | Kategorie `swf_trailer` × average/calendar (inherit) | BL-P5-01a / PO-SWF-CALENDAR-1 |
| Allonge | `allonge` | `swf_allonge` | Override average+calendar @ `swf_allonge` | PO-ALLONGE-1 |
| Promo/Moderation | `promo_moderation` | `swf_promo` | Override average+calendar @ `swf_promo` | PO-SWF-PROMO-1 |
| Gewinnspiel/Pay-Off | `contest_payoff` | `swf_contest` | Override average+calendar @ `swf_contest` | PO-SWF-CONTEST-1; lokaler Apply 02.12.2026 PASS |

## 2. Off-Air / Events (P2-PO-03 – entschieden)

| Medium | Key | Ist | Soll | Matrixwirkung |
|---|---|---|---|---|
| Off-Air | `off_air` | `kind=spot_classic`, inherit, 4 Event-Kombis | `kind=free_position`, Override free_position | Repairer `dispo:repair-free-position-media` (Dry-Run PASS; Apply separat) |

## 3. Barter (P2-PO-04 – Kennzeichnung/Methode entschieden; Abrechnung offen)

| Medium | Key | Ist | Soll |
|---|---|---|---|
| Gegengeschäft | `barter` | `kind=spot_classic`, inherit, Kategorie ohne Methoden | Override average+calendar @ `spot_classic`; Kennzeichnung = Medium + Buchungskennzeichen B |

Offene Abrechnung: siehe `PO-GO-PHASE2-barter-abrechnung-entscheidungsvorlage-2026-12-02.md`.

## 4. Social (P2-PO-02 – Preisvarianten entschieden; Struktur offen)

| Medium | Key | Regeln | Ist-Kind | Status |
|---|---|---|---|---|
| Online Facebook | `online_facebook` | 4 | spot_classic inherit | Keine Free-Position-Freischaltung ohne SOC-Pakete/Booster/Influencer |
| Online Instagram | `online_instagram` | 4 | spot_classic inherit | dito |
| Online Instagram (Influencer) | `online_instagram_influencer` | 4 | spot_classic inherit | SOC-003 Unterpositionen |
| Online TikTok | `online_tiktok` | 3 | spot_classic inherit | dito |

Siehe Social-Architektur-/Entscheidungsnotiz.

## 5. Individuelle SWF-Zuordnungen (P2-PO-05 konkretisiert / WP-P2-06)

Lokaler Ist vor Apply: Mode `inherit`, Methoden leer → Kategorie liefert average/calendar @ `swf_trailer`.  
Soll nach Apply (Repairer/Bootstrap; **kein Apply in WP-P2-06**):

### Gruppe A – Trailer-Logik (entschieden)

| Anzeigename | Key | Soll-Kind | Profil | Methoden |
|---|---|---|---|---|
| Abbinder | `abbinder` | `swf_trailer` | `swf_trailer` | average, calendar |
| Opener | `opener` | `swf_trailer` | `swf_trailer` | average, calendar |
| Bumper | `bumper` | `swf_trailer` | `swf_trailer` | average, calendar |
| Stinger | `stinger` | `swf_trailer` | `swf_trailer` | average, calendar |
| Closer | `closer` | `swf_trailer` | `swf_trailer` | average, calendar |
| Event-Tipp | `event_tip` | `swf_trailer` | `swf_trailer` | average, calendar |
| Veranstaltungstipp | `event_announcement` | `swf_trailer` | `swf_trailer` | average, calendar |
| Preseller | `preseller` | `swf_trailer` | `swf_trailer` | average, calendar |

### Gruppe B – Spot Classic (entschieden)

| Anzeigename | Key | Soll-Kind | Profil | Methoden |
|---|---|---|---|---|
| Influencer-Spot | `influencer_spot` | `spot_classic` | `spot_classic` | average, calendar |
| Infomercial / Profi-Tipp | `infomercial_professional_tip` | `spot_classic` | `spot_classic` | average, calendar |
| Visual-Spot mit .de-Nennung | `visual_dot_de_spot` | `spot_classic` | `spot_classic` | average, calendar |
| Presenting-Spot | `presenting_spot` | `spot_classic` | `spot_classic` | average, calendar |

### Gruppe C – Single (entschieden = Spot-Classic-Pfad)

| Anzeigename | Key | Soll-Kind | Profil | Methoden |
|---|---|---|---|---|
| Influencer-Spot als Single-Spot | `influencer_single_spot` | `spot_classic` | `spot_classic` | average, calendar |
| Visual-Spot als Single-Spot | `visual_single_spot` | `spot_classic` | `spot_classic` | average, calendar |

Bestehende Aufschläge bleiben (lokal 0 %); kein erzwungenes +50 % wie `spot_single`.

### Gruppe D – Online Free Position (entschieden)

| Anzeigename | Key | Soll-Kind | Profil | Methoden |
|---|---|---|---|---|
| Online Anzeigencontainer | `online_ad_container` | `free_position` | `free_position` | free_position |
| Online GWS | `online_gws` | `free_position` | `free_position` | free_position |
| Online Sondersendung | `online_special_broadcast` | `free_position` | `free_position` | free_position |

### Gruppe E – Nicht freigegeben

| Anzeigename | Key | Status |
|---|---|---|
| Sondersendung (4x90Sek) | `special_broadcast` | PO-DETAIL-OPEN – Entscheidungsvorlage WP-P2-06 |

## 6. Matrixzeilen (Richtwert)

- Pro Medium × aktive Inventarregeln × aktive Methoden der effektiven Zuordnung.
- 17 freigegebene Medien: lokal weiter BLOCKED bis Config-Apply; isoliert verifiziert.
- `special_broadcast` bleibt BLOCKED bis PO-Entscheidung.
- Contest nach lokalem Apply: LiveBookability average/calendar **bookable** (PARTIAL bis Abnahmeevidenz).

## 7. Offene PO-Reste

- `special_broadcast` (4×90) – Entscheidungsvorlage.
- Lokaler Config-Apply der 17 Medien – separates PO-GO.
- Social / Barter-Abrechnung – separate Aufträge.
