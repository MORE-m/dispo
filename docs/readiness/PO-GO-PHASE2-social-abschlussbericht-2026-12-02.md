# WP-P2-03 Social Media – Abschlussbericht (Draft-PR #287)

**Datum:** 2026-12-02  
**Phase 2:** `IN_PROGRESS` – kein ACCEPTED  
**STOP:** kein Merge, kein Apply, keine realen Preise/Migrationen

## A. Repository

| Feld | Wert |
|---|---|
| Base-SHA (Branch-Start) | `d8a3a23` |
| Aktuelles origin/main | `e411a20` (PR #286/#288 gemerged; Feature enthält Merge) |
| Branch | `feat/wp-p2-03-social-media` |
| Worktree | `dispo-wt-wp-p2-03-social-media` |
| Feature-HEAD (CI-verifiziert) | `83222aa` |
| Tip (Docs 1.8.2) | `c393e1c` |
| Merge-Base mit main | `e411a20` |
| Draft-PR | https://github.com/MORE-m/dispo/pull/287 |
| CI-Run (funktional final) | https://github.com/MORE-m/dispo/actions/runs/46928209706 (`ci`/`mysql`/`e2e-spt008` SUCCESS @ `83222aa`) |
| Verhältnis zu main | up-to-date mit `origin/main` (`e411a20`); PR #286-Arbeit unberührt |

Kern-Commits: `01ac239` Kern → `26597c5` Wizard/Dispo/MDT → `e1778e4` Admin/E2E → `0d91ae1` Merge main → CI-Fixes → `83222aa` Playwright-Ignore.

## B. Funktionsumfang je Auftragsteil

| Teil | Implementiert | Automatisiert verifiziert | Offen / Blocker |
|---|---|---|---|
| A Wizard/Calculator | ja | Feature + E2E + CI | – |
| B Persistenz-Roundtrip | ja | Feature (inkl. Edit-Props) + CI | – |
| C Dispo-Übernahme | ja | Feature + E2E + CI | – |
| D Kaufmännisch | getrennt ausgewiesen | Engine/Feature | Vertragslücke: Weiterberechnung Zusatzkosten ohne Vertragsgrundlage fail-closed |
| E MDT | Schema 2.1.0 Exporter/Importer/Familie `social` | Feature + CI (Receipt 2.1.0) | Slice-7 Preisstatus nur falls nötig (Aktivitäts-/Gültigkeitszustand im Inhalts-Apply) |
| F Admin | CRUD/Preise/Rechte | Feature-Lifecycle + CI | – |
| G Config | Repairer Dry-Run | Report `would_change=4`, `applied=0` | kein Apply |
| H Tests | Unit/Feature/Admin/MDT/E2E/Frontend | CI grün @ `83222aa` | – |
| I Screenshots | isolierte E2E-Artefakte | `docs/readiness/artifacts/wp-p2-03-social/` (6 Stück) | – |

## C. Wizard und Calculator

Vollständiger Workflow: Inventar → Social-Medium → Leistungen → Standard-/Individualpreis → Booster → Zusatzkosten → Speichern → Wiederöffnen.

Screenshots: `calc-multi-lines.png`, `calc-booster-extras.png`, `calc-reopened.png`.

## D. Persistenz und Dispo

- Reload-Props über `payloadFromCalculation` inkl. Social-Kinder  
- Dispo-Spiegelkinder + `productionLines()`  
- Frontend-Klassifikation `social_media` für Adoption-Dialog  
- Historische Preisstabilität Feature-getestet  
- Screenshot: `e2e-dispo-order.png`

## E. Master Data Transfer

- Stammdaten: Leistungsarten + Social-Preislisten (Schema **2.1.0**)  
- Bewegungsdaten excluded  
- Exporter/Importer/Whitelist/DATA_FILES/Fingerprint-Familie `social`  
- ApplyReceipt-Assertion an `SCHEMA_VERSION` gebunden  

## F. Qualitätssicherung

- Pest Social Feature/Admin/MDT/Unit  
- Playwright `playwright.po-social-media-wp-p2-03.config.ts` (isoliert; aus Default-Smoke ausgeschlossen)  
- Vitest Dispo-Adoption-Display  
- CI-Gates final: **`ci` SUCCESS · `mysql` SUCCESS · `e2e-spt008` SUCCESS** (Run `46928209706` @ `83222aa`)

## G. Gesamtprojekt

- Masterplan **1.8.2**, Matrix Social-Abschnitt aktualisiert  
- Lokal **nicht buchbar** bis Migration + Config-Apply + Stammdaten  
- Screenshots Admin: `admin-service-types.png`, `admin-prices.png`  
- **Merge-Empfehlung:** Draft belassen bis PO-Abnahme (Screenshots) und explizites Merge-GO  
- **Genau ein nächster Schritt:** PO-Abnahme der sechs Screenshots und Merge-GO für PR #287  

## STOP

Kein Merge #287 · kein Eingriff #286 · kein Deployment · kein Config-Apply · keine realen Preise.
