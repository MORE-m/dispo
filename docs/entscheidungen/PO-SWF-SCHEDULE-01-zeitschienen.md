# PO-SWF-SCHEDULE-01 – Feste Zeitschienen für SWF (Trailer / Promo / Pay-Off)

Status: **Umgesetzt** (Admin + Average + Calendar Option A, PO 08.12.2026) · kein Deploy bis Merge-Gates
Stand: 8. Dezember 2026
Basis: `main` @ `1192abe65a148dc965175605c159f633e4ed3c2c`
Branch: `feat/pre-uat-02-swf-schedules`
IDs: `SWF-008` (Kern), `SWF-001`–`SWF-005`, `SPT-016` (Abgrenzung), `PO-PRI-HOURS-1`,
`PO-SWF-CALENDAR-1`, `PO-SWF-PROMO-1`, `PO-SWF-CONTEST-1`, `PO-ALLONGE-1`, `BL-P5-01a`, `ADM-003`
Gate: Admin-Bereich (`access-administration`), Wizard nur um optionale Auswahl erweitert

## Kurzfazit

| Thema | Stand |
|---|---|
| Admin-Pflege vordefinierter Zeitschienen | **umgesetzt** (`/administration/swf-zeitschienen`) |
| Auswahl im Wizard (Methode Durchschnitt) | **umgesetzt** – Zeitschiene füllt Beginn/Ende/Tagesgruppe des Preiszeitraums |
| Manuelle Abweichung | **möglich und markiert** (Wizard-Hinweis, DB-Flag, Dispo-Snapshot) |
| Berechnung | **unverändert** (bestehender Average-Kern; Preisliste, Länge, Aufschlag, Rabatt/AE) |
| Calendar × Zeitschiene (Option A) | **umgesetzt** – Datum + Zeitschiene + Anzahl; Ø-Sekundenpreis; Referenz 780 EUR |
| Konkrete Produktiv-Zeitschienen | **bewusst keine** (leerer Bestand, keine Seeds) |

## Was vorhanden war (Prüfung vor Umsetzung)

- **Preiszeiträume** (`calculation_position_time_ranges`): Beginn, Ende (exklusiv), Tagesgruppe, Anzahl;
  Average rechnet je Zeitraum `Anzahl × Ø-Sekundenpreis(Stunden) × Länge × (1 + Aufschlag/100)` (B1).
- **Nicht buchbare Stunden**: fehlende Preiszelle `(Stunde, Tagesgruppe)` ⇒ fail-closed
  (`PO-PRI-HOURS-1`, `CatalogResolver::hydrateTimeRanges`).
- **SWF-Profile** `swf_trailer`, `swf_allonge`, `swf_promo`, `swf_contest`: kein Spotlängenindex,
  Länge/Aufschlag aus `inventory_medium_rules` (Trailer 20 s/+30 %, Promo 20 s/+50 %, Pay-Off 25 s/+50 % als Admin-Daten).
- **Calendar** (`PO-SWF-CALENDAR-1`): plant je `(Datum, Stunde)` einen Slot mit eigenem Sekundenpreis;
  Formel je Slot `Sekundenpreis × Länge × Anzahl × (1 + Aufschlag/100)`.
- **Gültigkeit**: `inventory_medium_rules` kennt **keine** zeitgesteuerte Konfiguration
  (Länge/Aufschlag gelten für neue Positionen ab Pflegezeitpunkt, Snapshots bleiben). Es existiert also kein
  Gültigkeitsvertrag für Planungskonfigurationen ⇒ **keine** Gültigkeit (von/bis) an Zeitschienen eingeführt.
- Eine Planungs-/Zeitschienen-Tabelle gab es bisher nicht (`SWF-008` war nur als Anforderung dokumentiert).

## Umgesetzt

### Datenmodell (`swf_schedules`, Migration `2026_12_08_160000_swf_schedule_01_predefined_schedules`)

| Feld | Bedeutung |
|---|---|
| `name` | Anzeigename (je Werbemittel + Inventar eindeutig, case-insensitiv) |
| `advertising_medium_id` | SWF-Werbemittel (Kategorie `special_advertising_formats`); nach Anlage unveränderlich |
| `inventory_id` | optional; leer = alle Inventare mit zulässiger Kombination; sonst muss eine Regel `(Inventar, Medium)` existieren; unveränderlich |
| `start_hour`, `end_hour_exclusive` | wie Preiszeiträume (Ende exklusiv, 0–23 / 1–24) |
| `day_group` | `mo_fr`, `sa`, `so`, `mo_sa`, `mo_so` (bestehendes `DayGroup`) |
| `sort`, `is_active`, `lock_version` | Reihenfolge, Aktiv-Status (keine Löschung), optimistisches Locking |

Verbindliche Medien zuerst (tatsächliche Codes): `trailer_station_voice`, `promo_moderation`, `contest_payoff`
(`SwfSchedule::BINDING_MEDIUM_CODES`, im Admin als „verbindlich“ markiert und zuerst gelistet).
Weitere SWF-Medien (z. B. `allonge`, `abbinder`, `preseller`) können Zeitschienen erhalten – das
**schaltet kein Medium um** (kein Auto-Switching von `kind`/Methoden/Profil).

Zusätzlich je gespeichertem Preiszeitraum: `swf_schedule_id`, `swf_schedule_name` (Name zum Speicherzeitpunkt),
`swf_schedule_deviates` (manuelle Abweichung). Rein informativ, **kein** Einfluss auf Geld.

### Verhalten

1. Admin legt Zeitschienen an/ändert/deaktiviert sie (Audit-Events `swf_schedule.created|updated`).
2. Im Wizard erscheint je Preiszeitraum einer SWF-Position (nur wenn für Werbemittel/Inventar Zeitschienen
   existieren) das optionale Feld „Zeitschiene“. Auswahl übernimmt Beginn, Ende und Tagesgruppe; die
   **Spotanzahl gilt für die ganze Zeitschiene** und wird nicht mit der Stundenzahl multipliziert.
3. Beginn/Ende/Tagesgruppe bleiben manuell änderbar. Weicht der Zeitraum ab, setzt der **Server**
   `swf_schedule_deviates = true`; der Wizard zeigt „Manuell abweichend von der Zeitschiene …“.
4. Server-Prüfung: Medium muss passen, Inventar muss passen, nur SWF-Profile (Spot Classic ⇒ Fehler),
   inaktive Zeitschienen nicht neu wählbar (bereits an der Position gespeicherte Referenz bleibt beim erneuten Speichern gültig).
5. Dispo-Übernahme: `time_ranges_snapshot` trägt `swf_schedule_id/name/deviates` (nur wenn gesetzt).
6. Spätere Admin-Änderung einer Zeitschiene verändert gespeicherte Zeiträume, Beträge und Snapshots **nicht**.

### Schutz bestehender Verträge (durch Tests belegt)

| Schutz | Beleg |
|---|---|
| Berechnung identisch mit manuellem Zeitraum | `SwfScheduleSelectionTest::trailer_schedule_selection_calculates_exactly_like_manual_range_and_is_stored` |
| SWF-Aufschläge/Profile (Trailer 30 %, Promo 50 %, Pay-Off 50 %), kein Index | `…promo_uses_its_own_profile_values_with_schedule`, `…contest_payoff_keeps_prior_po_values_with_schedule` |
| Spot Classic unverändert (Index 105 ⇒ 420,00), Zeitschiene dort abgelehnt | `…spot_classic_positions_cannot_use_schedules_and_stay_unchanged` |
| Nicht buchbare Stunden bleiben fail-closed | `…non_bookable_hours_stay_protected_even_inside_a_schedule` |
| Historische Pläne unverändert | `…schedule_changes_do_not_alter_saved_ranges_and_dispo_snapshot_keeps_the_reference` |
| Keine Zeitschienen-Seeds / Rechte / Validierung | `SwfScheduleAdminTest` |

Zahlenbeispiele (Ø-Sekundenpreis 2,00 €, Zeitschiene 08:00–10:00, 10 Einheiten für die ganze Zeitschiene):

```text
Trailer  (20 s, +30 %): 10 × 2,00 × 20 × 1,30 = 520,00
Promo    (20 s, +50 %): 10 × 2,00 × 20 × 1,50 = 600,00
Pay-Off  (25 s, +50 %): 10 × 2,00 × 25 × 1,50 = 750,00
Verboten (× Stundenzahl): 10 × 2 Stunden → 20 Einheiten ⇒ 1.040,00 (Trailer) – wird NICHT gerechnet
```

Manuelle Abweichung (Zeitschiene 08–10 gewählt, manuell auf 08–09 verkürzt, Stunde 9 kostet 4,00 €):
Berechnung folgt dem manuellen Zeitraum 08–09 ⇒ `10 × 2,00 × 20 × 1,30 = 520,00`, Zeitraum ist als abweichend markiert.

## Bewusst nicht umgesetzt

- **Calendar mit Zeitschienen** (siehe Entscheidungsvorlage) – keine neue Preisformel, keine Stundenverteilung erfunden.
- Konkrete Produktiv-Zeitschienen (Namen/Zeiten je Medium/Inventar) – Datenlieferung, keine Seeds.
- Gültigkeit (von/bis) an Zeitschienen – kein bestehender Vertrag (siehe oben).
- Pflicht zur Zeitschienenwahl / Sperre manueller Zeiträume – nicht beauftragt.
- Freigabe-/Sonderfreigabe-Logik bei Abweichung – nur Markierung.
- Standardangebote: Materialisierung/Freeze speichert den Zeitschienen-Verweis nicht (Zeiträume selbst bleiben unverändert).
- Master-Data-Transfer (`MasterDataTransferContractV2`): `swf_schedules` ist **nicht** Teil des Pakets (Schema-Bump nötig, siehe PO-Entscheidung 5).
- Auto-Umstellung weiterer SWF-Medien auf eine Berechnungsart.

## Entscheidungsvorlage Calendar × Zeitschiene (PO)

### Problem

Der Vorschlag lautet: *Planung nach Datum + vordefinierter Zeitschiene statt einzelner Stunden; die Anzahl gilt für die
ganze Zeitschiene, nicht je Stunde.* Der bestehende Calendar-Vertrag (`PO-SWF-CALENDAR-1`) kennt jedoch nur
**Slots `(Datum, Stunde)`** mit eigenem Sekundenpreis. Für „Anzahl je Zeitschiene“ fehlt der Vertrag, wie aus einer
Anzahl **ein** Preis entsteht, weil die Stunden der Zeitschiene unterschiedlich viel kosten können.
Ohne Entscheidung würde man entweder eine Preisformel oder eine Stundenverteilung erfinden – beides ist ausgeschlossen.

### Rechenbeispiel (Trailer 20 s, +30 %, 12.01. Montag, Zeitschiene 08:00–10:00, Anzahl 10)

Sekundenpreise Mo–Fr: 08:00 = 2,00 €, 09:00 = 4,00 €.

| Option | Regel | Rechnung | Ergebnis |
|---|---|---|---|
| **A (Empfehlung)** | Ø-Sekundenpreis der Zeitschienenstunden wie Average (B1), Anzahl für die ganze Zeitschiene; ein Planer-Eintrag je Datum + Zeitschiene | Ø = (2,00 + 4,00) ÷ 2 = 3,00 ⇒ 10 × 3,00 × 20 × 1,30 | **780,00** |
| B | Verteilung der Anzahl auf die Stunden (gleichmäßig) und Slot-Rechnung je Stunde | 5 × 2,00 × 20 × 1,30 + 5 × 4,00 × 20 × 1,30 = 260,00 + 520,00 | 780,00 (nur bei gleicher Verteilung) |
| B (andere Verteilung) | 10 auf 08:00, 0 auf 09:00 | 10 × 2,00 × 20 × 1,30 | 520,00 |
| C (ausgeschlossen) | Anzahl × Stundenzahl | 20 Einheiten ⇒ 20 × Ø 3,00 × 20 × 1,30 | 1.560,00 |

Beobachtung: Option A ist identisch mit der bestehenden Average-Formel und braucht **keine** Verteilung; Option B
hängt vom (nicht definierten) Verteilungsschlüssel ab.

### Empfehlung

**Option A** – Calendar plant je Datum eine Zeitschiene mit einer Gesamtanzahl und rechnet mit dem Ø-Sekundenpreis
der Zeitschienenstunden (B1-Formel je Datum+Zeitschiene). Kein Verteilungsschlüssel, keine neue Formel.

### Kleinster nächster Schritt (nach PO-Freigabe)

Ein neuer Planer-Eintragstyp „Datum + Zeitschiene + Anzahl“ nur für SWF-Profile, Preisberechnung über den bestehenden
Ø-Sekundenpreis-Kern; Speicherung/Dispo-Snapshot analog `calculation_position_planner_entries`. Bis dahin bleibt Calendar
stundenbasiert wie in `PO-SWF-CALENDAR-1`.

## Offene PO-Entscheidungen

| # | Frage | Optionen | Empfehlung | Beispiel |
|---|---|---|---|---|
| 1 | Calendar × Zeitschiene | A Ø-Preis der Zeitschienenstunden / B Verteilung auf Stunden / C ausgeschlossen | **A (entschieden 08.12.2026, umgesetzt)** | 10 Stück, 08–10 Uhr, 2,00 € und 4,00 € ⇒ 780,00 € (A) |
| 2 | Welche Produktiv-Zeitschienen gelten (Name, Zeiten, Tagesgruppe) je Trailer/Promo/Pay-Off und Inventar? | Datenlieferung durch PO/Fachbereich | Admin-Pflege nach Lieferung, keine Seeds | z. B. „Trailer Morgen“ 06–10 Mo–Fr – **nur Beispiel**, nicht angelegt |
| 3 | Soll die Zeitschienenwahl Pflicht werden (manuelle Zeiträume nur noch als markierte Ausnahme)? | optional (Ist) / Pflicht je Medium | optional lassen, Ist-Verhalten beobachten | Trailer: freie Zeit 07–11 bleibt möglich, wird als „abweichend“ markiert nur, wenn eine Zeitschiene gewählt war |
| 4 | Gültigkeit (von/bis) für Zeitschienen? | keine (Ist, analog Regeln) / eigene Gültigkeit | keine, solange Regeln ebenfalls keine haben | Änderung 06–10 → 07–11 wirkt nur auf neue Auswahlen; gespeicherte Pläne bleiben |
| 5 | Master-Data-Transfer: `swf_schedules` ins Paket (Schema 2.2.0)? | ja (Versionssprung) / Admin-Neuerfassung je Umgebung | erst bei konkretem Transferbedarf | Staging-Zeitschienen müssten sonst manuell nachgepflegt werden |
| 6 | Freigabe/Hinweis bei manueller Abweichung? | nur Markierung (Ist) / Pflichtkommentar / Sonderfreigabe | nur Markierung | Zeitschiene 08–10 gewählt, Zeitraum 08–09 gespeichert ⇒ „abweichend“, kein Freigabeschritt |
| 7 | Standardangebote: Zeitschienen-Verweis mit einfrieren? | nein (Ist) / ja (Freeze-Vertrag erweitern) | nein, bis Bedarf | Vorlage mit Trailer-Zeitraum 08–10 wird ohne Zeitschienenname materialisiert |

## Tests

- PHP: `tests/Feature/Swf/SwfScheduleAdminTest.php`, `tests/Feature/Swf/SwfScheduleSelectionTest.php`
- JS: `resources/js/components/price-time-ranges.test.tsx`
