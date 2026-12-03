# Lieferliste Social-Media-Datenpflege (WP-P2-03)

**Zweck:** Konkrete Angaben, die der PO / Fachbereich für die spätere Pflege liefern muss.  
**Keine Preise oder Angebote erfinden.**

## 1. Plattformen / Werbemittel (Katalog vorhanden)

| Medium-Code | Anzeigename | Buchungskennzeichen (Matrix) |
|---|---|---|
| `online_facebook` | Online Facebook | US (laut Katalog; Matrix verifizieren) |
| `online_instagram` | Online Instagram | US |
| `online_instagram_influencer` | Online Instagram (Influencer) | UI |
| `online_tiktok` | Online TikTok | US |

## 2. Betroffene Inventare

Pro gewünschter Buchbarkeit: Inventar-Code × Social-Medium mit aktiver `inventory_medium_rule` inkl. Buchungskennzeichen und Einplanung.

## 3. Leistungsarten (Admin: Social-Leistungsarten)

Je Zeile:

- Stabiler Schlüssel (`code`)
- Anzeigename
- Beschreibung (optional)
- Zugeordnetes Social-Medium
- Einheit (`piece` / `package` / `hour` / `day` / `other`)
- Sortierung
- Aktiv ja/nein

Beispiele nur als Orientierung (keine freigegebenen Angebote): Story, Reel, Post, Video.

## 4. Standardpreise (Admin: Social-Preise)

Je Zeile:

- Inventar
- Leistungsart (impliziert Medium)
- Preisjahr
- Standard-Einzelpreis
- Status (Entwurf → aktiv)

## 5. Optionale Produktions-/Zusatzkostentypen

Bereits im Enum vorbereitet (PRO-003 / S04):

- Social-Media-Produktion
- Fremdkosten
- Influencer-Kosten
- Sonstiges

Reguläre Listenpreise nur wenn Fachbereich liefert; sonst freie Erfassung laut Vertrag.

## 6. Planungshinweise / Pflichtfelder

Über dynamische Feldsets + Assignments an Social-Medien (`calculation` / `dispo_order` / `both`).  
Keine fest verdrahteten Plattformfelder.

## 7. Pflegewege (nach Merge + Config-Apply)

1. Admin → Social-Leistungsarten anlegen  
2. Admin → Social-Standardpreise je Inventar/Jahr  
3. Kombinationstabelle: Buchungskennzeichen US/UI prüfen  
4. Config-Repair Dry-Run `dispo:repair-social-media-media` → separates PO-GO für Apply  
5. Stammdatentransfer lokal → Staging (nach Exporter-/Importer-Vervollständigung)

## 8. Bewusst später

- Reale Preise 2027
- Operativer Config-Apply
- Staging-Transfer Apply
