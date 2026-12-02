# PO-GO Phase 2 – Vollständige Buchbarkeitsmatrix (READ-ONLY)

**Dokument-ID:** `PO-GO-PHASE2-BUCHBARKEIT`  
**Version:** `1.0.0`  
**Datum:** 2026-12-02  
**Basis-SHA:** `59ac85154dc575dbf476a46ce7bcdbbcf42ede90` (`origin/main` nach PR #282)  
**Quelle:** lokale DB `dispo_mat_core` (ausschließlich lesend) + Code-Registry/LiveBookability  
**Status:** Readiness abgeschlossen – **kein** ACCEPTED, **keine** Daten-/Codeänderung, **STOP** bis nächstes PO-GO

Maschinenlesbare Matrix:

- [`artifacts/po-go-phase2-buchbarkeit-2026-12-02/buchbarkeitsmatrix-inventar-x-werbemittel-x-methode.csv`](artifacts/po-go-phase2-buchbarkeit-2026-12-02/buchbarkeitsmatrix-inventar-x-werbemittel-x-methode.csv)
- [`artifacts/po-go-phase2-buchbarkeit-2026-12-02/buchbarkeitsmatrix-inventar-x-werbemittel-x-methode.json`](artifacts/po-go-phase2-buchbarkeit-2026-12-02/buchbarkeitsmatrix-inventar-x-werbemittel-x-methode.json)

---

## 1. Verifizierter lokaler Bestand

| Entität | Count (verifiziert 2026-12-02) | Hinweis |
|---|---:|---|
| Inventare | **14** | bestätigt |
| Werbemittel | **42** | bestätigt |
| `inventory_medium_rules` | **202** | bestätigt (historisch 201/202) |
| Berechnungsmethoden (DB-Keys) | **5** | `average`, `calendar`, `fixed_price`, `tkp`, `free_position` |
| Oberkategorien | **6** | spots, special_advertising_formats, online_audio, social_online, events_promotion, barter |
| Spotpreislisten | **17** | 8 Inventare × 2026/2027 active (+ 1 archived RH 2027) |
| Produktionspreislisten | **10** | 2026 weitgehend active; **2027 nur MORE Hamburg-Kombi** |
| OA-TKP-Preislisten | **2** | 2026.1 + 2027.1 active, je 41 Items |
| OA-Plattformen | **5** | Spotify, YouTube, Deezer, smartx, AllMediaDesk |
| CRM-Accounts | **3460** | unverändert; Transferweg siehe PO-CRM-IMPORT-PATH-1 |

---

## 2. Methodentaxonomie (verbindlich für diese Matrix)

### Tatsächliche Berechnungsmethoden (`calculation_methods.key`)

| Key | Fachlich | Registry-Stand (relevante Profile) |
|---|---|---|
| `average` | Spot-/SWF-Durchschnitt | `spot_classic`/`swf_*` released |
| `calendar` | Kalenderplaner | `spot_classic`/`swf_*` released |
| `fixed_price` | Spot-Festpreis (Methode) | `spot_classic×fixed_price` = **planned** (nicht released) |
| `tkp` | OA-TKP | `oa_tkp×tkp` released |
| `free_position` | Freie Preisposition | `free_position×free_position` released |

### Keine eigenständigen Berechnungsmethoden

| Variante | Einordnung |
|---|---|
| Erst-/Letztplatzierung, Single | Werbemittel + Aufschlag (`surcharge_percent`) |
| Tandem / Tridem | `component_profile` |
| OA-Festpreis | Settlement auf Methode `tkp` (OA-003) |
| Spot-Budget „Mit Budget planen“ | Wizard-Pfad (V1 Spot-only; OA/Free = V2) |
| Aufschläge / Settlement / Booster | Regeln bzw. Preiszeilen, keine Methoden-Keys |

---

## 3. Matrixumfang und Statusaggregation

Granularität: **aktive/inaktive Inventar × Werbemittel-Regel × fachlich vorgesehene Methode**.

| Kennzahl | Wert |
|---|---:|
| Matrixzeilen gesamt | **379** |
| davon aktive Regeln | 341 |
| `PARTIAL` | **136** |
| `BLOCKED` | **197** |
| `UNKNOWN` | **8** |
| `NOT_APPLICABLE` | **38** |
| `READY` | **0** |

`READY` wird bewusst **nicht** vergeben: es fehlt die flächendeckende fachliche Verifikation je Inventar (Ursache H), auch wenn LiveBookability und Preise greifen.

### Ursachenklassen (aktive + inaktive Zeilen)

| Cause | Bedeutung | Zeilen |
|---|---|---:|
| A | Stammdaten fehlen/fehlerhaft | 0 (in dieser Auswertung; Preis/Config getrennt) |
| B | Fehlende Preise | 0 in Aggregation (Social/Events-Preis fehlt, aber aktuell hinter C/F verdeckt) |
| C | Fehlende Aktivierung/Zuordnung/Kind-Mismatch | **145** |
| D | Guard/Registry blockiert (u. a. Spot-Festpreis planned) | **52** |
| E | Softwarefehler | 0 nachgewiesen |
| F | Fehlende Implementierung | in Gap-Analyse (Social/Events/Barter) – siehe Abschnitt 6 |
| G | Offene PO-Entscheidung | **8** (Barter) |
| H | Fehlende Testevidenz | **136** |
| I | Fachlich nicht vorgesehen / Regel inaktiv | **38** |

---

## 4. LiveBookability – Medium-Kurzüberblick

Auswertung Default-Pfad `AdvertisingMediumLiveBookability` gegen `dispo_mat_core`:

### Buchbar (Default-Methode)

Spot-Kern (`spot_*`, `jobspot`), Trailer, Allonge, Promo, OA-Core (5 Medien `kind=null` + Assignment `oa_tkp×tkp`), Native-Ad (`free_position`).

### Blockiert – typische Ursachen

| Cluster | Beispielmedien | Ursache | Kurzbefund |
|---|---|---|---|
| Contest | `contest_payoff` | **C** | `kind=swf_contest`, aber `inherit` ohne Medium-Override → Kategorieprofil `swf_trailer` mismatch |
| SWF ohne Spezial-Kind | Abbinder, Opener, Bumper, Visuals, Influencer-Spots, … | **C** | `kind=spot_classic` + Kategorie `special_advertising_formats` mit Profil `swf_trailer` → mismatch |
| Social | Facebook/Instagram/TikTok | **C** (+ **F**/**G**/**B**) | keine Kategorie-Methoden; Kind unpassend; keine Social-Engine/Preisliste |
| Events | `off_air` | **C** (+ **F**/**G**/**B**) | Kategorie ohne Methoden; Kind `spot_classic`; keine Event-Verdrahtung |
| Barter | `barter` | **G** | Berechnung fachlich ungeklärt |
| Spot-Festpreis | alle Spot-Medien × `fixed_price` | **D** | Registry `planned`, nicht released |

---

## 5. Preis- und Stammdatenlücken (gesondert)

### 5.1 Reguläre Spot-Werbepreise

Vorhanden active für 8 Spot-/Kombi-Inventare in **2026 und 2027**.

**Keine** Spotpreislisten für:

- `inv_more_kombi_online_audio`
- `inv_more_kombi_podcast`
- Event-Kombis (4×) – fachlich vermutlich nicht Spotpreis-pflichtig

### 5.2 Produktionspreise

| Inventar | 2026 active | 2027 active |
|---|---|---|
| MORE Hamburg-Kombi | ja (600) | **ja (600)** |
| MORE Hamburg-Kombi+ | ja (600) | **fehlt** |
| Radio Hamburg | ja (600) | **fehlt** |
| ROCK ANTENNE Hamburg | ja (400) | **fehlt** |
| OLDIE ANTENNE Hamburg | ja (400) | **fehlt** |
| CARAVAN.fm | ja (400) | **fehlt** |
| ffn Hamburg Plus | ja (400) | **fehlt** |
| RADIO BOLLERWAGEN DAB+ Hamburg | ja (400) | **fehlt** |
| OA-/Podcast-/Event-Kombis | — | — |

**PO-04:** Alle erforderlichen Produktionspreise **2027** müssen vor Mitarbeiter-UAT vollständig vorliegen. Konkrete Lieferliste für den PO: sieben fehlende Inventare × `spot_production` × Jahr 2027 (Unit Price / Rabatt-/AE-Flags analog 2026, sofern fachlich gleich).

### 5.3 OA-TKP

2026 und 2027 active, je 41 Items – für Core-OA **kein** Listen-Gap in dieser Readiness.

### 5.4 Social / Events / Barter Preise

- Keine Social-Elementpreislisten (SOC-001/002, Beispielpreise nur im Anforderungskatalog).
- Keine Event-Preislisten für Off-Air / Event-Kombis.
- Keine Barter-Preisfamilie.

### 5.5 Zuordnungs-/Aktivierungslücken (Auswahl)

- Contest: fehlender Medium-Override `average × swf_contest` (aktuell inherit).
- Viele SWF-Medien: `kind=spot_classic` trotz SWF-Kategorie.
- Social/Events/Barter-Kategorien: **0** aktive Methoden-Assignments, **kein** Default.
- OA: zahlreiche inaktive Sender-Regeln (bewusst `NOT_APPLICABLE`, solange nur MORE-OA/Podcast aktiv).
- Native-Ad: aktiv nur Podcast + CARAVAN.fm; RH/ROCK/OLDIE inaktiv.

---

## 6. Gap-Analyse Contest / Social / Events / Barter

### 6.1 Contest (`contest_payoff`)

| Aspekt | Stand |
|---|---|
| Existiert | Katalogmedium, 4 aktive Regeln (RH, ROCK, OLDIE, CARAVAN), Länge 25 s, Aufschlag +50 % |
| Fachvertrag | `PO-SWF-CONTEST-1` – nur Average, Profil `swf_contest` |
| Engine | Registry `swf_contest×average` **released** |
| Blocker jetzt | **C** – Override/Zuordnung fehlt (`inherit` → Profil mismatch) |
| Fehlende Software | Nein für Average-Kern; Calendar laut Vertrag OUT |
| PO-Entscheidung | Keine neue Logik nötig; Konfigurations-/Datenkorrektur |

### 6.2 Social Media (`online_facebook`, `online_instagram`, `online_instagram_influencer`, `online_tiktok`)

| Aspekt | Stand |
|---|---|
| Existiert | 4 Medien, Regeln auf 3–4 Inventaren, `is_discountable=0`, `is_ae_eligible=0` |
| Fachvertrag | S01–S07 / SOC-001…006; `P2-PO-02-S01-S07-social-media.md` |
| Code-Stand (WP-P2-03 Draft PR #287) | Engine/Profil/Methode `social_media` released/v1; Admin Leistungsarten/Preise; Wizard; Persistenz; Dispo-Spiegel; MDT 2.1.0 |
| Lokal `dispo_mat_core` Ist | **nicht buchbar** – Kind/Override/Assignment fehlen (Config-Dry-Run: 4× `would_change`, `applied=0`); keine Social-Standardpreise |
| Stammdaten/Preise | Lieferliste vorhanden; **keine** realen Preise; Apply/Migration STOP |
| Nächster operativer Schritt (nach Merge-GO) | Migration → Config-Apply → Stammdatenpflege → erneute Matrix |

### 6.3 Events (`off_air` + Event-Kombis)

| Aspekt | Stand |
|---|---|
| Existiert | Medium `off_air`, 4 Event-Kombis, Regeln aktiv |
| Fachvertrag | EVT-001…003 (dynamische Feldsets, fixe/freie Preispositionen) |
| Wiederverwendbar? | `free_position` fachlich nahe EVT-001 – Prüfung vor neuer Engine |
| Implementierung | Kategorie ohne Methoden; Kind unpassend; keine Event-Preisliste |
| PO-Entscheidungen | Ob Free-Position ausreicht; Pflichtfelder/Kostenstellen; Preise |

### 6.4 Barter / Gegengeschäft (`barter`)

| Aspekt | Stand |
|---|---|
| Existiert | Medium + 8 aktive Regeln auf Spot-Inventaren; Kategorie `barter`; Kennzeichen `Gegengeschäft (B)` |
| Fachvertrag | **BAR-01…07** / P2-PO-04: reguläre Spot Average/Calendar + Kennzeichnung; keine eigene Engine; **BAR-04 = Variante A** |
| Code | Repairer/Bootstrap Override; PR #294 MERGED; Apply lokal PASS 02.12.2026 |
| Status (Ist-Matrix) | **PARTIAL(H)** average+calendar × 8 Inventare; kein READY ohne Fachabnahme |
| Offen | Fachabnahme; BAR-07 Anwender-UI |

---

## 7. Priorisierte Arbeitspakete Phase 2 / 3

Gebündelt (nicht je Inventar-Zeile):

| ID | Paket | Phase | Ursache | Umfang | Acceptance (Kurz) |
|---|---|---|---|---|---|
| WP-P2-01 | Contest-Zuordnung reparieren | 2 | C | Medium-Override `contest_payoff` → `average/swf_contest` + Default; Smoke Calc/Dispo auf 4 Inventaren | LiveBookability BOOKABLE; Speichern/Öffnen/Dispo |
| WP-P2-02 | SWF-Medien Kind/Profil-Klärung | 2 | C+G | Alle SWF mit `kind=spot_classic`: fachliche Entscheidung je Cluster (Spot-Engine vs. SWF-Profil vs. Free-Position) | PO-Entscheidungstabelle; danach Config oder kleine Fixes |
| WP-P2-03 | Spot-Festpreis Release-Entscheid | 2 | D+G | Ob/wann `spot_classic×fixed_price` released; sonst Scope-Klarstellung | Registry-Status + Tests oder bewusste Go-live-Abgrenzung |
| WP-P2-04 | Social Readiness → PO-Fragen | 2 | F+G+B | SOC-Modell, Engine-Mapping, Preisliste, Felder | Entscheidungsvorlage; **keine** erfundene Logik |
| WP-P2-05 | Events Readiness → PO-Fragen | 2 | F+G+B | Free-Position-Eignung, Felder, Preise Event-Kombis | Entscheidungsvorlage |
| WP-P2-06 | Barter PO-Entscheidung | 2 | G | Berechnung/Auswertung | Entscheidungsvorlage |
| WP-P2-07 | Buchbarkeits-Abnahmetests Kern | 2 | H | Automatisierte/nachgewiesene Pfade für PARTIAL-Kern (Spot avg/cal, Trailer/Allonge/Promo, OA, Native) | Evidenz → Kandidaten für READY |
| WP-P3-01 | Produktionspreise 2027 | 3 | B | 7 Inventare `spot_production` 2027 | Listen vollständig; keine Null-/Schätzwerte |
| WP-P3-02 | Social/Events/Barter-Preise nach PO | 3 | B | Nach WP-P2-04…06 | Importierbare Listen |
| WP-P3-03 | SWF-/Contest-Stammdaten-Apply | 3 | C | Nach WP-P2-01/02 | Kind/Assignments/Defaults konsistent |
| WP-P4-CRM | Regulärer CRM-Import Staging | 4 | — | Vorhandene Importfunktion; Datei+Qualität+Referenzen | Geprüfte CRM-Stammdaten auf Staging |

Operative Sicherheitsgates (Backup-Provenienz, Restore Ebene C, Exklusivität, Backup A/B, separates PO-GO, G1–G7) bleiben **unverändert OPEN** und sind **nicht** erledigt.

---

## 8. Empfohlener nächster Implementierungsschritt

**Genau einer:** **WP-P2-01 – Contest-Zuordnung reparieren** (Konfiguration/Datenkorrektur, keine neue Engine).

Begründung: Fachvertrag und Engine existieren; einziger harter Blocker ist die fehlende Override-Zuordnung. Maximaler Buchbarkeitsgewinn bei minimalem Risiko.

---

## 9. Bewusst nicht gemacht

- Keine fachliche Implementierung
- Keine Daten-/Preis-/Aktivierungsänderungen
- Kein CRM-Import, kein Stammdatentransfer, kein Deploy, kein Merge
- Keine erfundene Social-/Events-/Barter-Berechnungslogik
