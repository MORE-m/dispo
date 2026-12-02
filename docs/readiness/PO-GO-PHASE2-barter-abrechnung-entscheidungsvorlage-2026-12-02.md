# Barter – Abrechnung & BAR-04 (P2-PO-04 / WP-P2-05)

**Status:** BAR-01…07 verbindlich; **BAR-04 = Variante A** (02.12.2026)  
**Datum:** 2026-12-02  
**Entschieden:** reguläre Kalkulation + Kennzeichnung (keine Barter-Engine); Fakturierung Meridian manuell  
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

## 3. BAR-04 – Fakturierung – Ist-Prozessbefund (Grundlage für Variante A)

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

## 4. BAR-04 – Entscheidung (verbindlich)

| Variante | Status |
|---|---|
| **A – Regulärer Auftragswert + Kennzeichen B** | **FREIGEGEBEN** |
| B – Null-Euro-Auftrag | abgelehnt |
| C – Separater Fakturierungsbetrag | abgelehnt |

Auswirkung Variante A: keine zusätzliche Tool-Fakturierungslogik; Meridian manuell; Werbewert und Kennzeichen B unverändert.

## 5. Bereits entschiedene kaufmännische Punkte

| ID | Entscheidung |
|---|---|
| BAR-02 | Regulärer Werbewert immer sichtbar/berechnet |
| BAR-03 | Keine Gegenleistungserfassung |
| BAR-05 | Regulärer Rabatt; kein Auto-100 % |
| BAR-06 | Reguläre AE; kein Auto-Disable |
| BAR-07 | Filter/Summe über Medium/`booking_code`; REP-Modul später; kein Pseudo-Umsatz aus ungeklärter Faktura |
