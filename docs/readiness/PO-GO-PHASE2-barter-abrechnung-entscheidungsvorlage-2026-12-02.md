# Barter – offene Abrechnungsentscheidungen (P2-PO-04)

**Status:** Entscheidungsvorlage  
**Datum:** 2026-12-02  
**Entschieden:** reguläre Kalkulation + Kennzeichnung (keine Barter-Engine)

## 1. Umgesetzte Kennzeichnungsempfehlung (Code vorbereitet)

- Medium `barter` bleibt eigene Katalogleistung.
- Berechnung: Spot Average/Calendar (`spot_classic`-Profil) via Medium-Override.
- Operative Kennzeichnung: Medium + bestehendes Buchungskennzeichen **B**.
- Repairer: `dispo:repair-barter-method-overrides` (Dry-Run gegen `dispo_mat_core` PASS; **kein Apply** in diesem Auftrag).

## 2. Kennzeichnungsebene – Klärungsbedarf

P2-PO-04-Beispiel („Radiokampagne … als Gegengeschäft gekennzeichnet“) kann bedeuten:

| Option | Bedeutung | Empfehlung |
|---|---|---|
| A | Eigenes Medium `barter` buchen | Entspricht bestehendem Katalog; Implementierungspfad A |
| B | Beliebige Spot-Position + Flag `is_barter` | Zusätzliches Datenmodell nötig |
| C | A + B kombiniert | Maximal flexibel, höchster Aufwand |

**Empfehlung:** Zunächst **A** (Medium `barter`). Flag auf normalen Spot-Medien nur wenn Vertrieb das ausdrücklich braucht.

## 3. Abrechnung – vom PO zu entscheiden (nicht spekulativ implementiert)

| Thema | Frage |
|---|---|
| Werbewert | Bleibt der regulär berechnete Media-Wert immer sichtbar? |
| Gegenwert | Wird ein vereinbarter Gegenwert (nicht-monetär / monetär) erfasst? Wo? |
| Fakturierung | Rechnungsbetrag = N/N, 0 €, oder abweichender Betrag? |
| Rabatt | Darf 100 % Rabatt gesetzt werden oder ist das verboten/separater Weg? |
| AE | Bleibt AE nach Spot-Vertrag, entfällt, oder Sonderregel? |
| Steuer | Abweichende steuerliche Behandlung? |
| Auswertung | Welche Reports müssen Barter filtern/summieren? |

P2-PO-04 autorisiert **nicht** automatisch Rechnung 0 €, 100 % Rabatt, AE-Wegfall oder Steuer-Sonderlogik.
