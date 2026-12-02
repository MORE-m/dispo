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
| Feature-HEAD | siehe Tip nach CI-Fix (TypeScript/`vp check`/Screenshots) |
| Merge-Base mit main | `e411a20` |
| Draft-PR | https://github.com/MORE-m/dispo/pull/287 |
| Verhältnis zu main | up-to-date mit `origin/main` (`e411a20`); PR #286-Arbeit unberührt |

Kern-Commits: `01ac239` Kern → `26597c5` Wizard/Dispo/MDT → `e1778e4` Admin/E2E/Dispo-Adoption → `0d91ae1` Merge main → `b317d54` Schema 2.1.0 → `181effb` no-base-to-string → Tip: ProductionLine-/Wizard-Typen.

## B. Funktionsumfang je Auftragsteil

| Teil | Implementiert | Automatisiert verifiziert | Offen / Blocker |
|---|---|---|---|
| A Wizard/Calculator | ja | Feature + E2E (3/3 lokal) | – |
| B Persistenz-Roundtrip | ja | Feature (inkl. Edit-Props) | – |
| C Dispo-Übernahme | ja | Feature + E2E | – |
| D Kaufmännisch | getrennt ausgewiesen | Engine/Feature | Vertragslücke: Weiterberechnung Zusatzkosten ohne Vertragsgrundlage fail-closed |
| E MDT | Schema 2.1.0 Exporter/Importer/Familie `social` | Feature-Export/Import/Receipt | Slice-7 Preisstatus nur falls nötig (Aktivitäts-/Gültigkeitszustand im Inhalts-Apply) |
| F Admin | CRUD/Preise/Rechte | Feature-Lifecycle | – |
| G Config | Repairer Dry-Run | Report `would_change=4`, `applied=0` | kein Apply |
| H Tests | Unit/Feature/Admin/MDT/E2E/Frontend | lokal grün | CI-Lauf auf finalem HEAD (ci/mysql/e2e-spt008) |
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
- Playwright `playwright.po-social-media-wp-p2-03.config.ts` (lokal 3/3)  
- Vitest Dispo-Adoption-Display  
- CI-Gates: `ci` / `mysql` / `e2e-spt008` (+ Social-E2E-Step)  
- Vorheriger Run `46902520132` @ `0d91ae1`: e2e-spt008 PASS; ci (Format) + mysql (Receipt 2.0.0) FAIL → behoben in `b317d54`

## G. Gesamtprojekt

- Masterplan **1.8.1**, Matrix Social-Abschnitt aktualisiert  
- Lokal **nicht buchbar** bis Migration + Config-Apply + Stammdaten  
- Screenshots Admin: `admin-service-types.png`, `admin-prices.png`  
- **Merge-Empfehlung:** Draft belassen bis CI auf finalem HEAD grün und PO-Abnahme  
- **Genau ein nächster Schritt:** CI auf finalem Feature-HEAD grün bestätigen, danach PO-Abnahme (Screenshots) und Merge-GO  

## STOP

Kein Merge #287 · kein Eingriff #286 · kein Deployment · kein Config-Apply · keine realen Preise.
