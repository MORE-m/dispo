# P2-PO-02 / S01–S07 – Social Media (verbindlich)

**Status:** GO zur Implementierung (WP-P2-03 Social)  
**Datum:** 2026-12-02  
**Basis:** `docs/roadmap/GO-LIVE-MASTERPLAN.md`, `docs/readiness/PO-GO-PHASE2-social-architektur-2026-12-02.md`, SOC-001…006

## Verbindliche Entscheidungen

| ID | Entscheidung |
|---|---|
| **P2-PO-02** | Admin-Standardpreise **und** individuell vereinbarte Preise |
| **S01** | Plattform/Social-Werbemittel = übergeordnete Buchungsposition; Leistungen darunter. Keine Katalogmedien je Story/Reel/Post |
| **S02** | Leistungsarten flexibel im Admin (keine fest verdrahtete Liste) |
| **S03** | Booster separat: Betrag, Laufzeit, Planungshinweise; **nicht** Produktionskosten |
| **S04** | Optional getrennt: Social-Media-Produktion, Fremdkosten, Influencer-Kosten |
| **S05** | Leistungen ohne Admin-Standardpreis dürfen individuell kalkuliert werden |
| **S06** | Pflichtfelder/Planungshinweise über dynamische Feldkonfiguration |
| **S07** | Individuelle Preise erlaubt; Rabatt/AE für Social-Medienpreis deaktiviert; keine Sonderfreigabe allein wegen Standardpreis-Abweichung |

## SOC-001…006 (unverändert gültig)

- SOC-001 Festpreis pro Werbeelement  
- SOC-002 Pakete mit mehreren Elementen  
- SOC-003 Influencer als Unterpositionen  
- SOC-004/006 Medienpreis und Booster getrennt  
- SOC-005 Rabatt/AE initial aus  

## Ablösungen älterer offener Fragen

Die offenen Strukturfragen in `PO-GO-PHASE2-social-architektur-2026-12-02.md` §4 sowie die Social-Fragen in `PO-GO-SOCIAL-EVENTS-BARTER-1` werden durch **S01–S07** abgelöst. SOC-001…006 bleiben.

## Technische Zielarchitektur (Implementierung)

1. Kind/Profil/Methode: `social_media` (eigene Strukturkomponente; Geldberechnung über Commercial-/Free-Kern).
2. Stammdaten: `social_service_types`, `social_price_lists` (Familie `social`).
3. Bewegungsdaten: Social-Gruppen (Influencer), Leistungszeilen, Booster-Zeile; Zusatzkosten über erweiterte `production_lines` (PRO-003-Typen).
4. Preisquelle je Leistung: `admin_list` | `individual` inkl. Listen-Snapshot.
5. Transfer: neue Stammdatentabellen whitelisten; Calc/Dispo bleiben Bewegungsdaten.

## Dokumentierte Vertragslücke (bewusst offen)

**Zusatzkosten im Kundenpreis:** PRO-001…007 regeln Produktions-/Zusatzzeilen (Buchungskennzeichen S, initial nicht rabatt-/AE-fähig). Ob Boosterbudget in derselben kaufmännischen Summenzeile wie Medien-N/N ausgewiesen oder als reine Zusatzzeile neben Produktion steht, folgt dem bestehenden Production-Line-/Position-Total-Muster (Booster analog additiv, nicht rabatt-/AE-fähig, **nicht** als `production_type`). Keine neue steuerliche Behandlung.

## STOP

Kein Config-Apply, keine realen Preise, kein Merge ohne gesondertes PO-GO.
