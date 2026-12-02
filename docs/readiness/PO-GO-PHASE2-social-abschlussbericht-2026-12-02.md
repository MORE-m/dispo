# WP-P2-03 Social Media – Abschlussbericht (Draft-PR #287)

**Datum:** 2026-12-02  
**Phase 2:** `IN_PROGRESS` – kein ACCEPTED  
**STOP:** kein Merge, kein Apply, keine realen Preise/Migrationen

## A. Repository

| Feld | Wert |
|---|---|
| Base-SHA (Branch-Start) | `d8a3a23` |
| Aktuelles origin/main | `6d53287` (nach PR #297 Contest-Evidenz; Feature enthält Merges) |
| Branch | `feat/wp-p2-03-social-media` |
| Worktree | `dispo-wt-wp-p2-03-social-media` |
| Feature-HEAD | `c31e458` |
| Draft-PR | https://github.com/MORE-m/dispo/pull/287 |
| CI-Run (final) | https://github.com/MORE-m/dispo/actions/runs/46955774443 (`ci`/`mysql`/`e2e-spt008` SUCCESS) |
| Verhältnis zu main | up-to-date inkl. Barter/`1.9.0` und Contest-Evidenz/`1.9.1` |

Kern: `01ac239` → Wizard/Dispo/MDT → Admin/E2E → CI-Fixes → `83222aa` → Main-Merges Barter/Contest → `c31e458`.

## B. Funktionsumfang je Auftragsteil

| Teil | Implementiert | Automatisiert verifiziert | Offen / Blocker |
|---|---|---|---|
| A Wizard/Calculator | ja | Feature + E2E + CI | – |
| B Persistenz-Roundtrip | ja | Feature + CI | – |
| C Dispo-Übernahme | ja | Feature + E2E + CI | – |
| D Kaufmännisch | getrennt ausgewiesen | Engine/Feature | Vertragslücke: Weiterberechnung Zusatzkosten ohne Vertragsgrundlage fail-closed |
| E MDT | Schema 2.1.0 | Feature + CI | Slice-7 Preisstatus nur falls nötig |
| F Admin | CRUD/Preise/Rechte | Feature + CI | – |
| G Config | Repairer Dry-Run | `would_change=4`, `applied=0` | kein Apply |
| H Tests | Unit/Feature/Admin/MDT/E2E | CI grün @ `c31e458` | – |
| I Screenshots | isolierte E2E-Artefakte | 6 Dateien unter `docs/readiness/artifacts/wp-p2-03-social/` | – |

## C. Wizard und Calculator

Inventar → Social-Medium → Leistungen → Standard-/Individualpreis → Booster → Zusatzkosten → Speichern → Wiederöffnen.  
Screenshots: `calc-multi-lines.png`, `calc-booster-extras.png`, `calc-reopened.png`.

## D. Persistenz und Dispo

Reload-Props inkl. Social-Kinder; Dispo-Spiegel + `productionLines()`; Frontend `social_media`; Screenshot `e2e-dispo-order.png`.

## E. Master Data Transfer

Stammdaten Leistungsarten + Social-Preislisten (Schema **2.1.0**); Bewegungsdaten excluded; Receipt an `SCHEMA_VERSION`.

## F. Qualitätssicherung

CI final: **`ci` · `mysql` · `e2e-spt008` SUCCESS** – Run `46955774443` @ `c31e458`.

## G. Gesamtprojekt

- Masterplan **1.9.1**, Phase 2 `IN_PROGRESS`  
- Lokal **nicht buchbar** bis Migration + Config-Apply + Stammdaten  
- **Merge-Empfehlung:** Draft belassen bis PO-Abnahme und explizites Merge-GO  
- **Genau ein nächster Schritt:** PO-Abnahme der sechs Screenshots und Merge-GO für PR #287  

## STOP

Kein Merge #287 · kein Deployment · kein Config-Apply · keine realen Preise.
