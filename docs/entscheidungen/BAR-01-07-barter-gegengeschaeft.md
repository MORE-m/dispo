# BAR-01 … BAR-07 – Barter / Gegengeschäft

**Status:** verbindlich (BAR-04 weiterhin OPEN)  
**Datum:** 2026-12-02  
**Quelle:** PO-GO WP-P2-05 / P2-PO-04  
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

## BAR-04 – Fakturierung

**Status: OPEN** – siehe Entscheidungsvorlage  
[`docs/readiness/PO-GO-PHASE2-barter-abrechnung-entscheidungsvorlage-2026-12-02.md`](../readiness/PO-GO-PHASE2-barter-abrechnung-entscheidungsvorlage-2026-12-02.md)

Befund (Verträge, kein spekulativer Code):

- Das Dispo-Tool ist **kein** Fakturierungssystem.
- Leitentscheidung V1: Meridian/Salesforce bleiben **manuell** (`anforderungskatalog.md`).
- Buchungskennzeichen steuert **keine** Rechnungshöhe.
- Tool liefert Werbewert (`media_gross`, Rabatte, AE, N/N) und Kennzeichen B für Weiterverarbeitung.

Keine Variante A/B/C ohne explizite PO-Entscheidung implementieren.

## BAR-05 – Rabatt

- Reguläre Rabattlogik beibehalten.
- Vorhandene Rabattgrenzen und Sonderfreigaben bleiben wirksam.
- Keine automatische Anwendung von 100 % Rabatt.
- Keine Barter-spezifische Rabattbegrenzung.

## BAR-06 – Agenturprovision

- Reguläre AE-Logik beibehalten.
- Keine automatische Deaktivierung von AE bei Barter.

## BAR-07 – Auswertung

- Gegengeschäfte müssen separat filterbar und summierbar sein.
- Datenvertrag heute: Medium `barter` + `booking_code = Gegengeschäft (B)` + vorhandene Brutto-/Netto-/N/N-Felder.
- Vorhandenes Admin-Filter nach Buchungskennzeichen (Kombinationstabelle) wiederverwenden, wo passend.
- Modul **Auswertungen** (`REP-001…007`) ist noch nicht gebaut (`/auswertungen` nicht freigeschaltet) – **keine** neue Reporting-Plattform in diesem Auftrag.
- Kalkulierten Werbewert nicht mit fakturiertem/realisiertem Umsatz gleichsetzen (BAR-04 OPEN).

---

## Operative Grenzen (unverändert)

- Kein realer Barter-Apply ohne separates PO-GO.
- Keine Meridian-Integration entwickeln.
- Keine Änderung realer Preise / keine DB-Migrationen für Fakturierung.
