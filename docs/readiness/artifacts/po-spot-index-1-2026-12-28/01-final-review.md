# PO-SPOT-INDEX-1 – Final Review

Stand: 29.12.2026  
Branch: `feat/po-spot-index-1`  
PR: [#330](https://github.com/MORE-m/dispo/pull/330)  
Kein Merge, kein Staging, keine Produktionsänderung.

## A. Historischer Backfill

`backfillUnambiguous2026Pins()` pinnt nur noch Positionen mit `engine_profile_key = spot_classic`, Preisjahr 2026, Länge > 0 und Index gleich der Initialstaffel.

Nicht indexpflichtige Profile und fehlendes Profil erhalten keine Staffelreferenz. Komponenten behalten ihre gespeicherten Indizes; der Pin liegt auf der Elternposition.

Bereits migrierte Datenbanken: `2026_12_29_100000_po_spot_index_1_unpin_non_index_profiles` entfernt Fehlpins ohne Preis- oder Indexänderung.

Lokales `dispo_mat_core` vor Korrektur: 0 Fehlpins. SWF/OA/Social/Free blieben ungepinnt. Backup: `local-backups/po-spot-index-1-final-review-20261229/dispo_mat_core.sql`.

## B. composer.lock

Gegenüber `main` nur drei Lockfile-Anhebungen, alle wegen Composer-Audit/CI:

- `league/commonmark` 2.11.1 → 2.12.0 (`GHSA-5gh6-chcf-gvwv`, Commit `2f888729`)
- `nette/utils` v4.1.6 → v4.1.7 (transitiv zu `nette/schema`, mit dem Commonmark-Lockupdate)
- `egulias/email-validator` 4.0.5 → 4.0.7 (`GHSA-gqww-hx7q-rvqm`, `GHSA-8fc8-4g95-gg3h`, Commit `5942a577`)

`composer.json` unverändert. Keine Rücknahme der Security-Updates. Lokales `composer audit`: keine Advisories.

## C. MariaDB

Lokaler Volllauf `dispo_test` (MariaDB 10.4.28): 3048 Tests, 3042 passed, 1 Failure, 3 Errors.

Die zwei Bestandstests sind auf diesem Branch und inhaltlich identisch zu `main`:

1. `SwfTrailerCatalogMigrationTest::test_surcharge_column_is_nullable_without_default`  
   MariaDB liefert `COLUMN_DEFAULT = 'NULL'`, die Assertion erwartet `null`.
2. `MasterDataTransferImporterV2PhaseBTest::inconsistent_assignment_target_identity_conflicts_despite_correct_fk`  
   `ALTER TABLE … DROP CHECK` ist auf MariaDB 10.4 ungültig.

Beide Dateien sind gegenüber `main` unverändert. Keine Relevanz für PO-SPOT-INDEX-1. Staging läuft auf MariaDB 11.8; Pflicht-Gate ist GitHub `mysql` mit MySQL 8.

## D. Zwölf historische Dispo-Positionen ohne Pin

Keine Rekonstruktion. `price_lists.year` ist leer bzw. Länge/Index sind nicht eindeutig.

| ID | Auftrag | Länge | Index | Brutto |
|---|---|---:|---:|---:|
| 1 | DA-2026-00002-01 | 30 | 100 | 4800.00 |
| 2 | DA-2026-00002-01 | 30 | 100 | 1770.00 |
| 3 | DA-2026-00002-02 | 30 | 100 | 2400.00 |
| 4 | DA-2026-00002-02 | 30 | 100 | 885.00 |
| 5 | DA-2026-00003-01 | 30 | 100 | 2400.00 |
| 6 | DA-2026-00004-01 | 30 | 100 | 2400.00 |
| 9 | DA-2026-00006-01 | 30 | 100 | 2400.00 |
| 10 | DA-2026-00006-01 | 0 | – | 0.00 |
| 11 | DA-2026-00006-01 | 0 | – | 0.00 |
| 12 | DA-2026-00006-01 | 30 | 100 | 885.00 |
| 13 | DA-2026-00006-01 | 0 | – | 0.00 |
| 18 | DA-2026-00008-01 | 30 | 100 | 25200.00 |

Wiederöffnen der Dispo-Snapshots lokal möglich; gespeicherte Bruttopreise unverändert. Längen-Neuindexierung ohne Pin: `Die Spotlänge kann nicht neu indexiert werden, weil keine historische Staffel eindeutig zugeordnet ist.`
