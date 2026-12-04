# BAR-01 … BAR-07 – Barter / Gegengeschäft

**Status:** verbindlich (BAR-01…07; BAR-04 = Variante A)  
**Datum:** 2026-12-02  
**Quelle:** PO-GO WP-P2-05 Closure / P2-PO-04  
**Basis-SHA:** `12f0cce4cf9362b990a9a4f1f34a83cc7a1987c3` (`origin/main`)

Ergänzt und konkretisiert [`P2-PO-01-05-phase2-buchbarkeit.md`](P2-PO-01-05-phase2-buchbarkeit.md) (P2-PO-04).

---

## BAR-01 – Kennzeichnung

- Eigenständiges Katalogmedium `barter` bleibt bestehen.
- Operatives Buchungskennzeichen: **`Gegengeschäft (B)`** (Kombinationstabelle).
- Kein zusätzliches Barter-Flag auf beliebigen anderen Werbemitteln.
- Keine neue allgemeine Auftragsart.

## BAR-02 – Werbewert

- Regulärer Werbewert vollständig berechnen und darstellen.
- Maßgeblich: Spotpreise, Spotanzahl, Spotlänge, Preisjahr, Average/Calendar, bestehende Spot-Regeln.
- Keine eigene Barter-Berechnungsengine.
- Technische Verdrahtung: Medium-Override `average` + `calendar` @ Profil `spot_classic` (`dispo:repair-barter-method-overrides`).

## BAR-03 – Gegenleistung

- Keine gesonderte Erfassung der Gegenleistung.
- Keine Felder für Beschreibung, vereinbarten Gegenwert, Sachleistungen, Gegenrechnungen, Verrechnungsbeträge.
- Kein neues Gegenleistungs-Datenmodell.
- Vorhandene Notiz-/Kommentarfunktionen unverändert.

## BAR-04 – Fakturierung (**Variante A**, verbindlich 02.12.2026)

- Reguläre Spot-Kalkulation (Average/Calendar) inkl. Brutto, Rabatt, Netto, AE, Netto-Netto.
- **Keine** automatische Null-Euro-Abrechnung.
- **Keine** automatische Verrechnung.
- **Keine** abweichende Steuerlogik.
- **Keine** neue Fakturierungslogik und **keine** Meridian-Integration im Dispo-Tool.
- Fakturierung erfolgt **außerhalb** des Tools manuell in Meridian.
- Tool stellt Werbewert + Kennzeichen B bereit; Buchungskennzeichen steuert keine Rechnungshöhe.

Varianten B/C sind **nicht** freigegeben.

## BAR-05 – Rabatt

- Reguläre Rabattlogik beibehalten.
- Vorhandene Rabattgrenzen und Sonderfreigaben bleiben wirksam.
- Keine automatische Anwendung von 100 % Rabatt.
- Keine Barter-spezifische Rabattbegrenzung.

## BAR-06 – Agenturprovision

- Reguläre AE-Logik beibehalten.
- Keine automatische Deaktivierung von AE bei Barter.

## BAR-07 – Auswertung (**erfüllt** für Anwender-Calc/Dispo; REP weiter `available: false`)

- **Erfüllt (Datenvertrag / isoliert):** Gegengeschäfte über Medium `barter` und `booking_code = Gegengeschäft (B)` filter- und summierbar; Brutto/Netto/N/N nach bestehenden Konventionen; Werbewert ≠ Faktura-Umsatz.
- **Admin:** Kombinationstabelle filtert nach Buchungskennzeichen.
- **Erfüllt (Anwender-UI, WP-P2-07):** Kalkulations- und Dispo-Übersichten filtern nach Gegengeschäft/B bzw. ohne Gegengeschäft; Summen auf Positionsebene (gemischte Aufträge anteilig, keine Auftragskopien); Suche kombinierbar; Pagination mit Summen über alle Treffer; Labels als kalkulierte Werbewerte.
- Modul `/auswertungen` (`REP-001…007`) bleibt `available: false` – **kein** neues REP-Modul in diesem Auftrag.

---

## Operative Grenzen

- Barter-Apply nur mit explizitem PO-GO auf `dispo_mat_core`.
- Keine Meridian-Integration / keine Invoice-Engine.
- Keine Änderung realer Preise.
