# Berechnungslogik

## Zweck und Geltung

Dieses Dokument ist die technische Lesefassung der kaufmännischen Anforderungen.
Verbindlich sind insbesondere `GEN-002`, `PRI-005`, `PRI-006`, `SPT-*`, `SWF-*`,
`OA-*`, `COM-*`, `CAL-001`, `CAL-005` und `BUD-*` aus dem [Anforderungskatalog](anforderungskatalog.md).

Alle Formeln werden autoritativ auf dem Server ausgeführt. Eingaben, Zwischenwerte,
verwendete Versionen und Rundung müssen für Support, Audit und PDF-Ausgabe
nachvollziehbar gespeichert oder reproduzierbar sein.

## Zahlentypen und Rundung

- Geld, TKP, Faktoren und Prozentwerte als Dezimaltypen speichern.
- Intern mit mindestens vier Dezimalstellen rechnen.
- Keine binären `float`-/`double`-Typen für kaufmännische Ergebnisse.
- Erst Positions- und Auftragssummen kaufmännisch auf zwei Nachkommastellen runden.
- Eine Anzeige-Rundung darf nicht als Eingang der nächsten Rechenstufe verwendet werden.
- Prozentwerte fachlich als Prozent anzeigen, intern konsistent als Dezimalfaktor oder Prozentzahl führen.

## Tagesgruppen

Basispreise existieren je Uhrstunde und Basis-Tagesgruppe (`Mo–Fr`, `Sa`, `So`).
Laut **PO-PRI-HOURS-1** dürfen die buchbaren Stunden je Tagesgruppe
unabhängig sein. Fehlt die Basiszeile für `(Stunde, Tagesgruppe)`, ist diese
Kombination **nicht buchbar** – nicht Preis 0 und nicht still aus einer anderen
Gruppe übernehmen.

```text
P(Mo–Sa, h) = (5 × P(Mo–Fr, h) + P(Sa, h)) ÷ 6
P(Mo–So, h) = (5 × P(Mo–Fr, h) + P(Sa, h) + P(So, h)) ÷ 7
```

Abhängigkeiten der Ableitung:

- `Mo–Fr` / `Sa` / `So`: nur die jeweilige Basisgruppe
- `Mo–Sa`: benötigt `Mo–Fr` und `Sa` derselben Stunde
- `Mo–So`: benötigt `Mo–Fr`, `Sa` und `So` derselben Stunde

Fehlt eine erforderliche Basisgruppe, ist die Ziel-Tagesgruppe nicht buchbar
(fail-closed). `Mo–Sa` und `Mo–So` sind Ableitungen und keine unabhängig
pflegbaren Preise.

## Spotlängenindex

Die Initialstaffel 2026 bleibt:

| Tatsächliche Gesamtlänge | Index |
|---:|---:|
| 1–15 Sekunden | 110 |
| 16–24 Sekunden | 105 |
| 25–34 Sekunden | 100 |
| ab 35 Sekunden | 95 |

`SPT-009` gilt weiter für diese Initialstaffel. Ab `PO-SPOT-INDEX-1` ist die
operative Quelle nicht mehr hartcodiert, sondern die aktive Staffel des
gewählten Preisjahres:

1. aktive individuelle Inventarstaffel,
2. sonst aktive Standardstaffel desselben Jahres,
3. sonst kontrollierter Fehler.

Indexfaktor = Indexwert / 100. Nachkommastellen sind zulässig. SWF-Längenprofile
bleiben ohne Spotlängenindex (Index 100).

**Snapshot-Verhalten (`PO-SPOT-INDEX-1`):**

- Neue Positionen: Index aus der aktiven Staffel des gewählten Preisjahres.
- Unveränderte bestehende Position: gespeicherter `length_index` und Staffelpin.
- Geänderte Spotlänge: Index aus der gepinnten Staffel neu bestimmen.
- Jahr-, Inventar- oder Werbemittelwechsel: kontrollierte Neubindung.
- Aktivierung einer neuen Staffelversion ändert bestehende Positionen nicht.
- Historische Positionen ohne eindeutige Staffelzuordnung behalten den
  gespeicherten Index; eine Längen-Neuindexierung ist dann gesperrt.

## Preis- und Regel-Snapshot (`PRI-004`, `VER-002`, `PO-PRI-YEAR-1`)

- Neue Positionen und echte Inventar-/Werbemittelwechsel: aktive Preisliste des
  **gewählten Preisjahres** (Default: aktuelles Kalenderjahr `Europe/Berlin`).
  Das Folgejahr ist nur wählbar, wenn für das Inventar eine Active-Liste existiert.
  Fehlt die Liste des gewählten Jahres, gibt es keinen stillen Fallback und keinen
  Preis 0.
- Bewusster Jahrwechsel an bestehender Position: Rebind erst beim Speichern auf die
  dann erwartete Active-Liste (`expected_price_list_id`); Active-Drift → HTTP 409.
- Unveränderte bestehende Position (kein Jahrwechsel): gespeicherte Preisliste
  (auch archiviert), Stundenpreise, Aufschlag, Rabatt-/AE-Fähigkeit und Regelreferenz
  aus dem Positionssnapshot – auch wenn eine neuere Active-Revision desselben Jahres
  existiert. Zusätzliche Stunden derselben Position lesen aus derselben gepinnten Version.
- Reiner Methodenwechsel bei unverändertem Inventar und Preisjahr (`BL-P4-02a`):
  neuer Methoden-Freeze, aber **kein** Live-Rebind der Preisliste; Pin und Version
  bleiben. Live-Bind nur bei neuer Position, Inventarwechsel oder explizitem Jahrwechsel.
- Fehlende oder gelöschte Referenzen führen zu kontrollierter Ablehnung, kein
  stiller Ersatz durch aktuelle Stammdaten.
- Budgetplanung verwendet denselben Jahresvertrag.
- **Gate-B-Grenze:** Anzeigenamen von Sender/Werbemittel werden bei vorhandenem
  Datensatz aus der Referenz geladen; dedizierte Namens-Snapshotfelder auf
  Positionsebene folgen in späteren Gates (nicht UX-GATE-C/D vorwegnehmen).

## Durchschnittskalkulation Spot

### Eingaben

- Inventar und Werbemittel,
- Preislistenversion,
- mindestens ein Preiszeitraum (Beginn, exklusives Ende, Tagesgruppe, Spotanzahl),
- tatsächliche Länge oder Komponenten; die Länge ist je Sender-/Kombinationsposition frei editierbar (`SPT-015`),
- konfigurierter Werbemittelaufschlag.

Das Ende eines Zeitraums ist **exklusiv**. `08:00–18:00` speichert
`start_hour = 8` und `end_hour_exclusive = 18` und umfasst die Preisstunden
8 bis einschließlich 17, angezeigt als `08:00 bis 17:59 Uhr`. Stunde 18 gehört
nicht zum Zeitraum.

Die Spotanzahl gilt für den gesamten Zeitraum, nicht je Stunde.
`Gesamtspotzahl = Summe der Spots aller Preiszeiträume` einer Position.
Es gibt keine zweite, unabhängig editierbare Spotanzahl.

Mehrere Zeiträume derselben Tagesgruppe dürfen sich nicht überschneiden.
Direkt angrenzende Zeiträume (`08:00–12:00` und `12:00–18:00`) sind erlaubt.
Gleiche Uhrzeiten in unterschiedlichen Tagesgruppen sind erlaubt.

Jeder Zeitraum wird **separat** kalkuliert und anschließend addiert.
Ein ungewichteter Durchschnitt über alle Zeiträume, danach multipliziert mit
der Gesamtspotzahl, ist unzulässig.

```text
Stunden(Zeitraum) = start_hour … end_hour_exclusive − 1
Ø-Sekundenpreis(Zeitraum) = Σ Sekundenpreis(Stunde) ÷ Anzahl(Stunden des Zeitraums)
Längenfaktor = Spotlängenindex ÷ 100
Aufschlagsfaktor = 1 + Aufschlag

Zeitraumssumme = Ø-Sekundenpreis(Zeitraum)
                 × tatsächliche Gesamtlänge
                 × Längenfaktor
                 × Aufschlagsfaktor
                 × Spots(Zeitraum)

Brutto Werbeelement = Σ Zeitraumssummen
Gesamtspots = Σ Spots(Zeitraum)
```

Fehlende Preislistenwerte dürfen nicht ignoriert werden. Die Meldung nennt
Sender, Tagesgruppe und betroffene Stunden.

**Bestandskalkulationen:** Genau eine gespeicherte Preisstunde wird zu
`Stunde–Stunde+1` mit der bisherigen Gesamtspotzahl migriert; das Ergebnis
bleibt identisch. Mehrere Preisstunden mit nur einer gemeinsamen Gesamtspotzahl
werden nicht automatisch verteilt. Sie bleiben mit der bisherigen
Durchschnittslogik lesbar, bis die bisherigen Gesamtspots exakt auf Zeiträume
verteilt sind.

Die tatsächliche Spotlänge ist je Position sichtbar und geht direkt in
`Spotpreis` und `Positionsbrutto` ein. Standardlängen sind nur Vorbelegungen.

Eine Kalkulation summiert live alle Positionsbrutto- und Nettoergebnisse
(`CAL-005`). Beispiel: 10 Spot-Classic-Positionen Radio Hamburg und 5 Spot-Classic-
Positionen ROCK ANTENNE Hamburg mit jeweils eigenen Längen, Mengen, Preisstunden
und Rabatten in derselben Kalkulation (`CAL-001`).

## Kalenderplaner Spot

**Umsetzung:** Rechenweg und Formeln unverändert; fachlich **`BL-P4-02b` umgesetzt
(PR #58)** (Abnahme **AT-02**, `SPT-005`–`SPT-007`; `SPT-008` Snapshot/Anzeige
umgesetzt, Export offen). Wizard-UI: echte **Wochenmatrix** (Spalten Mo–So, Zeilen
Preisstunden der gepinnten Liste, Spotanzahl direkt je Datum-/Stundenzelle) mit
Wochen- und Monatsnavigation. Durchschnitts-`time_ranges` und Kalender-`planner_entries`
schließen sich gegenseitig aus.

**Jahresvertrag:** Eine Kalenderposition ist an genau ein Preisjahr gebunden (gepinnte
Preisliste). Jedes belegte Kalenderdatum muss in dieses Jahr fallen. Planung über
Jahresgrenzen hinweg erfordert **getrennte Positionen** (ggf. mit explizitem
`price_year` je Position). Kein Auto-Rebind der Preisliste anhand der Datumszeilen.

**BL-P4-02c (PR #59, umgesetzt/abgenommen):** Hauptspot + Allonge mit Strategien
`shared_total_length` und `individual` für `average` und `calendar`; Strategie
historisch auf der Position eingefroren. Calendar-Einträge bleiben beim kompatiblen
Inventar-/Strategiewechsel erhalten und werden mit Zielpreisen neu berechnet. Der
angezeigte `average_second_price` ist der **spotgewichtete Sekundenpreis** der
bepreisten Buckets (Zeiträume/Kalenderzellen), unabhängig von Komponentenlängen und
-indizes. Abbinder und Dispo-**Export** der Spot-Verteilung folgen in späteren Teilblöcken.
Tandem/Tridem (**BL-P4-02e**, **SPT-012**) sind auf **`main`** (PR **#61**),
getestet und manuell abgenommen.

Für jede belegte Zelle aus Datum und Stunde:

```text
Zeilenbrutto = Anzahl × Sekundenpreis(Datum, Stunde)
               × tatsächliche Gesamtlänge
               × Längenfaktor
               × Aufschlagsfaktor

Positionsbrutto = Σ Zeilenbrutto
```

Der Wochentag wird aus dem echten Datum bestimmt. Mo–Fr, Samstag und Sonntag
verwenden ihre jeweiligen Basispreise. Leere Zellen entsprechen null; negative
oder nicht ganzzahlige Spotmengen sind ungültig. Abweichende Kalenderjahre in
derselben Position werden fail-closed abgewiesen (siehe Jahresvertrag oben).

## Komponenten und Gesamtlänge

Hauptspot, Allonge, Abbinder, Reminder und weitere Komponenten bleiben einzeln
sichtbar. Abhängig von der versionierten Kombination gilt eine von zwei Strategien:

1. **Gemeinsame Gesamtlänge:** Summe aller Komponenten bestimmt Index und Preis.
2. **Einzelberechnung:** Jede Komponente wird mit eigener Länge berechnet; Ergebnisse werden addiert.

Tandem/Reminder und Tridem verwenden verbindlich die gemeinsame Gesamtlänge
(`SPT-012`, **BL-P4-02e**). Für diese Profile ist **`individual` unzulässig**
(fail-closed). Die Allonge-Strategie ohne erzwungenes Profil bleibt
administrierbar (`SPT-014`).

**Profil am Werbemittel:** `component_profile` `tandem`|`tridem` (nullable =
optionales Hauptspot/Allonge wie **BL-P4-02c**). Tandem: ein Hauptspot + ein
Reminder; Tridem: ein Hauptspot + zwei Reminder (gleiche Rolle `reminder`,
unterscheidbar über `sort` 2 und 3). Strategie und Profil werden an der Position
eingefroren (Calc + Dispo).

**Einheiten vs. Ausstrahlungen:** In der Kalkulation zählt die eingegebene
**Tandem-/Tridem-Einheit** als Spotanzahl im Durchschnitts- bzw. Kalenderweg
(wie bei Single-Spots). **Nicht** mit 2 oder 3 multiplizieren. Abgeleitete
Ausstrahlungen (`Einheiten × 2` bzw. `× 3`) dienen nur der Anzeige, nicht der
Preisformel.

Rechenweg identisch zu „Gemeinsame Gesamtlänge“ oben: **tatsächliche
Gesamtlänge** = Summe der Komponenten-Sekunden; ein Längenindex für die Summe;
ein Längenfaktor; Spotanzahl = **Einheiten**.

**Rechenbeispiele** (ein Preiszeitraum bzw. Kalenderzellen, Ø-Sekundenpreis
**2,00**, Aufschlag 0 %):

| Profil | Einheiten | Komponenten | Gesamtlänge | Index | Mediabrutto |
|--------|----------:|-------------|------------:|------:|------------:|
| Tandem | 10 | 20 s + 10 s | 30 s | 100 | **600,00** |
| Tridem | 10 | 20 s + 10 s + 10 s | 40 s | 95 | **760,00** |

```text
Tandem:  10 × 2,00 × 30 × (100 ÷ 100) = 600,00
Tridem:  10 × 2,00 × 40 × (95 ÷ 100)  = 760,00
```

Kein Faktor ×2 (Tandem) oder ×3 (Tridem) auf die Einheiten.

## SWF und Trailer

SWF verwendet Stunden-/Sekundenpreise, tatsächliche Länge und Aufschlag, aber
keinen Spotlängenindex.

```text
Einzelpreis = Sekundenpreis × tatsächliche Länge × (1 + Aufschlag)
Positionsbrutto = Anzahl × Einzelpreis
```

Für Durchschnitt und Planer gelten dieselben Zeit- und Verteilungsprinzipien wie
bei Spots, soweit nicht `SWF-008` eingreift: Trailer, Allongen und weitere SWF aus
der Trailerkalkulation dürfen konfigurierte Standardlängen und gruppierte
Zeitschienen verwenden. Premium-, Tages-, Abend- und Wochenend-Trailer werden aus
Tagesgruppe und Uhrzeit abgeleitet und nicht als eigene Werbemittel gespeichert.

**PO-ALLONGE-1:** Das SWF-Medium Allonge rechnet wie der Trailer ohne Spotlängenindex:
Anzahl × Ø-Sekundenpreis × gewählte Positionslänge × (1 + Admin-Aufschlag / 100).
Der Aufschlag kommt nur aus der bestätigten Inventar-Kombination. Eine Nutzerlänge
allein schaltet eine unbestätigte Kombination nicht frei. Das ist nicht die
Spot-Allonge-Komponente. Startwerte bleiben offen. `BL-P5-01` bleibt teilweise.

**PO-SWF-PROMO-1:** Promo/Moderation nutzt dasselbe SWF-Average ohne Spotlängenindex über
das eigene Profil `swf_promo` (nicht Trailer/Allonge). Initialwerte der Kombination:
20 s / +50 % (administrativ änderbar). Kein Confirm-Feld; fehlende oder nicht positive
Länge/Aufschlag sind fail-closed. Settlement folgt `PO-SWF-SETTLEMENT-1`.
Produktion ist optional zulässig (`PO-PRE-UAT-UX-03` Ergänzung).
`BL-P5-01` bleibt teilweise.

**PO-SWF-CONTEST-1:** Gewinnspiel/Pay-Off (`contest_payoff`, fachlich Gewinnspieldurchgang)
nutzt dasselbe SWF-Average ohne Spotlängenindex über das eigene Profil `swf_contest`.
Initialwerte der Kombination: 25 s / +50 % (administrativ änderbar). Kein Confirm-Feld;
fehlende oder nicht positive Länge/Aufschlag sind fail-closed. Settlement folgt
`PO-SWF-SETTLEMENT-1`. Produktion ist optional zulässig (`PO-PRE-UAT-UX-03` Ergänzung).
`BL-P5-01` bleibt teilweise.

**PO-SWF-CALENDAR-1:** Die Profile `swf_trailer`, `swf_allonge`, `swf_promo` und
`swf_contest` unterstützen zusätzlich **Calendar** ohne Spotlängenindex (effektiver
Index 100). Formel je Slot: Sekundenpreis × Länge × Anzahl × (1 + surcharge/100).
Average bleibt freigegeben. Settlement folgt `PO-SWF-SETTLEMENT-1`; Method-Key
`fixed_price` und Komponenten bleiben OUT. Produktion ist optional zulässig
(`PO-PRE-UAT-UX-03` Ergänzung). Allonge Confirm gilt auch für Calendar.

**SWF-SCHEDULE-01 (`SWF-008`):** Für SWF-Average-Positionen dürfen vordefinierte feste Zeitschienen
(Admin: Name, Beginn, Ende exklusiv, Tagesgruppe, Werbemittel, optional Inventar) als **Vorlage** für den
Preiszeitraum gewählt werden. Die Berechnung bleibt unverändert; die Anzahl gilt für die ganze Zeitschiene
und wird **nicht** mit der Stundenzahl multipliziert. Manuelle Abweichung bleibt möglich und wird markiert.
Fehlende Preiszellen bleiben fail-closed. Calendar × Zeitschiene ist bis zur PO-Entscheidung **nicht**
umgesetzt, siehe [`entscheidungen/PO-SWF-SCHEDULE-01-zeitschienen.md`](entscheidungen/PO-SWF-SCHEDULE-01-zeitschienen.md).

## Online Audio und Podcast

```text
Finaler TKP = Basis-TKP + Σ Targeting-Aufschläge
Invest = Impressions ÷ 1.000 × finaler TKP
```

Regeln:

- Die Mindestpreisprüfung verwendet ausschließlich den Basis-TKP (`OA-001`).
- Unter Mindest-TKP darf gespeichert, aber ohne Begründung und Sonderfreigabe nicht übergeben werden.
- **Normal-TKP (D4c-4b):** effective minimum =
  Preislisten-Grundminimum + Σ Targeting-Mindestaufschläge; Vergleich über `final_tkp`.
- Bei null Impressions ist der effektive TKP nicht berechenbar; Übergabe ist zu blockieren.
- Die Summe aller Plattform-/Pre-Stream-/In-Stream-Mengen muss der Gesamtmenge entsprechen.
  (**V1 / 4j-KORR 05.11.2026:** keine Endnutzer-Plattformverteilung; Pre-/In über
  getrennte Medien. OA-005/006 = Future.)
- Targeting-Aufschläge sind additiv, nicht multiplikativ (Normal-TKP).
- OA-004 (15 EUR Adserver-/Einkaufskosten Spotify/Deezer/YouTube im Midroll-Bundle)
  ist **kein** Verkaufsbestandteil: nicht additiv auf Final-TKP, Listen-TKP,
  Mindest-TKP oder Festpreis-N/N; keine Änderung an OA-001/OA-002/OA-003.
  Midroll-Listenpreis bleibt `80.0000` / `20.0000` (kein `80 + 15`).
  Interne Kostenbetrachtung = Future.

### Online-Audio-Festpreis (OA-003 / PO-CALC-TKP-OA003-PO)

Preisabschluss analog Spot (`pricing_settlement_mode`), **nicht** eigener Method-Key:

```text
engine_profile_key = oa_tkp
calculation_method_key = tkp
algorithm_version = v1
pricing_settlement_mode = fixed_price
fixed_price_nn = vereinbarter N/N-Endbetrag
```

```text
final_tkp = basis_tkp = fixed_price_nn ÷ Impressions × 1.000
reference_tkp = list_tkp + Σ Targeting-Listenaufschläge
media_gross = Impressions ÷ 1.000 × reference_tkp
nn_invest = fixed_price_nn
targeting_surcharge_total = 0   # bei fixed_price; Einzel-Snapshots bleiben
```

- Keine Forward-Rabatte auf Fest-N/N; AE rückwärts wie Spot-Festpreis.
- Prüfung gegen effective minimum; Sonderfreigabe immer (`oa_tkp_fixed_price`).
- Under-Min zusätzlich: `oa_tkp_basis_below_minimum`.
- Aktive Jahrespreisliste Pflicht. Registry `fixed_price` bleibt planned.
- Verbindlich: `docs/entscheidungen/PO-CALC-TKP-OA003-fixed-price.md`.

## Social Media und Influencer

```text
Elementgesamt = Menge × Medien-Einzelpreis
Paket-Medienpreis = Σ Elementgesamt
Paket-Booster = Σ Boosterbudget
Positionsbrutto = Paket-Medienpreis + Paket-Booster
```

Influencer werden als getrennte Unterpositionen mit eigener Menge und eigenem Preis
gerechnet. Medienpreis und Boosterbudget bleiben getrennte Preisbestandteile.
Initial ist die gesamte Social-Media-Position nicht rabattierbar und nicht AE-fähig.

## Produktion und Sonstiges

```text
Zeilengesamt = Menge × Einzelpreis
```

Die Menge ist optional und hat Standardwert 0. Reguläre Einzelpreise kommen aus
der inventar-, jahres- und typbezogenen Produktionspreisliste. Existiert ein
Standardpreis, gilt dieser als Ausgangswert. Eine Abweichung speichert
Listenpreis und vereinbarten Preis getrennt und folgt den bestehenden
Begründungs- und Sonderfreigaberegeln.

**PO-PRE-UAT-UX-03 / PRO-01 bis PRO-09:** Produktion ist bei allen freigegebenen
Werbemitteln und Kalkulationsprofilen optional. Fehlende Produktionspreislisten
sperren die Media-Kalkulation nicht. Fehlt eine aktive Liste, darf
`spot_production` individuell vereinbart werden; der Preis muss eingegeben
werden und wird nicht automatisch auf 0,00 gesetzt. Individuelle Preise ohne
Liste sind nicht rabattfähig und nicht AE-fähig. Mehrdeutige aktive Listen
bleiben fail-closed. Preise werden nicht erfunden. Social Media nutzt weiter
den bestehenden Zusatzkostenpfad.

Freie Positionen speichern ein explizites Preisjahr. Dieses Jahr steuert die
Auflösung vorhandener Produktionspreislisten. Historische freie Positionen ohne
Preisjahr bleiben ohne spekulative Jahreszuordnung.

```text
Position N/N     = Media- bzw. Leistungs-N/N + Produktions-N/N
Festpreis N/N gesamt = Media-Festpreis N/N + Produktionskosten N/N
```

Media-Festpreis, TKP, Sekundenpreis und Spotlängenindex bleiben medienrein.
Die Dispoübernahme schreibt Media-N/N auf die Trägerzeile und Produktion auf
S-Zeilen, ohne Doppelberechnung.

## Rabattreihenfolge

Rabatte einer Ebene werden **nacheinander** angewendet, nicht addiert.
Positionsrabatte kommen vor Auftragsrabatten.

```text
nach Rabatt n = Betrag vor Rabatt n × (1 − r_n)
Effektiver Nachlass = 1 − Produkt aller (1 − r)
```

Beispiel 1.000,00 €, dann 10 % Mengenrabatt, dann 5 % Sonderrabatt:

```text
1.000,00 × 0,90 = 900,00
900,00 × 0,95 = 855,00
Effektiver Nachlass = 14,5 %
```

Ein anschließender Auftragsrabatt von 10 % ergibt 769,50 €.

Die persönliche Rabattgrenze wird je Position gegen den **kumulierten
effektiven Nachlass** aller Positions- und Auftragsrabatte geprüft. Mehrere
kleine Rabatte dürfen die Grenze nicht umgehen. AE zählt nicht zur Rabattgrenze.
Nicht rabattierbare Beträge bleiben von Rabatten ausgenommen.

## AE

AE ist eine Auftragskondition: Checkbox `15 % AE berücksichtigen`,
standardmäßig deaktiviert. Aktiviert = 15 %, deaktiviert = kein AE-Abzug.
Ein frei editierbarer AE-Prozentsatz gehört nicht zu diesem Slice.

```text
AE-Betrag = rabattierter AE-fähiger Betrag × 15 %
N/N nach AE = rabattierter Betrag − AE-Betrag
```

AE folgt nach allen Positions- und Auftragsrabatten. Nicht AE-fähige Beträge
bleiben unverändert; die Berechnungsbasis ist der AE-fähige Restbetrag.

Bestehende Kalkulationen mit explizitem AE-Wert größer 0 behalten ihre
bisherige Wirkung. Neue Kalkulationen starten mit deaktiviertem AE.

## Festpreis (Preisabschluss, BL-P4-02d)

**Zweiteilung:** Die **Berechnungsbasis** bleibt `average` oder `calendar`
(Mediabrutto, Spotlogik, Pin-Vertrag wie 02a–02c). Der **Preisabschluss**
(`pricing_settlement_mode`) steuert separat, ob der N/N-Endbetrag aus der
Rabatt-/AE-Pipeline kommt (`normal`) oder vereinbart wird (`fixed_price`).

Der Registry-Eintrag **`fixed_price`** als eigene Kalkulationsmethode bleibt
**`planned`** und ist **nicht** der live wählbare Weg in Spot Classic v1.
Live: Basis `average`|`calendar` + `pricing_settlement_mode=fixed_price`.

Der Festpreis ist der vereinbarte **N/N-Endbetrag** der Medienleistung, kein
neuer Listenpreis. Positions- und Auftragsrabatte wirken im Modus `fixed_price`
**nicht forward** auf diesen Betrag (Mediabrutto bleibt referenzbasiert aus der
gewählten Basis). AE wird bei aktivierter Auftragskondition **rückwärts aus dem
Festpreis ausgewiesen**, ohne den N/N-Festpreis zu verändern.

```text
Mediabrutto     = Ergebnis aus average|calendar (unverändert zur Basis)
media_nn_invest = fixed_price_nn (bei fixed_price; verbindlicher Media-N/N)
nn_invest       = media_nn_invest + production_nn_invest
Ohne AE:
  Netto vor AE  = fixed_price_nn
  AE-Betrag     = 0
Mit AE (bestehender AE-Satz, typisch 15 %; Satz < 100 %, fail-closed sonst):
  Netto vor AE  = fixed_price_nn ÷ (1 − ae_rate)
  AE-Betrag     = Netto vor AE − fixed_price_nn
Payfaktor (%)   = media_nn_invest ÷ Mediabrutto × 100
Gesamtabschlag  = 1 − (media_nn_invest ÷ Mediabrutto)   # Mediabrutto → Media-N/N
Rabatt vor AE   = 1 − (Netto vor AE ÷ Mediabrutto) # Mediabrutto → Netto vor AE
```

Bei `nn_invest = Mediabrutto`: Payfaktor 100 %, Gesamtabschlag 0.
Wechsel zurück zu `normal`: `fixed_price_nn` entfällt; die übliche
Rabatt-/AE-Pipeline gilt wieder.

Nicht rabattierbare Zusatzzeilen bleiben separat. Bei Mediabrutto null ist die
Rückrechnung nicht zulässig und erfordert kaufmännische Prüfung.

**Abgrenzung Phase 7 / OA-003:** Registry-Freigabe `fixed_price` als
Methodenwechsel bleibt OUT. Online-Audio-Festpreis ist separat als Settlement auf
`oa_tkp×tkp`/`v1` beschlossen (`PO-CALC-TKP-OA003-PO`); nicht Teil von BL-P4-02d.

## Payfaktor

```text
Payfaktor = N/N-Invest ÷ Mediabrutto × 100
```

Auszuweisen sind:

- Payfaktor ohne Online Audio,
- Payfaktor Online Audio,
- Gesamt-Payfaktor.

Bei Mediabrutto null wird kein künstlicher Wert ausgegeben, sondern
`nicht berechenbar` (`COM-011`).

## Budgetplanung

Der Budgetvorschlag ist **preis- und verteilungsbasiert, nicht reichweitenoptimiert**
(`BUD-009`). Er ist nicht autoritativ. Autoritative Speicherung bleibt die
Kalkulation nach expliziter Übernahme (`BUD-008`).

### Planungsweg „Mit Budget planen“

Vor der Übernahme: vier Schritte im Wizard (Grunddaten → Planungsrahmen →
Konditionen → Budgetvorschlag). Nach der Übernahme wechselt die Oberfläche in die
normale Bearbeitungsdarstellung (Grunddaten → Werbeelemente → Konditionen →
Zusammenfassung), ohne `planning_mode` zu ändern.

### Zustandsmodell (`budget_proposal_status`)

| Status    | Bedeutung |
| --------- | --------- |
| `draft`   | Planungsrahmen vorhanden, noch kein Vorschlag berechnet |
| `current` | Aktueller Vorschlag berechnet, nicht übernommen |
| `stale`   | Vorschlag vorhanden, Eingaben danach geändert |
| `applied` | Vorschlag in Kalkulationspositionen übernommen |
| `manual`  | Übernommene Planung manuell angepasst |

Der Status ist serverseitig persistent. Nach Übernahme werden Positionen und
Preiszeiträume gespeichert; beim erneuten Laden erscheint die Detailplanung,
nicht der Budget-Entwurf.

### Budget-Werbeelemente (`budget_elements[]`)

Je Element:

- `client_id` (stabile ID für Konditionen)
- `inventory_id` (genau ein Sender)
- `spot_length_seconds`
- `distribution_ranges[]` (Beginn, exklusives Ende, Tagesgruppe)
- `position_discounts[]`

Legacy-Payloads mit `budget_wish_inventory_ids`, `budget_spot_length_seconds` und
gemeinsamen `budget_distribution_ranges` werden beim Lesen normalisiert.

Eingaben für den Proposal-Request:

- `target_budget_nn`
- `budget_elements[]`
- `order_discounts[]`
- `ae_enabled`

Nicht Teil der Eingabe: `total_spot_count`, `spot_count`, bestehende `positions`.

### Strategie `equal_spot_count`

- Alle Budget-Werbeelemente erhalten **dieselbe** Gesamtspotanzahl `S`.
- Jedes Element besitzt eigene erlaubte Stunden-Buckets; Spots werden nur dort verteilt.
- Optimierung in vollständigen Spotpaketen: `+1 Spot je Budget-Werbeelement`.
- Binäre Suche auf maximales `S` mit `N/N(S) ≤ Zielbudget`.
- Keine Bevorzugung günstiger Sender oder Stunden.

### Verteilung `even_distribution` (Algorithmusversion `1.0.0`)

- Buckets: `Sender × Tagesgruppe × einzelne Uhrstunde`.
- Stabil sortiert nach Tagesgruppe und Uhrstunde.
- Gleichmäßige Verteilung der Spots je Sender über alle Buckets (Differenz ≤ 1).
- Weniger Spots als Buckets: zeitliche Streuung über den gesamten Zeitraum.

### Berechnung

Vollständige Serverkette über `CalculationEngine`: Stundenpreise → Spotlänge →
Zeitraumssummen → Positionsrabatte → Auftragssumme → Auftragsrabatte → AE 15 % → N/N.

### Übernahme

- Einstündige `calculation_position_time_ranges` je belegter Uhrstunde.
- Keine proportionale Skalierung im Pfad `equal_spot_count`.
- Status `applied` nach Übernahme; `manual` nach manuellen Änderungen.
- Verknüpfung über `appliedBudgetProposal` beim Laden; unübernommene Vorschläge über `latestBudgetProposal`.

Legacy-Strategien `equal_budget` und `maximize_spots` bleiben für Bestandsvorschläge lesbar.

## Verbindliche Rechenreihenfolge

1. Zeitraumssummen eines Werbeelements berechnen.
2. Zeitraumssummen zum Brutto des Werbeelements addieren.
3. Länge, Index und Werbemittelaufschläge sind Teil jeder Zeitraumssumme.
4. Rabattierbare und nicht rabattierbare Bestandteile trennen.
5. Rabatte des Werbeelements nacheinander anwenden.
6. Rabattierte Werbeelemente zur Auftragssumme addieren.
7. Auftragsrabatte nacheinander auf den verbleibenden Betrag anwenden.
8. AE auf den AE-fähigen verbleibenden Betrag anwenden.
9. N/N-Invest, Zusatzzeilen und Payfaktoren bestimmen.
10. Position und Auftrag auf zwei Cent runden.

Jede Änderung dieser Reihenfolge ist eine Fachänderung und benötigt angepasste
Anforderungen sowie Regressionstests.

