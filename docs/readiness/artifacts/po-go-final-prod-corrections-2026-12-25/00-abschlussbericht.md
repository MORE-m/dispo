# PO-GO Finale Produktkorrekturen – Abschlussbericht

**Datum:** 2026-12-25  
**Branch:** `feat/final-prod-corrections-20261225`  
**PR:** [#324](https://github.com/MORE-m/dispo/pull/324) OPEN  
**Basis:** main `8d23ef54` nach Merge #323 und #322  
**Staging-Code:** unverändert `f2b6a7bc` · Migrationen **88**  
**Masterplan:** `1.9.24`  
**Phase 5:** weiter `IN_PROGRESS` · **nicht** ACCEPTED  
**Phase 6:** **nicht** freigegeben  

Dieser Bericht dokumentiert den freigegebenen Produktauftrag. Der Review-PR bleibt offen. Es gibt keinen Produkt-Merge und kein neues Staging-Code-Deployment.

---

## A. Security und Dokumentation auf main

| Schritt | Ergebnis |
|---|---|
| PR #323 `spomky-labs/pki-framework` 1.6.4 → 1.6.5 | MERGED `419c3391` |
| PR #323 `es-toolkit` 1.52.0 → 1.53.1 | gleicher PR, Advisory GHSA-mc5p-3gj7-h877 |
| Post-Merge-CI #323 | `51782696663` SUCCESS |
| PR #322 Docs UX-02 / Phase-5-Vorlage | MERGED `8d23ef54` |
| Pre-Merge-CI #322 | `51782729342` SUCCESS |
| Post-Merge-CI #322 | `51792308329` SUCCESS (`ci`, `mysql`, `e2e-spt008`) |

Keine allgemeinen Dependency-Updates. Kein `npm audit fix --force`. Keine Audit-Ausnahmen.

---

## B. S7-PO-04 Option 1

Operative Staging-Bereinigung nach Isolierprobe, Backup und Restore-Nachweis. Details: [`01-s7-po-04-nachweis.md`](01-s7-po-04-nachweis.md).

| Liste | Jahr | Rev | Status | Items |
|---:|---:|---:|---|---:|
| 4 | 2026 | 1 | archived | 41 |
| 5 | 2027 | 1 | archived | 41 |
| 6 | 2026 | 2 | active | 6 |
| 7 | 2027 | 2 | active | 6 |

`assertActivatable` für Listen 6 und 7: **PASS**. Preise unverändert gemäß PO-Tabelle. Historische 41-Item-Listen erhalten. Kein MDT-Apply. Kein Code-Deploy.

Lokales `dispo_mat_core` bleibt abweichend: Listen 4/5 weiter active mit je 41 Items. Keine unsynchronisierte Übertragung.

---

## C. Rechnung per Ende Variante B

- Neue Schreibpfade nutzen Jahr-Monate `YYYY-MM`.
- Beim Anlegen und bei konkretem effektivem Flight werden alle Flight-Monate automatisch vorgeschlagen.
- Die Auswahl bleibt einzeln änderbar; Quelle `auto|manual|legacy`.
- Manuelle Auswahl wird bei späterer Flight-Änderung nicht still überschrieben.
- Historische Monatsnummern 1–12 bleiben ohne erfundenes Jahr lesbar.
- Offener oder unbekannter Zeitraum erzeugt keinen Vorschlag.

---

## D. FINAL-PROD-01 Calc-Flight

Die bestehenden Flight-Felder werden im Wizard auch für OA, Social, Free Position und die übrigen betroffenen Werbemittel gerendert. Die Ausnahme „Zeitraum unbekannt“ bleibt. Der Kampagnenzeitraum wird weiter nur aus den Positionen abgeleitet. Die Dispo-Übernahme des Calc-Flights bleibt unverändert.

---

## E. PRO-005 / AT-11

- Spotproduktion zeigt den Listenpreis.
- Abweichender vereinbarter Preis braucht Begründung und Sonderfreigabe `production_price_override`.
- Typ Sonstiges hat einen freien Preis ohne erfundenen Listenpreis.
- Listenpreis und vereinbarter Preis werden getrennt gespeichert.
- Historischer Pin überlebt spätere Admin-Preisänderungen.
- Dispo zeigt bei Abweichung Listenpreis und Begründung.

---

## F. Lokale Gates

| Gate | Ergebnis |
|---|---|
| Pest vollständig | 2856 passed, 135 skipped, 2 risky, 0 failed |
| Vitest | 510/510 |
| Pint | PASS |
| PHPStan | 0 |
| `npm run check` | PASS |
| `tsc --noEmit` | PASS |
| `npm run build` | PASS (Playwright-Webserver) |
| BL-P8-02d Rechnung per Ende | 4/4 |
| BL-P5-02a inkl. PRO-005 | 6/6 |
| DISPO-UX-02 Period | 10/10 |
| DISPO-UX-02 OA | 2/2 |
| DISPO-UX-02 Social inkl. Flight-Felder | 1/1 |
| OA-TKP-1D4d inkl. Flight-Felder | 7/7 |
| Free-Position NATIVE-5 inkl. Flight-Felder | 6/6 |

GitHub-CI [#324](https://github.com/MORE-m/dispo/pull/324): Feature-Lauf `51795779843` SUCCESS; aktueller HEAD-Lauf `51804838668` SUCCESS (`ci`, `mysql`, `e2e-spt008`). Der PR bleibt Review, kein Merge.

---

## G. Bewusst nicht gemacht

- Kein Produkt-Merge
- Kein neues Code-Deployment auf Staging
- Kein CRM-Import
- Keine Änderung geschützter PO-Stammdaten außerhalb der freigegebenen S7-Bereinigung
- Kein MDT-Apply
- Keine Mitarbeitertests
- Keine Produktionsänderungen
- Keine lokale Synchronisierung von `dispo_mat_core`

---

## H. Verbleibende Restpunkte

| ID | Stand |
|---|---|
| Produkt-Review-PR | offen, Merge nur mit neuem PO-GO |
| Staging-Code | weiter `f2b6a7bc`; Produktkorrekturen dort noch nicht deployed |
| CRM-Import | OPEN, nur PO-manuell |
| UI-STALE-01 | OPEN, nicht UAT-blockierend solange Reload korrigiert |
| `DA-2026-00028-03` | dokumentierter Rest aus geschütztem K-28 |
| Lokales OA `dispo_mat_core` | weiter 41-Item-Listen, Abweichung dokumentiert |
| Phase 5 | IN_PROGRESS, formale PO-Abnahme OPEN |
| Phase 6 | nicht freigegeben |

---

## I. STOP

Kein ungeprüfter Produkt-Merge. Kein Staging-Redeploy. Phase 5 nicht eigenmächtig ACCEPTED. Phase 6 nicht freigeben.
