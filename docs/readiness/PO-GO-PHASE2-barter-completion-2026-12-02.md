# WP-P2-05 – Barter / Gegengeschäft Completion (ohne Apply)

**Datum:** 2026-12-02  
**Basis:** `origin/main` `12f0cce…`  
**STOP:** kein realer Barter-Apply, kein Merge, kein Staging/Deploy/CRM

## A. Repository-Stand (verifiziert)

| Item | Stand |
|---|---|
| `main` HEAD | `12f0cce4cf9362b990a9a4f1f34a83cc7a1987c3` |
| PR #286 | MERGED (`739f28e…`) Events/Barter Repairer |
| PR #287 Social | OPEN – **nicht** angefasst |
| PR #289 Contest-Evidenz 1.8.1 | OPEN – parallel; dieser Stand setzt auf 1.8.0 auf |
| PR #285 | OPEN, durch neuere Doku abgelöst |
| Masterplan vor diesem Paket | `1.8.0` |

## B. BAR-01…07

Dokumentiert in `docs/entscheidungen/BAR-01-07-barter-gegengeschaeft.md`. **BAR-04 = Variante A** (verbindlich). BAR-07 Anwender-UI teilweise.

## C. Vorhanden vs. neu

| Thema | Vorhanden | Neu in diesem Paket |
|---|---|---|
| Repairer/CLI/Bootstrap Override | ja (PR #286) | unverändert |
| Katalog Medium `barter` + Regeln B | ja lokal | unverändert |
| Calc Average/Calendar/Rabatt/AE/Dispo | generisch Spot | isolierte Tests |
| Gegenleistung / Faktura-Engine | nein (korrekt) | keine |
| Reporting-UI REP | nein | Datenvertrags-Test Filter/Summe; keine Plattform |
| Apply `dispo_mat_core` | Dry-Run PASS | **kein** Apply |

## D–F. Nachweise (isoliert)

- `BarterSpotAcceptanceTest`: Average, Calendar, Rabatt+AE, Sonderfreigabegrenze, Speichern/Wiederöffnen, Dispo + Kennzeichen B, Filter/Summe, kein Auto-0-€ / kein Auto-100 %-Rabatt.
- `BarterSpotMysqlTest`: MySQL-Job-Pfad.
- Bestehend: `Phase2MediumRepairTest` (Repair/Bookability).

## G. BAR-04 Softwarebedarf

Bei Empfehlung **Variante A**: **keine** zusätzliche Fakturierungslogik im Dispo-Tool. B/C würden Felder/Sonderpfade brauchen – nicht implementiert.

## H. Dry-Run (schreibfrei)

```text
php artisan dispo:repair-barter-method-overrides --dry-run --confirm-database=dispo_mat_core
→ Status PASS; outcome installed_fresh; inherit → override average+calendar @ spot_classic
```

Andere Medien unangetastet (Command nur `barter`).

## J. Buchbarkeitsmatrix – erwartet nach späterem Apply

| Schicht | READY | PARTIAL | BLOCKED | UNKNOWN | NA | Gesamt |
|---|---:|---:|---:|---:|---:|---:|
| Realer lokaler Ist (nach Contest+Off-Air) | 0 | 148 | 137 | 8 | 90 | 383 |
| Isoliert verifiziert | — | Tests PASS | — | — | — | — |
| Erwartung nach Barter-Apply (ohne READY-Vergabe) | 0 | 148 + Barter-Zeilen | 137 − Barter-BLOCKED | 8 − Barter-UNKNOWN falls umklassifiziert | 90 | ≈383+ ggf. Calendar-Nachzug |

Barter lokal heute: Medium `inherit`, `mm=[]` → nicht buchbar; Matrix-Zeilen weiter BLOCKED/UNKNOWN bis Apply. **Kein** künstliches READY.

Betroffen typischerweise: Medium `barter` × 8 Spot-Inventare × Average (+ Calendar analog Contest-Nachzug). Repair behebt Config-Blocker (C/G); Fachabnahme/H-Evidenz und BAR-04 bleiben getrennt.

## M. Empfohlener nächster PO-Schritt

**Genau einer:** BAR-04 formell auf **Variante A** festziehen (Empfehlung) **oder** bewusst B/C wählen – danach separates PO-GO nur für lokalen Barter-Apply.
