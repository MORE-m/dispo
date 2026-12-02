# P2-PO-01 … P2-PO-05 – Phase-2-Buchbarkeit

**Status:** verbindlich  
**Datum:** 2026-12-02  
**Quelle:** Product-Owner-Entscheidung Phase 2 (Festpreis, Social, Events, Barter, SWF)  
**Basis-SHA:** `d8a3a23cc70b816e68b146659bc9792379d17e8e` (`origin/main` nach Merge PR #284)

---

## P2-PO-01 – Spot-Festpreis

Spot-Festpreis setzt auf den bestehenden Berechnungsmethoden **Average** und **Calendar** auf.

Der Verkäufer plant eine reguläre Spotkampagne und kann anschließend einen individuell vereinbarten Festpreis verwenden.

**Architektur:** Settlement auf bestehender Berechnungsmethode, analog zum fachlichen Prinzip des OA-Festpreis-Settlements und identisch mit dem bereits releaseden Spot-Vertrag **BL-P4-02d** / `pricing_settlement_mode` + `fixed_price_nn` (N/N-Endbetrag).

**Nicht autorisiert:**

- Freischaltung des eigenständigen Method-Keys `spot_classic×fixed_price` (bleibt `planned` / OUT)
- Pauschale Freigabe aller bisher ausgeschlossenen SWF-Settlement-Kombinationen jenseits bestehender Verträge (PO-SWF-SETTLEMENT-1 gilt weiter für freigegebene SWF-Längenprofile)

**Matrixwirkung:** Die bisherigen BLOCKED-Zeilen für den Method-Key `fixed_price` sind fachlich **NOT_APPLICABLE** (Go-live-Bedarf über Settlement auf Average/Calendar gedeckt), nicht READY.

---

## P2-PO-02 – Social Media

Social-Media-Leistungen müssen sowohl über **im Admin gepflegte Standardpreise** als auch über **individuell vereinbarte Preise** kalkulierbar sein. Beide Varianten sind Go-live-Pflicht.

SOC-001 … SOC-006 bleiben verbindlich (inkl. Pakete, Influencer-Unterpositionen, getrennter Booster, Rabatt/AE-Flags).

**Nicht autorisiert:** pauschale Freigabe von Rabatten/AE; Zweckentfremdung von Spotsekundenpreisen; stilles Entfernen von SOC-Scope.

**Umsetzungsleitplanke:** Keine bloße Free-Position-Freischaltung, wenn dadurch Pakete, Booster oder Influencer-Unterpositionen verloren gehen. Separate Social-Engine nur bei nachgewiesenem Bedarf.

---

## P2-PO-03 – Events / Off-Air

Events und Off-Air-Leistungen werden über **Free Position** mit frei vereinbarten Preisen kalkuliert.

Keine eigenständige Event-Berechnungsengine, sofern die Free-Position-Architektur ausreicht (Analogie Native-Ad).

EVT-001 … EVT-003 bleiben verbindlich. Buchungskennzeichen Events/Promotion (P) bleibt.

---

## P2-PO-04 – Barter / Gegengeschäft

Barter ist **keine** eigene Berechnungsmethode.

Die Werbeleistung wird mit der jeweils regulären, fachlich vorgesehenen Kalkulationsmethode berechnet. Der Charakter als Gegengeschäft wird **separat gekennzeichnet**.

Detailentscheidungen **BAR-01…07:** [`BAR-01-07-barter-gegengeschaeft.md`](BAR-01-07-barter-gegengeschaeft.md). BAR-04 (Fakturierung) bleibt OPEN.

**Nicht automatisch autorisiert:** Rechnungsbetrag 0 €, Rabatt 100 %, Wegfall AE, Steuerlogik, automatische Verrechnung einer Gegenleistung – sofern nicht bereits verbindlich geregelt (siehe Abrechnungsvorlage / BAR-04).

---

## P2-PO-05 – Übrige Sonderwerbeformen

Kind-/Profil-/Methodenzuordnung wird **je Werbemittel** individuell geklärt.

Keine pauschale Umstellung aller SWF-Medien auf ein gemeinsames Profil.

Eindeutig belegte bestehende Produktentscheidungen dürfen wiederverwendet werden. Ungeklärte Zuordnungen werden dem PO gebündelt vorgelegt.

---

## Bezug bestehende Verträge

| Entscheidung | Bestehende Anker |
|---|---|
| P2-PO-01 | BL-P4-02d, OA-003 Settlement-Prinzip, Registry `fixed_price` planned |
| P2-PO-02 | SOC-001…006, Katalogflags Social |
| P2-PO-03 | EVT-001…003, Free Position / Native-Ad |
| P2-PO-04 | Katalogmedium `barter`, Buchungskennzeichen B |
| P2-PO-05 | PO-SWF-*, PO-ALLONGE-1, Contest, Trailer; Gruppe-B-Cluster |
