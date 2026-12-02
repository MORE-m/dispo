# Phase 2 – Social Media Architektur (P2-PO-02)

**Status:** Architektur + verbleibende PO-Fragen (keine spekulative Vollimplementierung)  
**Datum:** 2026-12-02  
**Verbindlich:** P2-PO-02, SOC-001…006

## 1. Entschieden

- Admin-Standardpreise **und** individuell vereinbarte Preise müssen unterstützt werden.
- Medienpreis und Booster getrennt (SOC-004/006).
- Influencer als Unterpositionen (SOC-003).
- Pakete mit mehreren Elementen (SOC-002).
- Rabatt/AE initial aus (SOC-005 / Katalogflags); keine pauschale Freigabe.
- Keine Spotsekundenpreise zweckentfremden.
- Keine bloße Free-Position-Freischaltung, wenn Pakete/Booster/Influencer verloren gehen.

## 2. Ist-Zustand lokal

| Medium | Kind | Methoden | Rabatt/AE |
|---|---|---|---|
| `online_facebook` / `instagram` / `instagram_influencer` / `tiktok` | `spot_classic` inherit | keine (Kategorie `social_online` ohne Assignments) | 0 / 0 |

Keine Social-Preisfamilie, keine Booster-Zeile, keine Influencer-Unterpositions-Persistenz.

## 3. Empfohlene Zielarchitektur (noch nicht vollständig gebaut)

1. **Positionsmodell:** strukturierte Social-Position mit Elementzeilen (Menge × Einzelpreis) und optionalen Influencer-Unterzeilen.
2. **Preisquelle je Zeile:** `admin_list` | `individual` (nachvollziehbar, Snapshot-gebunden).
3. **Admin-Preise:** eigene Social-Preisfamilie (natürlicher Schlüssel: Inventar × Medium/Plattform × Leistungsart × Preisjahr) – **nur** wenn vorhandene Preisfamilien nachweislich nicht reichen; Transfer-Kompatibilität Pflicht.
4. **Booster:** separate Zeile/Feld, nicht Produktionskosten.
5. **Engine:** Free-Position-Kern für Geldbetrag wiederverwenden; Social-Struktur **darüber**, keine zweite Geldberechnungsengine.

## 4. Noch offene PO-Fragen (gebündelt)

1. Ist jede Katalogmedium-Zeile (Facebook/Instagram/…) = eine Buchungsposition, und Elementtypen liegen darunter – oder gibt es weitere Katalogmedien je Element?
2. Welche Leistungsarten/Einheiten gehören in die Admin-Preisliste Tag-1 (Story, Reel, Post, …)?
3. Booster: nur Betrag oder auch Kanal/Laufzeit-Felder?
4. Social-Produktion / Fremdkosten / Influencer-Kosten: Pflicht, optional, getrennte Produktionstypen?
5. Dürfen Leistungen ohne Admin-Standardpreis rein individuell angeboten werden (Tag-1)?
6. Dispo-Pflichtfelder und Planungshinweise je Plattform?

**Keine Preise erfinden.** Preise 2027/Social folgen Phase 3 nach PO-Lieferung.

## 5. Bewusst nicht umgesetzt in diesem Slice

- Kind-Umschaltung der Social-Medien auf `free_position`
- Neue Social-Preistabellen / Migrationen
- Wizard-UI für Pakete/Influencer/Booster
- Apply auf `dispo_mat_core`
