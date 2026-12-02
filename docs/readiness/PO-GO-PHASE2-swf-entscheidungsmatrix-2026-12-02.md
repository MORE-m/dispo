# Phase 2 – SWF individuelle Entscheidungsmatrix (P2-PO-05)

**Datum:** 2026-12-02  
**Basis:** lokaler Bestand `dispo_mat_core` (nur gelesen) + Katalogdefinitionen  
**Verbindlich:** keine pauschale Umstellung; nur eindeutige Verträge reparieren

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

## 5. Ungeklärte SWF mit `kind=spot_classic` (effektiv Kategorieprofil `swf_trailer`)

Gruppiert für gemeinsame PO-Entscheidung. Alle: Mode `inherit`, Methoden leer → Kategorie `special_advertising_formats` liefert average/calendar @ `swf_trailer`.

### Gruppe A – Spotnahe SWF / Trailer-Familie

| Anzeigename | Key | Regeln | Verkäufer-Kalkulation (Frage) | Preisgrundlage | Länge/Einheit | Empf. Engine |
|---|---|---|---:|---|---|---|---|
| Abbinder | `abbinder` | 4 | Wie Trailer oder Spot Classic? | Spotsekunden + Aufschlag? | Sekunden? | Trailer-Profil **oder** Spot? |
| Opener | `opener` | 4 | Wie Trailer? | ? | ? | ? |
| Bumper | `bumper` | 4 | Wie Trailer? | ? | ? | ? |
| Stinger | `stinger` | 4 | Wie Trailer? | ? | ? | ? |
| Closer | `closer` | 1 | Wie Trailer? | ? | ? | ? |

**Empfehlung:** Falls fachlich „Trailer-Familie“ (Länge × Aufschlag ohne Index) → Kind/Override analog Trailer (`swf_trailer`). Sonst Spot Classic. **PO muss je Medium oder für die Gruppe entscheiden.**

### Gruppe B – Tipps / Preseller

| Anzeigename | Key | Regeln | Frage |
|---|---|---:|---|
| Event-Tipp | `event_tip` | 1 | Spot Classic, Trailer-SWF oder Free Position? |
| Veranstaltungstipp | `event_announcement` | 4 | dito |
| Preseller | `preseller` | 1 | dito |

### Gruppe C – Sondersendung / Influencer-Spot / Infomercial / Visual / Presenting

| Anzeigename | Key | Regeln | Frage |
|---|---|---:|---|
| Sondersendung (4x90Sek) | `special_broadcast` | 4 | Feste Länge 4×90 – Spot Classic mit Komponenten oder eigene Regel? |
| Influencer-Spot | `influencer_spot` | 4 | Spot Classic oder Social-Nähe? |
| Influencer-Spot als Single-Spot | `influencer_single_spot` | 4 | Spot Single-Logik? |
| Infomercial / Profi-Tipp | `infomercial_professional_tip` | 4 | Spot oder Free Position? |
| Visual-Spot als Single-Spot | `visual_single_spot` | 4 | Spot Single? |
| Visual-Spot mit .de-Nennung | `visual_dot_de_spot` | 4 | Spot + Aufschlag? |
| Presenting-Spot | `presenting_spot` | 2 | Spot Classic? |

### Gruppe D – Online-Sonderformen (nicht Social-SOC-Kern)

| Anzeigename | Key | Regeln | Frage |
|---|---|---:|---|
| Online Anzeigencontainer | `online_ad_container` | 4 | Free Position / eigene Online-Logik? |
| Online GWS | `online_gws` | 4 | Free Position? |
| Online Sondersendung | `online_special_broadcast` | 4 | Free Position oder Spot? |

## 6. Matrixzeilen (Richtwert)

- Pro Medium × aktive Inventarregeln × aktive Methoden der effektiven Zuordnung.
- Ungeklärte Gruppe A–D bleiben **UNKNOWN/BLOCKED** bis PO-Entscheidung.
- Contest nach lokalem Apply: LiveBookability average/calendar **bookable** (PARTIAL bis Abnahmeevidenz).

## 7. Gebündelte PO-Bitte

Bitte je Gruppe A–D entscheiden:

1. Kind (`spot_classic` / `swf_trailer` / `free_position` / anderes freigegebenes Profil)
2. Methoden (average / calendar / free_position)
3. Preisgrundlage (Spotsekundenliste, Aufschlag %, Freipreis)
4. Pflichtfelder / Dispo-Darstellung

Keine pauschale „alles Trailer“-Freigabe.
