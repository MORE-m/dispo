# WP-P2-07 – Gezielter UI-/Workflow-Abschluss

**Datum:** 2026-12-06  
**Code-Stand Abnahmeinstanz:** `bbaae887…` (Produkt unverändert)  
**Evidenz-Branch HEAD:** folgt in PR #305  
**Maßgeblicher Browserlauf:** `browser-ui-closure-run.log` · `browser-results.json` (**15/15 PASS**)  
**DB:** `dispo_mat_core_po_wp_p2_07_abnahme` · Port 8091 · Frontend-Build 2026-12-06 15:17

Historische Soft-PASS-Läufe (u. a. „Produktion nicht angeboten“, „keine Leistungsart“) bleiben als überholte Evidenz erhalten (`browser-results-historical-*.json`, frühere Logs).

---

## A. Social-Picker (F-UI-03)

**Ursache: Testfehler, kein Produktfehler.**

1. `selectFirstSocialService()` wartete nur auf `option.count > 0` (Platzhalter reicht) und kehrte bei leerer Async-Metadatenantwort mit `false` zurück.
2. AT-14 wertete `false` als Hinweis und vergab trotzdem **PASS**.

Produkt: `SocialPricingMetadataService` liefert aktive Leistungsarten **ohne** Standardpreisliste. Diagnose RH×Facebook: 5 Typen, 0 Preise → Individualpreis möglich.

## B. Social Browsernachweis

| Nachweis | Ergebnis |
|---|---|
| 15 Inventar×Medium | **PASS** (`AT-14-COMBOS`) – FB 5 / IG 5 / IGI 4 / TT 3 |
| Facebook Workflow + Paket/Booster/Zusatz | **PASS** (`AT-14-FB`) Save/Reopen/Dispo |
| Instagram / Influencer / TikTok | **PASS** (`AT-14-IG/IGI/TT`) |

## C. Spotproduktion (F-UI-PROD)

**Ursache: Testfehler, kein Produktfehler.**

Produktion-UI sitzt auf Wizard-Schritt **3. Konditionen** (`ProductionLinesEditor`). Der alte Test suchte `production-add-0` auf Schritt 2 und akzeptierte „nicht angeboten“.

## D. AT-01 Browser inkl. 600 / 23.448

**PASS:** Radio Hamburg · Werbespot · Average · 2027 · Rabatt 20 % · AE 15 % · Spotproduktion qty 1 · Listenpreis 600 · Gesamt **23.448** · Save/Reopen/Edit/Dispo.

## E. Obligatorische PASS-/FAIL-Kriterien

- Fehlende Leistungsart → **FAIL** (kein Soft-PASS).
- Fehlende Produktion im Pflichtfall → **FAIL**.
- Deaktivierter Speichern-Button im Pflicht-Save → **FAIL** (`saveCalculationMandatory`).
- Playwright-Exit scheitert bei `FAIL`-Fällen im Report.

## F. OA AT-08

**PASS:** MORE-Kombi Online Audio · Pre-Stream · 2027 · Listen-TKP **56** · 100 000 Imp · Basis 56 · N/N **5.600** · Save/Reopen/Dispo.  
Zusätzlich CI-E2E `po-calc-tkp-1d4d` / `po-calc-tkp-d3d4` als Vertragspfad.

## G. AT-18–20

| Thema | Nachweis |
|---|---|
| Reguläre Freigabe / Ablehnung | `tests/e2e/dispo-order-approval.spec.ts` |
| Sonderfreigabe | `dispo-order-approval.spec.ts` + `po-auth-special-approve-smoke.spec.ts` |
| Revision | `dispo-order-revision.spec.ts` |
| Rückfrage/Antwort | `bl-p8-02b-sales-inquiry.spec.ts` |
| Kundenbestätigung | `bl-p8-02c` + `bl-p9-01a` |
| Materialupload | `bl-p9-01b` + OA `po-calc-tkp-d3d4` Material |
| Status/Storno/Abschluss | `bl-p8-02a/d/e` |
| Abnahmeinstanz | `AT-18-20-MAP`: Statusbadge sichtbar; Aktionen statusabhängig (0 im Stichprobenauftrag) |

## H. Produktkorrekturen

**Keine.** Nur Testharness/Assertions und Evidenz.

## I. PRs

Evidenzfortschreibung in **PR #305** (kein Feature-PR nötig).
