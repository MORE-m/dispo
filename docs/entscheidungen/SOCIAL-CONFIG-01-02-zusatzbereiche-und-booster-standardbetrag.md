# SOCIAL-CONFIG-01 / SOCIAL-CONFIG-02 – Social-Zusatzbereiche und Booster-Standardbetrag

**Status:** implementiert im Branch `feat/pre-uat-02-social-config` (nicht gemergt, kein Commit)  
**Basis:** P2-PO-02 / S01–S07, SOC-001…006, `docs/entscheidungen/P2-PO-02-S01-S07-social-media.md`  
**Nicht berührt:** `SocialMediaEngine`-Rechenlogik (Medien/Booster/Zusatz), 17 Social-Leistungsarten, Rabatt-/AE-Sperre.

## SOCIAL-CONFIG-01 – Zusatzbereiche konfigurieren

### Steuerbare Bereiche (`SocialAddonKey`)

| Schlüssel | Fachlich |
|---|---|
| `booster` | Booster (S03) |
| `influencer_groups` | Influencer-Unterpositionen (SOC-003) |
| `social_media_production` | Zusatzkostenart Social-Media-Produktion |
| `influencer_production` | Zusatzkostenart Influencer-Kosten |
| `external_costs` | Zusatzkostenart Fremdkosten |
| `other` | Zusatzkostenart Sonstiges |

Zusatzkostenarten verwenden die bestehenden `ProductionType`-Werte; es gibt kein neues Vokabular.

### Zustände

`hidden` (ausgeblendet) · `optional` · `required` (Pflicht) · „Erben“ (kein gespeicherter Zustand, Eintrag wird entfernt).

**Kompatibler Default ohne Konfiguration: `optional`** – das Verhalten ist identisch zu vorher (alles wird angeboten).

### Ebenen und Auflösung (`social_addon_policies`)

Je Zeile: Social-Medium (Pflicht) · Inventar (optional) · Leistungsart (optional) · Zusatzbereich · Zustand.
Spezifischster Eintrag gewinnt:

1. Medium × Inventar × Leistungsart
2. Medium × Leistungsart
3. Medium × Inventar
4. Medium (Default je Social-Medium)
5. Kompatibler Default `optional`

Mehrere Leistungsarten in einer Position: der **stärkste** Zustand gewinnt (Pflicht > Optional > Ausgeblendet; „ausgeblendet“ nur, wenn alle ausgeblendet sind).

### Kalkulator-Verhalten

- Ausgeblendete Bereiche werden für neue Positionen nicht angezeigt; optionale bleiben hinzufügbar; Pflichtbereiche sind markiert („Pflicht“, Hinweis bei fehlender Zusatzkostenart).
- Die Anzeige reagiert live auf die gewählte Leistungsart (Metadaten-Endpunkt `kalkulationen/social/pricing-metadata` liefert je Leistungsart den aufgelösten Zustand).
- **Nichts wird still verworfen:** Wird ein bereits erfasster Bereich durch Leistungsart-Wechsel/Admin-Änderung „ausgeblendet“, bleibt er sichtbar mit Hinweis und Button zum Entfernen. Der Server verwirft nie automatisch.

### Serverseitige Validierung (`SocialAddonPolicyService::assertPayloadAllowed`, im `SocialMediaWriterPositionResolver`)

| Fall | Regel |
|---|---|
| `hidden`, neue Position | Neu erfasster Inhalt wird mit 422 abgelehnt |
| `hidden`, bestehende Position | Bestand darf bestehen bleiben, aber nicht anwachsen; bewusst Entferntes kann nicht wieder ergänzt werden |
| `required`, neue Position | Booster: Betrag > 0; Influencer-Unterpositionen: ≥ 1; Zusatzkostenart: ≥ 1 Zeile |
| `required`, bestehende Position | nur, wenn sie den Bereich bereits enthält (**keine rückwirkende Pflicht**) |

Historische Kalkulationen und Dispo-Aufträge bleiben unverändert (Dispo-Übernahme kopiert die Kalkulation, keine neue Prüfung).

### Warum nicht Feldkonfiguration (Fieldsets) / Regeltabelle erweitern?

- Field definitions/fieldsets steuern *dynamische Zusatzfelder* mit Snapshot-Freeze je Kalkulation; Booster/Influencer/Zusatzkosten sind strukturierte Komponenten mit eigener Persistenz, keine Felder.
- `inventory_medium_rules` ist Teil des eingefrorenen Stammdatentransfer-Vertrags (MDT 2.x) und der Kombinationstabellen-Pflege (BL-P2-02/ALLONGE); eine Erweiterung wäre ein größerer Eingriff mit Rückwirkung auf Import/Export.
- Gewählt: eine kleine Tabelle, die die vorhandenen Entitäten (Social-Medium, Inventar-Medium-Kombination, `social_service_types`) als Scope referenziert, mit **einer** Admin-Seite für alle drei Ebenen.

## SOCIAL-CONFIG-02 – Booster-Standardbetrag

### Semantik (verbindlich dokumentiert)

Der Booster-Standardbetrag ist der **einmalige Booster-Gesamtbetrag je Position** – nicht je Tag, nicht je Einheit/Leistungszeile. Es gibt im bestehenden Vertrag (S03, SOC-004/006, Engine) keinen Mengenbezug des Boosters. Der Booster bleibt additiv im Kundeninvestment (`nn_invest`), nie in `media_gross`, nicht rabatt-/AE-fähig.

### Architektur (`social_booster_price_lists`)

Spiegelt Aufbau und Versionierung der Social-Standardpreise (`social_price_lists`): Inventar × Medium × Preisjahr × optional Leistungsart × Revision, Status `draft → active → archived`, `lock_version`, Aktivierung archiviert den Vorgänger im selben Scope, Audit-Ereignisse. Es werden **keine Beträge angelegt**.

Auflösung im Kalkulator (`SocialBoosterPricingService`): aktive Liste je Inventar/Medium/Jahr;
Leistungsart-spezifischer Betrag, wenn alle in der Position vorkommenden Leistungsarten mit spezifischem Betrag denselben Betrag haben; sonst allgemeiner Betrag (ohne Leistungsart); sonst **kein Standard → freie Eingabe**.

### Kalkulator-Verhalten

- Standardbetrag wird angeboten („Standard übernehmen“); er wird **nicht automatisch eingetragen** (keine stillen Kosten).
- Kennzeichnung: *Standardbetrag* · *Individuell (Standard: X)* · *Kein Standardbetrag hinterlegt – freie Eingabe*.
- Override jederzeit möglich; Betrag ist immer Eingabe, der Server rechnet unverändert mit dem eingegebenen Betrag.

### Persistenz / Historie

`calculation_position_social_boosters` und `dispo_order_position_social_boosters` erhalten nullable `price_source` (`admin_list|individual`), `list_amount`, Listen-Snapshot (Version/Jahr/Revision, Kalkulation zusätzlich Listen-ID). Bestehende Zeilen bleiben `NULL` (historisch). Wird ein gespeicherter Booster unverändert erneut gespeichert, bleibt sein Snapshot erhalten – eine spätere Admin-Änderung des Standardbetrags mutiert ihn nicht.

## Wo administriert der PO?

Administration → Hub:

- **Social-Zusatzbereiche** (`/administration/social-zusatzbereiche`)
- **Social-Booster-Standardbeträge** (`/administration/social-booster-betraege`)

## Offene Entscheidungen (PO)

1. **Konkrete Konfiguration/Beträge:** Welche Zusatzbereiche je Medium/Inventar/Leistungsart ausgeblendet/Pflicht sind und welche Booster-Standardbeträge gelten – bewusst nicht vorbelegt.
2. **Mischpositionen:** Regel „stärkster Zustand gewinnt“ und „Konflikt verschiedener Spezial-Boosterbeträge → allgemeiner Betrag“ sind sichere Defaults, PO-Bestätigung ausstehend.
3. **Pflicht-Booster:** „Pflicht“ bedeutet Betrag > 0 (nicht „Booster darf 0 sein, aber muss erfasst werden“).
4. **Keine rückwirkende Pflicht** für bestehende Positionen ohne den Bereich – PO-Bestätigung.
5. **Stammdatentransfer:** `social_addon_policies` und `social_booster_price_lists` sind nicht Teil des MDT-2.x-Vertrags (Whitelist unverändert). Für Phase-4-Übernahme müssen sie manuell gepflegt oder per MDT-Vertragserweiterung (eigene Entscheidung) übertragen werden.
6. **Booster-Standard automatisch vorbelegen** statt per Button anbieten – derzeit bewusst nicht.

## Tests

PHPUnit: `SocialAddonConfigPureLogicTest`, `SocialAddonConfigTest`, `SocialBoosterStandardPriceTest` (inkl. Social-S4-Referenzfall 800+150+200+100+250 = 1.500 in fünf Konfigurationsszenarien), `SocialConfigAdminTest`.
Vitest: `social-addon-policy.test.ts`, `social-media-editor.test.tsx`.
