# Initialdaten V1

## Zweck

Diese Datei trennt beschlossene Kataloge von Daten, die vor Produktivsetzung noch
geliefert werden müssen. Fehlende Initialdaten sind keine Erlaubnis, Werte im Code
zu erfinden.

## Inventare

1. MORE Hamburg-Kombi
2. MORE Hamburg-Kombi+
3. Radio Hamburg
4. ROCK ANTENNE Hamburg
5. 80er 90er OLDIE ANTENNE Hamburg
6. CARAVAN.fm
7. MORE-Kombi Online Audio
8. MORE-Kombi Podcast
9. ffn Hamburg Plus
10. RADIO BOLLERWAGEN DAB+ Hamburg
11. MORE-Kombi Events Radio Hamburg
12. MORE-Kombi Events 80er 90er OLDIE ANTENNE Hamburg
13. MORE-Kombi Events CARAVAN.fm
14. MORE-Kombi Events ROCK ANTENNE Hamburg

Festlegungen:

- HAMBURG ZWEI ist in der MORE Hamburg-Kombi durch 80er 90er OLDIE ANTENNE Hamburg ersetzt.
- Kanonischer Name laut Matrix/Importvertrag (**PO-MAT-CORE-MATRIX-1**): `MORE Hamburg-Kombi+` (nicht verkürzt `Hamburg-Kombi+`).
- `radio ffn` aus der Referenz entspricht `ffn Hamburg Plus`.
- `BOLLERWAGEN` aus der Referenz entspricht `RADIO BOLLERWAGEN DAB+ Hamburg`.
- Kombis besitzen eigene Preislisten, Werbemittelregeln und Positionen; sie werden nicht aus Sendern abgeleitet. Die 14 Inventare bleiben unverändert; Kombis behalten `type=kombi`.

## Oberkategorien

ADV-001a legt die sechs kanonischen Oberkategorien per Migration an (stabile
technische Keys; nicht beiläufig umbenennen):

| Key | Anzeigename |
|---|---|
| `spots` | Spots |
| `special_advertising_formats` | SWF / Sonderwerbeformen |
| `online_audio` | Online Audio |
| `social_online` | Social Media / Online |
| `events_promotion` | Events / Promotion |
| `barter` | Gegengeschäft |

Bekannte Bestands-Codes der ADV-001a-Migration (explizite Map, fail-closed):
`spot_classic` → `spots`. Unbekannte Codes dürfen nicht pauschal zugeordnet
werden. Test-only-Codes wie `spot_classic_alt` entstehen erst nach der Migration
und gehören nicht zum historischen Produktions-Backfill.

Produktion/Sonstiges ist keine Oberkategorie für normale Werbemittel, sondern eine
Zusatzzeile innerhalb einer Position.

## Werbemittel

1. Werbespot
2. Werbespot erstplatziert
3. Werbespot letztplatziert
4. Single-Spot
5. Showsponsoring-Single-Spot
6. Tandem / Reminder
7. Tridem
8. Jobspot
9. Gegengeschäft
10. Promo/Moderation
11. Event-Tipp
12. Veranstaltungstipp
13. Preseller
14. Trailer/Vorpr. Element Station Voice
15. Abbinder
16. Allonge
17. Opener
18. Bumper
19. Stinger
20. Closer
21. Gewinnspiel/Pay-Off
22. Sondersendung (4x90Sek)
23. Influencer-Spot
24. Influencer-Spot als Single-Spot
25. Infomercial / Profi-Tipp
26. Visual-Spot als Single-Spot
27. Visual-Spot mit .de-Nennung
28. Presenting-Spot
29. Online Anzeigencontainer
30. Online Facebook
31. Online GWS
32. Online Instagram
33. Online Instagram (Influencer)
34. Online Sondersendung
35. Online TikTok
36. Off-Air
37. Pre-Stream
38. In-Stream
39. Pre-Stream Influencer
40. In-Stream Influencer
41. Mid-Roll Spotify / Deezer / Youtube Musikumfeld
42. Native-Ad

Die kombinierten Werbemittel `Pre-/In-Stream` und `Pre-/In-Stream Influencer`
entfallen. Single-Spots für MORE Hamburg-Kombi+, Bollerwagen und ffn werden durch die
Kombinationstabelle ausgeschlossen.

Anzeigenamen **22** und **41** folgen der Excel-Matrix (PO-MAT-CORE-CATALOG-1 /
PO-MAT-CORE-MATRIX-1), nicht der früheren Schreibweise mit `Sek.` / `YouTube`.

Technische Codes, Typen und Oberkategorien: Entscheidung
`docs/entscheidungen/PO-MAT-CORE-CATALOG-1-initialkatalog.md` und
`InitialCatalogDefinitions` (Slice BL-P2-02c).

## Standard-Auswahlwerte

### Einplanung durch

- Disposition
- OAP
- PDM-Digital / Niklas Farin
- Redaktion
- Moderator
- Events
- darf nicht geplant werden
- kombinierte Sonderhinweise, z. B. `Disposition, bitte Abbinder nutzen`

### Buchungskennzeichen – bekannte Beispiele

- Spots `(L)`
- SWF `(K)`
- Online Audio `(UA)`
- Social Media `(US)`
- Mod-Influencer `(UI)`
- Gegengeschäft `(B)`
- Events/Promotion `(P)`
- Spotproduktion/Sonstige `(S)`
- `UC`

Die konkrete Zuordnung wird ausschließlich durch die vollständige
Inventar-Werbemittel-Kombinationstabelle geliefert.

### Upload-Kategorien

- Kundenbestätigung (Sonderpfad BL-P9-01a)
- Audio-Motiv (BL-P9-01b / UPL-007; MP3/WAV)
- Briefing
- Skript/Text
- Layout/Grafik
- Event-Unterlagen
- Sonstiges

Keys kanonisch: `customer_confirmation`, `audio_motif`, `briefing`,
`script_text`, `layout_graphics`, `event_documents`, `other`.

### Produktionstypen

- Spotproduktion
- Influencer-Produktion
- Social-Media-Produktion
- Fremdkosten
- Sonstiges

## Beschlossene Preis-/Regeldefaults

- Spotlängenindex 2026 (Initialstaffel, `SPT-009`): 1–15 = 110; 16–24 = 105; 25–34 = 100; ab 35 = 95. Die Migration `PO-SPOT-INDEX-1` übernimmt diese Staffel unverändert als aktive Standardstaffel 2026.
- Spotlängenindex ab 2027: **nicht** als Initialdaten erfunden. Operative Pflege und Aktivierung erst nach PO-Lieferung der tatsächlichen Staffel.
- AE-Standard: 15 Prozent.
- Single-Spot-Aufschlag initial: +50 Prozent.
- Erst-/Letztplatzierung initial: +30 Prozent.
- Audio-Upload: MP3/WAV, Standardlimit 50 MB je Datei.
- Produktionsmenge: optional, Standardwert 0.
- Social Media initial vollständig nicht rabattierbar und nicht AE-fähig.
- Boosterbudget separat, nicht rabattierbar und nicht AE-fähig.
- Adserver-Kosten Spotify/Deezer/YouTube: 15 EUR TKP als interner Einkaufspreis /
  harte Kosten; keine zusätzliche Preiswirkung im Verkauf (OA-004, PO 09.11.2026).

### RHH-Referenzen SWF

| Produkt | Standardlänge | Aufschlag |
|---|---:|---:|
| Trailer | 20 s | +30 % |
| Allonge | 10 s | +30 % |
| Promo | 20 s | +50 % |
| CityLife | 20 s | +50 % |
| Gewinnspieldurchgang | 25 s | +50 % |

### RHH-Referenzen Social Media

| Element | Medienpreis | Booster | Gesamt |
|---|---:|---:|---:|
| Facebook Post | 450 EUR | 50 EUR | 500 EUR |
| Instagram/Facebook Story | 900 EUR | 50 EUR | 950 EUR |
| Instagram/Facebook Reel | 1.300 EUR | 100 EUR | 1.400 EUR |

## Vor Produktivsetzung noch zu liefern

- Kombinationstabelle Buchungskennzeichen / Einplanung / Hinweise:
  **Code + Seeder auf `main`** (Admin/Freeze PR **#108**, Matrix Desired-State
  ~201 Regeln PR **#109**, Initialkatalog 14/42 PR **#110**). Explizite Seeder,
  kein Auto-Lauf durch Deploy. Hinweistexte aus Matrix und MAT-003-Vollabnahme
  weiter offen. Matrix-Zulässigkeit bedeutet nicht automatische Kalkulierbarkeit.
- Jahrespreislisten Spot Classic 2026:
  **Adapter + Workbook auf `main`** (PRI-OPS-1 / PR **#111**). Lokaler Import nur
  auf `dispo_mat_core`: 8 aktive Listen, 501 Einzelstundenpreise (Zeilen 13–36,
  Spalten B/D/F); Durchschnittszeilen/Formelspalten und 75 fehlende Basiszellen
  unverändert fail-closed. `.env` / DB `dispo` nicht umgestellt; Merge importiert
  nicht. Weitere Inventar-/Produktlisten und digitale Festpreise weiter zu liefern.
- Festpreise für Online Audio, Podcast, Events und weitere digitale Produkte,
- Produktionspreise je Inventar und Typ:
  Spotproduktion 2026 für acht Spot-Inventare **lokal** auf `dispo_mat_core`
  (600,00 / 400,00; Flags nein/nein; Admin Active) –
  `docs/entscheidungen/PO-BLP502-1-datenlieferung.md`; Deploy/andere Umgebungen offen,
- finale technische und DMP-Targetings einschließlich Aufschlägen,
- erforderliche Kunden-, Agentur- und Kontaktstammdaten,
- Nutzer, Rollen, Rabattgrenzen und Sonderfreigaberechte,
- genaue Texte der Sonderhinweise,
- freigegebene PDF-Layouts (REP-007 Dispo-PDF weiter offen),
- Browsermatrix, E-Mail-Absender, Domain, Backup- und Aufbewahrungsparameter.

