# Barter – Abrechnung & BAR-04 (P2-PO-04 / WP-P2-05)

**Status:** BAR-01…03, BAR-05…07 verbindlich; **BAR-04 OPEN**  
**Datum:** 2026-12-02  
**Entschieden:** reguläre Kalkulation + Kennzeichnung (keine Barter-Engine)  
**Detailentscheidungen:** [`docs/entscheidungen/BAR-01-07-barter-gegengeschaeft.md`](../entscheidungen/BAR-01-07-barter-gegengeschaeft.md)

## 1. Umgesetzte Kennzeichnung (Code vorhanden; Apply STOP)

- Medium `barter` bleibt eigene Katalogleistung.
- Berechnung: Spot Average/Calendar (`spot_classic`-Profil) via Medium-Override.
- Operative Kennzeichnung: Medium + Buchungskennzeichen **`Gegengeschäft (B)`**.
- Repairer: `dispo:repair-barter-method-overrides` (Dry-Run gegen `dispo_mat_core` PASS; **kein Apply** in diesem Auftrag).

Lokaler Dry-Run (schreibfrei, 2026-12-02):

| Feld | Ist | Soll |
|---|---|---|
| Natürlicher Schlüssel | Medium `barter` (id=9) | unverändert |
| `calculation_method_mode` | `inherit` | `override` |
| Default-Methode | `null` | `average` |
| Medium-Methoden | `[]` | `average@spot_classic` (sort 10), `calendar@spot_classic` (sort 20) |
| Betroffene Inventare | 8 aktive Regeln mit `Gegengeschäft (B)` | unverändert (nur Medium-Methoden) |
| Erwartete Buchbarkeit nach Apply | Average/Calendar live bookable, sofern Spotpreise am Inventar | PARTIAL(H) bis Fachabnahme; kein READY |
| Referenzrisiken | Contest/Off-Air/Native/Allonge/Promo/Trailer/Spotmedien | **nicht** angefasst |

## 2. Kennzeichnungsebene – entschieden (BAR-01)

| Option | Bedeutung | Entscheidung |
|---|---|---|
| **A** | Eigenes Medium `barter` buchen | **Verbindlich** |
| B | Beliebige Spot-Position + Flag `is_barter` | **Nicht** |
| C | A + B kombiniert | **Nicht** |

## 3. BAR-04 – Fakturierung (OPEN) – Ist-Prozessbefund

### 3.1 Welche Daten erzeugt das Dispo-Tool bei einem regulären Auftrag?

Kalkulation/Dispo mit u. a. Medium, Inventar, Methode, Spotanzahl/-länge, Preisjahr, `media_gross`, Positions-/Auftragsrabatte, AE, N/N, eingefrorenes `booking_code`, Freigabe-/Revisionszustand. Optional `invoice_recipient`, Meridian-Nummer (Anzeige), `invoice_end_months` (Monatsauswahl, **keine** Betragsaufteilung).

### 3.2 Rolle des Buchungskennzeichens

Operatives Dispo-Kennzeichen aus der Inventar×Medium-Regel, eingefroren auf Positionen (nur Dispo-Sicht laut PO-MAT-BOOKING-VIS-1). **Nicht preisrelevant**, steuert keine Rechnungshöhe.

### 3.3 Eigenständige Fakturierungslogik?

**Nein.** Keine Invoice-Engine, kein Rechnungsbetrags-Export, keine automatische Verrechnung.

### 3.4 Weiterverarbeitung

Disposition bucht laut Anforderungskatalog **manuell in Meridian**. Salesforce/Meridian bleiben in V1 manuell; Schnittstellen = Future.

### 3.5 Besondere Behandlung von Kennzeichen B?

In der Kombinationstabelle/Dispo erkennbar. Keine Sonderbehandlung der Rechnungshöhe im Code.

### 3.6 Wo wird der fakturierbare Betrag bestimmt?

**Außerhalb** des Dispo-Tools (operativ Meridian / kaufmännische Prozesse). Das Tool stellt den **kalkulierten Werbewert** bereit.

→ Zusätzliche Softwarelogik für BAR-04 ist **nur** nötig, wenn Variante B oder C gewählt wird (Null-Euro-Pfad bzw. separater Fakturierungsbetrag im Tool). Variante A erfordert **keine** neue Tool-Logik.

## 4. PO-Entscheidungsvorlage BAR-04 (genau eine Wahl)

| Variante | Bedeutung | Kalkulation | Dispo | Export | Rabatt/AE | Reporting |
|---|---|---|---|---|---|---|
| **A** (Empfehlung) | Regulärer berechneter Auftragswert + Kennzeichen B | unverändert (Werbewert) | Kennzeichen B sichtbar | keine Betragsänderung | regulär | Werbewert filterbar; Umsatz ≠ Faktura bis Meridian |
| **B** | Null-Euro-Auftrag, Werbewert getrennt | braucht Software: Rechnungsbetrag 0 bei erhaltenem Werbewert | Darstellung klären | Export/Meridian-Hinweise | Risiko Verwechslung mit 100 %-Rabatt | streng trennen Werbewert vs. Faktura 0 |
| **C** | Separat vereinbarter Fakturierungsbetrag | neues Feld/Datenmodell | Anzeige + Freeze | Export dieses Betrags | Abgrenzung zu Settlement/Festpreis nötig | neuer Betrag ≠ Media-N/N |

**Empfehlung:** **Variante A** – passt zum bestehenden Vertrag „Meridian manuell“; keine Tool-Fakturierungslogik; Kennzeichnung und Werbewert reichen für Go-live-Kalkulation/Dispo.

**Nicht spekulativ implementieren:** 0 €, abweichender Rechnungsbetrag, automatische Verrechnung, Steuer-Sonderlogik.

## 5. Bereits entschiedene kaufmännische Punkte

| ID | Entscheidung |
|---|---|
| BAR-02 | Regulärer Werbewert immer sichtbar/berechnet |
| BAR-03 | Keine Gegenleistungserfassung |
| BAR-05 | Regulärer Rabatt; kein Auto-100 % |
| BAR-06 | Reguläre AE; kein Auto-Disable |
| BAR-07 | Filter/Summe über Medium/`booking_code`; REP-Modul später; kein Pseudo-Umsatz aus ungeklärter Faktura |
