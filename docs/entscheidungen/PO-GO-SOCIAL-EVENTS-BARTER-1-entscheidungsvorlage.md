# PO-Entscheidungsvorlage – Social Media, Events, Barter

Status: **Teilweise abgelöst** durch P2-PO-02…04 (02.12.2026) – Restfragen in Readiness-Notizen  
Grundlage: Anforderungskatalog SOC-001…006, EVT-001…003; Free-Position-Vertrag; keine neue Logik erfinden  
Bereits fest: Rabatt/AE initial aus für Social-Medien im Katalog (`is_discountable=0`, `is_ae_eligible=0`); Go-live-Scope inkl. dieser Bereiche (PO-05); **Events = Free Position (P2-PO-03)**; **Barter = reguläre Kalkulation + Kennzeichnung (P2-PO-04)**; **Social = Admin- + Individualpreise (P2-PO-02)**

---

## A. Social Media (Facebook, Instagram, Instagram Influencer, TikTok)

### Vertriebssicht – Beispiel

Kunde bucht „2 Instagram Storys + 1 Reel + Booster 100 €“ auf Radio Hamburg.

| Frage | Bereits festgelegt | Noch zu entscheiden |
|---|---|---|
| Was wird verkauft? | Social-Elemente / Pakete (SOC-002), Influencer als Unterposition (SOC-003) | Ob jedes Katalogmedium = eine Buchungsposition oder Element-Typen darunter |
| Eingaben Verkäufer | — | Elementanzahl, Influencer-Zeilen, Boosterbetrag, Freitext? |
| Preisermittlung | Festpreis pro Werbeelement (SOC-001); Medienpreis und Booster getrennt (SOC-004/006) | Admin-Preisliste je Element **oder** frei vereinbarter Betrag? |
| Mengen/Einheiten | — | Stück Elemente? Pakete? |
| Rabatte | Initial kein Rabatt/AE (SOC-005); Katalogflags bereits 0 | Bleibt hart für Go-live? |
| Produktion | PRO-Typen u. a. Social-Media-Produktion | Pflicht/optional je Medium? |
| Dispo-Darstellung | Buchungskennzeichen Social (US) / Influencer (UI) vorgesehen | Welche Dispo-Felder/Planungshinweise |
| Wiederverwendung | Free Position (freier Preis) **oder** Spot-`fixed_price` (planned) | **PO: Mapping auf `free_position` mit Booster-Zusatzzeile vs. eigene Social-Engine** |

**Empfehlung:** Free Position als Preisbasis prüfen + Booster als Produktions-/Zusatzzeile; Paket-/Influencer-Unterpositionen nur wenn Pflicht für Tag-1.

---

## B. Events (`off_air` + Event-Kombis)

### Vertriebssicht – Beispiel

Kunde bucht Off-Air-Promotion auf „MORE-Kombi Events Radio Hamburg“.

| Frage | Bereits festgelegt | Noch zu entscheiden |
|---|---|---|
| Was wird verkauft? | Events/Promotion über dynamische Feldsets und fixe/freie Preise (EVT-001) | Ob nur `off_air` Tag-1 oder weitere Event-Leistungen |
| Eingaben | Event-Kostenstellen/Hinweise als dynamische Regeln (EVT-003) | Welche Pflichtfelder (Ort, Datum, Kostenstelle)? |
| Preis | Fixe oder freie Preisposition (EVT-001) | Preisliste je Event-Kombi **oder** immer freier Preis? |
| Rabatte | — | wie Social / wie Spot? |
| Produktion | möglich über Sonstiges/Fremdkosten | — |
| Dispo | Buchungskennzeichen Events/Promotion (P); Einplanung „Events“ | |
| Wiederverwendung | **Free Position** fachlich nahe EVT-001 | **PO: `off_air` → `kind=free_position` + Kategorie-Methoden?** |

**Empfehlung:** Free Position für Off-Air ohne neue Engine; Feldset/Kostenstelle als separates kleines Paket.

---

## C. Barter / Gegengeschäft

### Vertriebssicht – Beispiel

Gegengeschäft statt klassischer Spotrechnung auf Radio Hamburg.

| Frage | Bereits festgelegt | Noch zu entscheiden |
|---|---|---|
| Was wird verkauft? | Katalogmedium `barter`, 8 Inventare, Kategorie `barter` | Fachliche Definition der Leistung |
| Preis/Berechnung | „eigene Auswertungs- und Buchungslogik“ (Anforderungskatalog) – **keine Methodenentscheidung** | Spot-Durchschnitt? Festpreis? Free Position? Wert 0 mit Mengen? |
| Rabatte/AE | Medium derzeit rabatt-/AE-fähig im Katalog | Soll Barter ausgenommen werden? |
| Auswertung/Reporting | angesprochen, nicht spezifiziert | Welche Auswertungskennzeichen? |
| Dispo | Buchungskennzeichen Gegengeschäft (B) | |
| Wiederverwendung | unklar – **nicht** spekulativ verdrahten | **PO: Methode + ob Spot-Engine erlaubt ist** |

**Empfehlung:** Zuerst Methode und Auswertungsziel entscheiden; Implementierung danach.

---

## Gebündelte Entscheidungsbitte an den PO

Bitte je Bereich wählen:

1. **Social:** Free Position (+ Booster-Zeile) / eigene Engine / später  
2. **Events Off-Air:** Free Position / Festpreis-Liste / später  
3. **Barter:** Free Position / Spot-Average / eigene Logik / später  
4. Ob Tag-1 alle vier Social-Medien und alle Event-Kombis umfasst  

Keine erneute Abfrage von SOC-001…006 / EVT-001 (bleiben gültig).
