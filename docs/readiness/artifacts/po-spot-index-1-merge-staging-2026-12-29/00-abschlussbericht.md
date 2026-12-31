# PO-SPOT-INDEX-1 – Merge, Staging-Abnahme und Testdatenbereinigung

**Stand:** 29.12.2026  
**Auftrag:** Merge-GO und Staging-Abnahme nach Final Review PR #330  
**Produktion:** nicht ausgeführt  
**Mitarbeiter-UAT:** nicht gestartet  
**Operative Staffel 2027:** nicht angelegt

> **Historische Kennzeichnung 31.12.2026:** Aussagen in diesem Bericht zu fehlender Staffel 2027 und zur damals fehlenden operativen 2027-Aktivierung beschreiben den Stand vom 29.12.2026. Die Staffel 2027 wurde danach vom PO auf Staging angelegt und aktiviert. UX-03 hat die Werte nur gelesen. GLB-14 bleibt bis zur fachlichen PO-Abnahme offen. Aktueller Stand: [`../po-pre-uat-ux-03-2026-12-31/00-abschlussbericht.md`](../po-pre-uat-ux-03-2026-12-31/00-abschlussbericht.md).

## Status getrennt

| Abschlussart | Status |
|---|---|
| Technischer Abschluss | **erreicht** – Implementierung, CI, MariaDB-Nachweise, Staging-Migration und fachliche Staging-Abnahme |
| Merge-Abschluss | **erreicht** – PR #330 gemergt, Post-Merge-CI PASS |
| Staging-Abschluss | **erreicht** – Backup, Generalprobe, Deploy, Migration, Abnahme, Testdatenbereinigung |
| Operativer Abschluss 2027 | **offen** – keine PO-Staffel 2027, keine erfundenen Werte |
| Mitarbeiter-UAT-Readiness | **nicht bereit** – Staffel 2027 und gesonderte PO-Freigabe fehlen |

## 1. Merge-SHA

- PR: [#330](https://github.com/MORE-m/dispo/pull/330)
- Freigegebener HEAD vor Merge: `1e470f1dbbf8572cbbad7722a864461e958a0ca2`
- Merge-Commit auf `main`: `ddcd7ed06c0d5c13e600f600ea8869396b083286`
- Merge-Art: Merge-Commit gemäß Projektstandard

## 2. Post-Merge-CI

Lauf [`52499669117`](https://github.com/MORE-m/dispo/actions/runs/52499669117) auf `ddcd7ed0`: **SUCCESS**

- `ci` PASS
- `mysql` PASS
- `e2e-spt008` PASS

Am 29.12.2026 erneut bestätigt.

## 3. MariaDB-Nachweise

Staging: `11.8.9-MariaDB-0+deb13u1 from Debian`.  
Isolierte lokale Nachweise: Homebrew MariaDB `11.8.10` auf Port 3307.  
MySQL 8 aus CI wird nicht mit MariaDB 11.8 gleichgesetzt.

Letzter lokaler MariaDB-Volllauf (XAMPP 10.4.28): 3048 Tests, 3042 passed, 1 Failure, 3 Errors, 2 skipped, 3 risky.

| Fall | Einordnung | Repro auf unverändertem `main` `2d956b20` |
|---|---|---|
| `SwfTrailerCatalogMigrationTest::test_surcharge_column_is_nullable_without_default` | Testdialekt: Laravel liefert Default `'NULL'`, Assertion erwartet `null` | ja, identisch |
| `MasterDataTransferImporterV2PhaseBTest::inconsistent_assignment_target_identity_conflicts_despite_correct_fk` | Testdialekt: `DROP CHECK` auf MariaDB; 11.8 akzeptiert `DROP CONSTRAINT` | ja, identisch |
| `ChoiceValueConcurrencyTest::test_parallel_multi_select_lists_do_not_merge` | Timeout nach sehr langem Volllauf | isolierter Rerun PASS |
| `NotificationOutboxConcurrencyTest::test_mysql_parallel_enqueue_yields_exactly_one_row` | Timeout nach sehr langem Volllauf | isolierter Rerun PASS |

Dieselben zwei Bestandstests scheitern auch auf MariaDB 11.8.10. Fokussierte 11.8-Tests zu PO-SPOT-INDEX-1: 61 Tests, 60 passed, 1 bekannter SWF-Default-Assert. Keine neue PO-SPOT-INDEX-Regression. Staging-Migration und Berechnungspfade liefen auf MariaDB 11.8.9.

## 4. Backup-Pfad und SHA-256

Vor Migration:

- Host: `/files/dispo-staging/backups/20261229T111738Z-po-spot-index-1/`
- Dump: `spn26jz7_dispo_staging.sql`
- Größe: `13848645`
- SHA-256: `c008db973c35cec91e5122834cf7dc901578b0bd67dd16b3f91a6166386f2931`
- Restore auf MariaDB 11.8.10: 90 Migrationen, Calc 6, Dispo 10, Users 3, CRM 3500, 89 Tabellen

Unmittelbar vor der Testdatenbereinigung:

- Host: `/files/dispo-staging/backups/20261229T113149Z-po-spot-index-1-precleanup/`
- Größe: `13869147`
- SHA-256: `aad13d4815fa4f8832bddd715a635ef7072afdd695e68506604e17456aa5ac25`
- Storage-Archiv SHA-256: `f66414a74ae101f0c72eff72c38acd2ba2488d46f5a5cefc46a4e002db528e50`
- Restore auf MariaDB 11.8.10: 92 / 7 / 11 / 3 / 3500 / Staffel 1 / Bänder 4

Keine Produktionsdatenbank verwendet. `APP_KEY`- und `.env`-SHA-256 blieben unverändert.

## 5. Isolierte Migrationsgeneralprobe

Kopie der Staging-DB auf MariaDB 11.8.10:

- Migration 90 → 92
- eine aktive Standardstaffel 2026, keine Staffel 2027
- Classic 30 s / Index 100 auf Staffel 1 gepinnt
- Free/Social ungepinnt
- Preise und N/N unverändert
- Rollback durch Re-Import des Originaldumps: 90 Migrationen, keine Staffeltabelle, CP28 Index 100 / Brutto 14400,00

## 6. Staging-Deployment-SHA

- Ziel: `https://staging.dispo.more-marketing.de`
- DB: `spn26jz7_dispo_staging`
- Vorher: `92c31daaff97e1e9bc640f3ba2988cb3016824e7`, 90 Migrationen
- Nachher: `ddcd7ed06c0d5c13e600f600ea8869396b083286`, 92 Migrationen
- Letzte Migration: `2026_12_29_100000_po_spot_index_1_unpin_non_index_profiles`
- Tarball SHA-256: `67bf4138b35221394bf7b9c2fa43a2a38555316627503bd6126ff891eab8fdc1`
- Nach Deploy: App-Root wegen restriktiver Rechte kurz 403; mit `0751` wieder erreichbar. Login 200, `X-Robots-Tag: noindex, nofollow`
- `RELEASE_SHA.txt` am 29.12.2026 nach Cleanup erneut bestätigt: `ddcd7ed06c0d5c13e600f600ea8869396b083286`
- `DEPLOY_STATUS.txt` am 29.12.2026 als reine Statuskorrektur auf denselben SHA und 92 Migrationen gesetzt; kein Redeploy

## 7. Vorher-/Nachher-Datenvergleich

Vor Migration auf Staging:

- Calc 6 / Dispo 10 / Users 3 / CRM 3500 / Inventare 14 / Preislisten 17 / Items 1074
- keine Staffeltabelle

Nach Migration, vor Bereinigung:

- Standardstaffel 2026 Version 1 aktiv: 1–15=110, 16–24=105, 25–34=100, ab 35=95
- Staffel 2027: 0
- historische Beträge unverändert, z. B. K-51 `19943.28`, DA-51 `19943.28`, Social `400.00`, Free `5000.00`
- Classic-Positionen mit Länge > 0 auf Staffel 1 gepinnt
- Free/Social ungepinnt; Dispo-Position 59 Länge 0 ungepinnt
- Stammdaten unverändert

Während der Abnahme zusätzlich erzeugt und später mitbereinigt: `K-2026-00053` / `DA-2026-00053-01`.

Nach Bereinigung, am 29.12.2026 erneut bestätigt:

- Calc 0 / Dispo 0 / Positionen 0 / Uploads 0 / Outbox 0
- Users 3 / CRM 3500 / Inventare 14 / Preislisten 17 / Items 1074
- Standardstaffel 2026 unverändert, Staffel 2027 weiterhin 0
- Nummernkreis 2026 `last_seq=53`
- `CHECK TABLE` der Kerntabellen OK
- UI: „Keine Kalkulationen“, „Keine Dispoaufträge“

## 8. Fachliche Staging-Abnahme

| Prüfung | Ergebnis |
|---|---|
| Admin-Übersicht Spotlängenindex | PASS – 2026 aktiv, 2027 fehlt; nach Cleanup erneut bestätigt |
| Standardstaffel 2026 | PASS – Bänder unverändert, read-only |
| Entwurf weiteres Preisjahr | PASS – Formular 2027 geöffnet, nicht gespeichert |
| Kopieren bestehender Staffeln | PASS – Kopiervorlage geladen, nicht als operative Staffel aktiviert |
| Individuelle Sender-/Kombistaffel | PASS – Vorlage Radio Hamburg geöffnet; versehentlich gespeicherter Entwurf sofort gelöscht, nicht aktiviert |
| Dezimalindizes | PASS – `101,25` → `101.2500` |
| Validierung Längenbereiche | PASS – Überschneidung abgelehnt |
| Unveränderlichkeit aktiver Versionen | PASS – Update der aktiven Staffel abgelehnt, Bänder unverändert |
| Spot Classic 15/20/30/40 s | PASS – Indizes 110/105/100/95, Pin Staffel 1 |
| Erst-/Letztplatzierung | PASS – 30 s Index 100, Aufschlag sichtbar im Brutto |
| Single-Spot | PASS – 30 s Index 100 |
| Komponentenberechnung | PASS – Tandem `shared_total_length`, Index 100, Pin Staffel 1 |
| Durchschnitt | PASS – Wizard 2026 zeigt `Spotlängenindex: 100 · Preisjahr 2026 · Standardstaffel · Version 1` |
| Kalender | PASS – 20 s Index 105 |
| Budgetplanung | PASS – 2026 mit 62 Spots; 2027 blockiert mit Staffelfehler |
| Festpreis | PASS – Index 105 bleibt, N/N 250,00 |
| Speichern und Wiederöffnen | PASS – `K-2026-00053` 16.800,00 € |
| Dispoübernahme | PASS – `DA-2026-00053-01` 16.800,00 €, Pin Staffel 1 |
| Historische Snapshot-Stabilität | PASS – K-23/27/28/48/50/51 und DA-51 unverändert aufrufbar, danach als Testdaten gelöscht |
| SWF-/Online-Audio-Regression | PASS – Trailer/Promo/OA 2027 ohne Staffelpflicht und ohne Pin; Event-Free-Position 5000,00 ohne Pin |
| Fehlende Staffel 2027 | PASS – verständliche Fehlermeldung im Wizard |
| Verkäuferberechtigungen | PASS nur als Gate-Nachweis (`access-administration`: Sales deny, Admin allow). Der Live-Login-Test mit einem Verkäuferkonto steht weiter aus, weil Staging keinen Sales-Benutzer hat und kein Konto angelegt wurde |

Keine erfundene operative Staffel 2027 aktiviert. Synthetische Staffeln nicht dauerhaft auf Staging belassen.

## 9. Screenshots der Admin-Oberfläche

Unter `docs/readiness/artifacts/po-spot-index-1-merge-staging-2026-12-29/screenshots/`:

![Admin-Übersicht](screenshots/po-spot-index-1-staging-admin-overview.png)

![Standardstaffel 2026](screenshots/po-spot-index-1-staging-admin-show-2026.png)

![Prüfen 2026](screenshots/po-spot-index-1-staging-admin-pruefen-2026.png)

![Entwurf 2027 ungespeichert](screenshots/po-spot-index-1-staging-admin-create-2027-unsaved.png)

![Kopie ungespeichert](screenshots/po-spot-index-1-staging-admin-copy-unsaved.png)

![Individuelle Vorlage ungespeichert](screenshots/po-spot-index-1-staging-admin-individual-unsaved.png)

![Historische Kalkulation 51](screenshots/po-spot-index-1-staging-calc-51-summary.png)

![Abnahme-Kalkulation 53](screenshots/po-spot-index-1-staging-calc-53-summary.png)

![Wizard 2026 Index](screenshots/po-spot-index-1-staging-wizard-2026-index.png)

![Fehlende Staffel 2027](screenshots/po-spot-index-1-staging-wizard-2027-missing-staffel.png)

![Versehentlicher Entwurf vor Löschung](screenshots/po-spot-index-1-staging-admin-accidental-draft-before-delete.png)

## 10. Staging-Testdatenbereinigung

PO-GO: alle Staging-Kalkulationen und Dispoaufträge sind Testdaten.

Dry-Run: 7 Kalkulationen, 11 Dispoaufträge, abhängige Positionen/Snapshots/Uploads.

Gelöscht:

- `K-2026-00023`, `K-2026-00027`, `K-2026-00028`, `K-2026-00048`, `K-2026-00050`, `K-2026-00051`, `K-2026-00053`
- `DA-2026-00023-01`, `DA-2026-00027-01`, `DA-2026-00027-02`, `DA-2026-00028-01`, `DA-2026-00028-02`, `DA-2026-00028-03`, `DA-2026-00048-01`, `DA-2026-00050-01`, `DA-2026-00050-02`, `DA-2026-00051-01`, `DA-2026-00053-01`
- zugehörige Positionen, Social-/Produktions-/Planungsdaten, Freigabe, Upload-Datei, Calc-/Dispo-Audits, zugehörige Snapshots, Outbox-Satz zur Freigabe DA-51

Nachher:

- Kalkulationen 0, Dispoaufträge 0, verwaiste Bewegungstabellen 0
- CRM 3500, Users 3, Preislisten 17/1074 unverändert
- Standardstaffel 2026 unverändert, Staffel 2027 weiterhin 0
- Nummernkreis 2026 bleibt `last_seq=53`
- `CHECK TABLE` der Kerntabellen OK
- 21 nicht calc-/dispo-gebundene Snapshots bewusst behalten

## 11. Noch offene MariaDB-Bestandstestprobleme

Diese Fälle sind **Bestandstests**, keine PO-SPOT-INDEX-1-Produktregression. Sie bleiben offen und werden hier nicht behoben.

| Test | Symptom | Nachweis |
|---|---|---|
| `SwfTrailerCatalogMigrationTest::test_surcharge_column_is_nullable_without_default` | Laravel/`Schema::getColumns` liefert Default `'NULL'`, Assertion erwartet `null` | reproduziert auf unverändertem `main` `2d956b20` und auf MariaDB 11.8.10 |
| `MasterDataTransferImporterV2PhaseBTest::inconsistent_assignment_target_identity_conflicts_despite_correct_fk` | Test nutzt `DROP CHECK`; MariaDB 10.4 lehnt das ab, MariaDB 11.8 akzeptiert `DROP CONSTRAINT` | reproduziert auf unverändertem `main` `2d956b20`; auf 11.8.10 derselbe Dialektfehler |

Die beiden Concurrency-Timeouts aus dem langen lokalen Volllauf sind nach isoliertem Rerun PASS und gelten nicht als offene Bestandstestprobleme.

GitHub-CI `mysql` auf MySQL 8 bleibt das Pflicht-Gate und wird nicht mit MariaDB 11.8 gleichgesetzt.

## 12. Noch ausstehender Live-Login-Test mit Verkäuferkonto

SI-05 ist technisch über das Gate `access-administration` nachgewiesen: Sales darf die Admin-Indexpflege nicht öffnen, Admin darf es.

Der **Live-Login-Test mit einem Verkäuferkonto** steht weiter aus:

- Staging hat derzeit drei Admin-Konten und kein Sales-Konto.
- In diesem Auftrag wurde kein Sales-Benutzer angelegt.
- Ein echter Login als Verkäufer, der Versuch die Admin-Oberfläche zu öffnen und die Ablehnung in der UI sind daher noch nicht live nachgewiesen.

Dieser Nachweis bleibt vor Mitarbeiter-UAT offen und braucht eine gesonderte PO-Freigabe für Benutzerkonten und Rollen.

## 13. Verbleibende Risiken und Blocker

- GLB-14 bleibt operativ offen, bis die tatsächliche Spotlängenindexstaffel 2027 gepflegt, aktiviert und fachlich abgenommen wurde.
- Mitarbeiter-UAT bleibt gesperrt.
- Produktion bleibt gesperrt.
- Live-Login-Test mit Verkäuferkonto steht aus.
- MariaDB-Bestandstests aus Abschnitt 11 bleiben offen.
- Deploy-Rechte: App-Root braucht weiter ausreichende Traversierung für Apache/`www-data`.
- `DEPLOY_STATUS.txt` wurde am 29.12.2026 als reine Statuskorrektur auf `ddcd7ed0` / 92 Migrationen gesetzt. Kein Redeploy, keine Migration.

## 14. Bewusst nicht gemacht

- kein Produktionsdeployment
- keine Staffel 2027
- keine Rekonstruktion historischer Indexwerte
- kein Nummernkreis-Reset
- keine Mitarbeiter-UAT
- kein Anlegen eines Sales-Benutzers
- keine erneute Migration oder Testdatenbereinigung im Dokumentationsabschluss
- keine Behebung der MariaDB-Bestandstests in diesem Docs-only-Schritt
