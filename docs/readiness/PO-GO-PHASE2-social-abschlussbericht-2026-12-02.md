# WP-P2-03 Social Media – Abschlussbericht (Draft-PR #287)

**Datum:** 2026-12-03  
**Phase 2:** `IN_PROGRESS` – kein ACCEPTED  
**STOP:** kein Merge, kein Apply, keine realen Preise/Migrationen

## A. Repository

| Feld | Wert |
|---|---|
| Base-SHA (Branch-Start) | `d8a3a23` |
| Aktuelles origin/main | `6d53287` (nach PR #297 Contest-Evidenz; Feature enthält Merges) |
| Branch | `feat/wp-p2-03-social-media` |
| Worktree | `dispo-wt-wp-p2-03-social-media` |
| Feature-HEAD | `2a43375` |
| Draft-PR | https://github.com/MORE-m/dispo/pull/287 |
| CI-Run (Merge-GO) | https://github.com/MORE-m/dispo/actions/runs/47080955813 (`ci`/`mysql`/`e2e-spt008` SUCCESS @ `2a43375`) |
| Sec-Bump | Laravel `13.42.0`→`13.45.0` gegen GHSA-cq3g-fj94-c8p3 (im HEAD enthalten) |
| Verhältnis zu main | up-to-date inkl. Barter/`1.9.0` und Contest-Evidenz/`1.9.1` (`6d53287`) |

Kern: `01ac239` → Wizard/Dispo/MDT → Admin/E2E → Main-Merges → `909fb64` → Docs/S7 → Laravel-Sec-Bump → `2a43375`.

## B. Funktionsumfang je Auftragsteil

| Teil | Implementiert | Automatisiert verifiziert | Offen / Blocker |
|---|---|---|---|
| A Wizard/Calculator | ja | Feature + E2E + CI | – |
| B Persistenz-Roundtrip | ja | Feature + CI | – |
| C Dispo-Übernahme | ja | Feature + E2E + CI | – |
| D Kaufmännisch | getrennt ausgewiesen | Engine/Feature | siehe §H Vertragslücke (kein Merge-Blocker) |
| E MDT | Schema 2.1.0 / Verarbeitung 2.2.0 | Feature + CI | operativer Transfer-Apply weiter STOP |
| F Admin | CRUD/Preise/Rechte | Feature + CI | – |
| G Config | Repairer Dry-Run | `would_change=4`, `applied=0` | kein Apply |
| H Tests | Unit/Feature/Admin/MDT/E2E | CI grün @ `2a43375` | – |
| I Screenshots | isolierte E2E-Artefakte | 6 Dateien unter `docs/readiness/artifacts/wp-p2-03-social/` | PO-Abnahme offen |

## C. Wizard und Calculator

Inventar → Social-Medium → Leistungen → Standard-/Individualpreis → Booster → Zusatzkosten → Speichern → Wiederöffnen.  
Screenshots: `calc-multi-lines.png`, `calc-booster-extras.png`, `calc-reopened.png`.

## D. Persistenz und Dispo

Reload-Props inkl. Social-Kinder; Dispo-Spiegel + `productionLines()`; Frontend `social_media`; Buchungskennzeichen-Freeze `US` (E2E/Feature); Screenshot `e2e-dispo-order.png`.

## E. Master Data Transfer

- Paketschema **2.1.0** (`social_service_types.json`, `social_price_lists.json`)
- Verarbeitungsvertrag **2.2.0** (Preisstatus-Familie `social`, One-Active, Pin-/Referenzschutz)
- Inhalts-Apply schreibt Social-Preislisten als `draft`
- Calc-/Dispo-Social-Kinder in `EXCLUDED_TABLES` (keine Bewegungsdaten)
- Apply-Receipt an `SCHEMA_VERSION` gebunden; alte 2.0.0-Pakete bleiben über Legacy-Pfad lesbar/validierbar

## F. Qualitätssicherung

CI Merge-GO: **`ci` · `mysql` · `e2e-spt008` SUCCESS** – Run `47080955813` @ `2a43375`.  
Social-E2E bleibt isoliert (`playwright.po-social-media-wp-p2-03.config.ts`) und im PR-Workflow als eigener Schritt erhalten. Temporäre `.social-ci-bump` entfernt.  
PO-Screenshot-Freigabe für Merge erteilt (03.12.2026); keine vollständige Fachabnahme; kein Apply-GO. S4 bleibt Abnahmelücke.

## G. Gesamtprojekt

- Masterplan **1.9.1**, Phase 2 `IN_PROGRESS`, Matrix n=391 unverändert  
- Lokal **nicht buchbar** bis Migration + Config-Apply + Stammdaten  
- **Merge-Empfehlung:** Merge-fähig nach PO-Abnahme Screenshots + explizites Merge-GO; Apply separat  
- Empfohlene Reihenfolge vs SWF #292: **erst #287, dann #292** (Compatibility/`SocialMedia`-Kind)

## H. Kaufmännische Vertragslücke (exakt)

| Bestandteil | Regelung | Kundenpreis (`nnInvest`) | Hinweis |
|---|---|---|---|
| Medien-/Leistungspreis | SOC-001/002/005/007; Free-Kern; Rabatt/AE **aus** | fließt ein (`mediaNnInvest`) | Admin- oder Individualpreis |
| Booster | S03/SOC-004/006; Betrag + Laufzeit + Planungshinweise; **nicht** `production_type` | fließt additiv ein (`boosterAmount`) | nicht rabatt-/AE-fähig |
| Zusatzkosten / `production_lines` | S04; PRO-Typen außer Spotproduktion; Kennzeichen S | fließen additiv ein (`productionNnInvest`) | nicht rabatt-/AE-fähig |
| Steuer / Weiterberechnung an Agentur/Kunde | **nicht** im PO-Vertrag spezifiziert | – | **fail-closed:** keine erfundenen Regeln; Beträge werden ausgewiesen und addiert, aber ohne eigene Steuer-/Weiterberechnungslogik |

**Blocker-Klassifikation:** fachliche Abnahme-/Dokumentationslücke, **kein** Code-Merge-Blocker und **kein** Config-Apply-Blocker für die Social-Medien-Freischaltung. Merge/Apply dürfen nicht stillschweigend neue kaufmännische Regeln einführen.

## STOP

Kein Merge #287 · kein Deployment · kein Config-Apply · keine realen Preise.
