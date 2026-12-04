# BAR-07 Anwenderauswertung – Abschluss (WP-P2-07)

**Datum:** 2026-12-04  
**Branch:** `feat/wp-p2-07-bar-07-anwenderauswertung`  
**Basis:** `origin/main` @ Merge #301

## Funktionsumfang

| Fläche | Änderung |
|---|---|
| Calc-Index `/kalkulationen` | Filter Gegengeschäft, Suche, Pagination, gefilterte + B-Summen |
| Dispo-Index `/dispoauftraege` | analog |
| Summenbasis | nur Positionen mit `booking_code = Gegengeschäft (B)` für B-Summen |
| Darstellung | Brutto / Netto / N/N als kalkulierter Werbewert |

## Nicht geändert

- Kaufmännische Engine / BAR-04-A
- Preise, Social-Stammdaten, Sondersendung, Masterplan außer BAR-07-Status
- REP-Modul / neue Reporting-Plattform
- Reale Datenbanken / Applies / Deployments

## Nachweise

- Feature: `tests/Feature/Overview/Bar07TradeTypeOverviewTest.php`
- Frontend: `resources/js/components/overview-trade-type-panel.test.tsx`
- Browser: `npm run test:e2e:bar07` → Screenshots unter `docs/screenshots/bar-07/`
- CI-Ziel: `ci` / `mysql` / `e2e-spt008` (kein Merge ohne Freigabe)

## Review A–D (04.12.2026)

| Punkt | Ergebnis |
|---|---|
| A Kaufmännische Werte | PASS – Brutto/Netto = Medien-Werbewert; N/N = bestehendes Positions-`nn_invest` (kann Produktion enthalten); keine neue Logik |
| B Status/Revisionen | PASS – keine zusätzlichen Ausschlüsse; UI kennzeichnet alle sichtbaren Treffer inkl. Entwürfe/Ablehnungen/Stornos/Revisionen |
| C UI gemischt | PASS – gemischte Aufträge unter B sichtbar; Gegengeschäftssumme nur B-Positionen; Auftrags-N/N getrennt |
| D Qualität | Feature/Vitest übernommen; Browser-Suite in CI verdrahtet (`playwright.bar07.config.ts`); Status-Regressionstest ergänzt |

## Merge-Empfehlung

Review PASS; Merge nach grüner CI auf integriertem Feature-HEAD (main inkl. #302).
