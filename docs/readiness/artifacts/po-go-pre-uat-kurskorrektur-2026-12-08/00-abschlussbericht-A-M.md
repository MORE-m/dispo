# Abschlussbericht A–M – PO-GO Kurskorrektur 08.12.2026

**Stand:** 08.12.2026  
**Basis-SHA:** `1192abe65a148dc965175605c159f633e4ed3c2c`  
**Masterplan:** `1.9.11`  
**STOP:** Merge und operativer Staging-Cutover nur mit gesammelter PO-Freigabe.

---

## A. Repository- und Masterplan-Stand

| Item | Ist |
|---|---|
| `origin/main` | `1192abe…` (PR #305 MERGED) |
| Phase 2/3 | lokal `ACCEPTED` (06.12.2026) – Baseline unverändert |
| Matrix | READY 285 / NA 137 / n=422 – **nicht** pauschal zurückgesetzt |
| Phase 4 | `IN_PROGRESS` – Erstbefüllung jetzt per Clone (PO-08), nicht MDT-Apply |
| Phase 5 | `OPEN` – erst nach Cutover + Abnahme |
| OA/S7-PO-04 | **nicht behoben** (Clone umgeht Guard; bleibt Prüfpunkt) |

Lokale Doku-Änderungen in `dispo-main` geschützt; führende Docs im PR `docs/po-08-pre-uat-clone-masterplan`.

---

## B. Online-Audio-Targeting (OA-TARGETING-01) + Dezimalstellen

| | |
|---|---|
| **Ursache** | Server-Engine addiert Listen-Aufschläge korrekt (absolute TKP-Punkte). Anzeige fiel während Preview-Debounce auf veraltete Saved-Totals zurück; `formatTkpDisplay` zeigte 4 Stellen + „€“. |
| **Betrifft Invest?** | Normal-TKP: ja bei korrekter Preview/Save (Engine OK). Festpreis: Aufschläge nur Referenz, N/N unverändert (Vertrag). Stale-Anzeige wirkte wie Rechenfehler. |
| **Implementiert** | Draft-Σ-Metriken + 2 Dezimalstellen ohne €; Admin-Label „TKP“ | PR [#306](https://github.com/MORE-m/dispo/pull/306) |
| **Tests** | Vitest 39/39 (oa-tkp-wizard + editor); OaTkpNormalEngine PHPUnit 16/16 |
| **Bestandsschutz** | Formel/Semantik unverändert; keine Prozent-Aufschläge eingeführt |
| **Offen** | Browser-Smoke auf gemergtem Stand; Festpreis-Dispo-Hinweis optional |

Soll/Ist-Beispiel (Listen-TKP 56, DMP +25): Final-TKP 81,00; Impressions 100.000 → Media-Brutto 8.100,00 € (vor Rabatt/AE).

---

## C. Individuelle Positionsrabatte (CALC-DISCOUNT-01)

| | |
|---|---|
| **Ursache** | Bereits vollständig (Backend + Wizard-Konditionen + Snapshots + Dispo) |
| **Vertrag** | Positionsrabatte sequenziell, danach Auftragsrabatte; effektiver Nachlass multiplikativ; `is_discountable` / Social hard off |
| **Implementiert** | Kein neuer Code nötig – **VERIFIED existing** |
| **Offen** | PO-Sichtprüfung Multi-Werbemittel; keine Vertragsänderung |

---

## D. Social-Admin-Konfiguration (SOCIAL-CONFIG-01/02)

| | |
|---|---|
| **Implementiert** | Zusatzbereich-Policies + Booster-Preislisten | PR [#309](https://github.com/MORE-m/dispo/pull/309) erwartet |
| **Admin** | `/administration/social-zusatzbereiche`, `/administration/social-booster-betraege` |
| **Default** | ohne Config = alles optional (wie bisher); keine erfundenen Beträge |
| **S4** | 1500 N/N / media_gross 800 – Regression PASS in Tests |
| **Offen** | Mischregeln, Auto-vs-Button, MDT-Whitelist später |

---

## E. SWF-Zeitschienen (SWF-SCHEDULE-01)

| | |
|---|---|
| **Implementiert** | Admin + Average-Auswahl + Abweichungsmarkierung | PR erwartet |
| **Calendar** | **zurückgestellt** – kein bestehender Preisvertrag; Entscheidungsvorlage mit Option A/B/C |
| **Bestandsschutz** | Spot Classic, Sparse-Stunden, historische Pläne unverändert |
| **Offen** | Calendar-Formel (Empfehlung A = Ø wie Average); Produktiv-Zeitschienen liefern |

---

## F. Kunde im Dispoauftrag (DISPO-CUSTOMER-01)

| | |
|---|---|
| **Implementiert** | Nachtragen nur wenn kein Kunde vorhanden; Draft; CRM-Picker | PR [#308](https://github.com/MORE-m/dispo/pull/308) |
| **Bestandsschutz** | Vorhandener Kunde gesperrt; Calc-Snapshot nicht rückwirkend; Freigabe/Sperren unverändert |
| **Offen** | Freitext→CRM-Umstellung? |

---

## G. Automatischer Kampagnenzeitraum (CAMPAIGN-PERIOD-01)

| | |
|---|---|
| **Dispo** | Derived earliest/latest bereits auf main (DSP-DCP-001) – **VERIFIED** |
| **Calculator** | Kopf-Zeitraum bewusst entfernt (PO-UX-01/PR5) – Auto-Derive wäre Vertragsbruch |
| **Offen** | Will PO Calc-Gesamtzeitraum trotz PO-UX-01? Sonst Beleg Dispo-Derived reicht |

---

## H. Mediaberater (DISPO-ADVISOR-01)

| | |
|---|---|
| **Implementiert** | `advisor_id` ≠ `created_by_id`; Draft-Dropdown aktive Admin/Vertrieb/GF | PR [#308](https://github.com/MORE-m/dispo/pull/308) |
| **Rechte** | Policy hängt an Creator/Rolle – Advisor-Wechsel ändert keine Zugriffsrechte |
| **Nebenwirkung** | Vertriebs-Rückfrage geht an aktuellen Advisor (bestehend) |
| **Offen** | Rollenliste; Suchfeld bei vielen Nutzern |

---

## I. UI-Aktualität und Validierung

| Finding | Status |
|---|---|
| UI-VALIDATION-01 | Implementiert – PR [#307](https://github.com/MORE-m/dispo/pull/307) |
| UI-STALE-01 | **Nicht zuverlässig reproduziert** (SPA Remount OK); Diagnose-Empfehlung statt Cache abschalten |

---

## J. PRs, CI und Browser-Abnahmen

| PR | Branch | Scope |
|---|---|---|
| [#306](https://github.com/MORE-m/dispo/pull/306) | `fix/pre-uat-01-oa-targeting-decimals` | OA Targeting + Dezimalstellen |
| [#307](https://github.com/MORE-m/dispo/pull/307) | `fix/pre-uat-04-ui-validation` | Verfrühte Validierung |
| [#308](https://github.com/MORE-m/dispo/pull/308) | `feat/pre-uat-03-dispo-customer-advisor` | Dispo Kunde + Advisor |
| (folgt) | `feat/pre-uat-02-social-config` | Social Config |
| (folgt) | `feat/pre-uat-02-swf-schedules` | SWF Zeitschienen |
| (folgt) | `docs/po-08-pre-uat-clone-masterplan` | Masterplan + Clone |

**Kein Merge ohne PO-GO.** Browser-Vollworkflows nach Merge auf Abnahmeinstanz `127.0.0.1:8091`.

---

## K. Bereinigte Datenbankkopie / Restore-Generalprobe

Vorbereitung unter `docs/readiness/artifacts/po-go-p4-initial-clone-2026-12-08/` + `scripts/p4-initial-clone/`.

- Quelle `dispo_mat_core` → Ziel `spn26jz7_dispo_staging`
- 83 Tabellen klassifiziert (TRANSFER / STRIP / PRESERVE)
- Skripte dry-run + Guards gegen Core/Staging-Live
- **Nichts ausgeführt** (kein Clone, kein Staging-Restore)

CRM: PK-Räume kollidieren → Empfehlung CRM `exclude` + regulärer Import.

---

## L. Cutover-Runbook und Security

Runbook C0–C8 + Rollback in `04-cutover-runbook.md`. Security-Prep in `05-security-gates.md` (robots/noindex, APP_ENV, Debug, Mail=log). **Keine operativen Staging-Änderungen.**

---

## M. Gesammelte PO-Entscheidungsvorlage

### Kaufmännisch / Produkt

1. **SWF-Calendar × Zeitschiene:** A Ø wie Average (Empfehlung) / B Stundenverteilung / C Anzahl×Stunden (ausgeschlossen)
2. **Social-Mischregeln** bei mehreren Leistungsarten + Booster-Vorbefüllung Button vs. Auto
3. **Calc-Kampagnenzeitraum:** trotz PO-UX-01 wieder einführen? (Empfehlung: nein, Dispo-Derived belassen)
4. **Dispo-Kunde:** Freitext→CRM nachträglich? (Empfehlung: nein in V1)
5. **Advisor-Rollenliste** bestätigen

### Clone / Staging (D-01…D-08)

| ID | Empfehlung |
|---|---|
| D-01 Cutover-Variante | Tabellenersatz in Transaktion |
| D-02 CRM | `exclude` + Import |
| D-03 OA-Status | 1:1 kopieren mit schriftlicher Risikoakzeptanz; S7-PO-04 **nicht** als behoben |
| D-06 social_price_lists Drift | lokale Testzeile entfernen |
| D-08 Indexierung | robots + noindex vor Cutover |

### Empfohlener nächster operativer Schritt (genau einer)

**PO-Review + Merge-GO für die Pre-UAT-PRs (#306–#308 zuerst; Social/SWF/Docs nach Review), danach isolierte Clone-Generalprobe lokal – kein Staging-Cutover.**

---

## Finding-Kurzmatrix

| Finding | Status |
|---|---|
| OA-TARGETING-01 | Fix PR #306 |
| OA 2 Dezimalstellen | Fix PR #306 |
| CALC-DISCOUNT-01 | VERIFIED existing |
| SOCIAL-CONFIG-01/02 | Feature-Branch/PR |
| SWF-SCHEDULE-01 | Average shipped; Calendar PO |
| DISPO-CUSTOMER-01 | Feature PR #308 |
| CAMPAIGN-PERIOD-01 | Dispo VERIFIED; Calc bewusst out |
| DISPO-ADVISOR-01 | Feature PR #308 |
| UI-VALIDATION-01 | Fix PR #307 |
| UI-STALE-01 | Nicht reproduziert |
| WP-P4-INITIAL-CLONE | READINESS Docs/Scripts |
| OA-Aktivierungsblocker | offen / nicht behoben |
