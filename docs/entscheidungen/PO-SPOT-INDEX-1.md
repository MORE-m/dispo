# PO-SPOT-INDEX-1 – Jahresabhängige und inventarspezifische Spotlängenindex-Verwaltung

**Status:** Verbindliche PO-Entscheidungen SI-01…SI-07; Merge und Staging-Abnahme erledigt; Staffel 2027 auf Staging aktiv; fachliche PO-Abnahme offen  
**Stand:** 29.12.2026  
**Priorität:** P0 – Pre-UAT-/Go-live-Blocker bis fachlicher PO-Abnahme der Staffel 2027  
**Branch:** gemergt nach `main`  
**Merge-SHA:** `ddcd7ed06c0d5c13e600f600ea8869396b083286`  
**PR:** [#330](https://github.com/MORE-m/dispo/pull/330)  
**CI:** Post-Merge `52499669117` PASS (`ci` / `mysql` / `e2e-spt008`)  
**Staging:** Merge-Stand `ddcd7ed0` / 92 Migrationen; aktueller Staging-Release `578d6bbc` / 93 Migrationen; Bericht `docs/readiness/artifacts/po-spot-index-1-merge-staging-2026-12-29/00-abschlussbericht.md` historisch zum Merge-Stand  
**Staffel 2027:** Standard v1 aktiv, vom PO angelegt; UX-03 hat die Werte nur gelesen. GLB-14 schließt erst nach fachlicher PO-Abnahme.  
**Weiter offen:** fachliche PO-Abnahme der Staffel 2027; Live-Login-Test mit Verkäuferkonto; MariaDB-Bestandstests `SwfTrailerCatalogMigrationTest` und `MasterDataTransferImporterV2PhaseBTest`

Die bisherige hartcodierte Staffel in `SpotLengthIndex` wird durch eine administrierbare, jahresabhängige, inventarspezifische und versionierte Lösung ersetzt. Die fachliche Formel und die Abgrenzung zu SWF bleiben erhalten.

## Verbindliche Entscheidungen

| ID | Entscheidung |
|---|---|
| SI-01 | Pro Preisjahr existiert eine senderübergreifende Standardstaffel. |
| SI-02 | Sekundengrenzen und Anzahl der Längenbereiche sind frei konfigurierbar. |
| SI-03 | Individuelle Indexstaffeln für einzelne Sender sind möglich. |
| SI-04 | Aktivierte Staffeln dürfen nicht überschrieben werden. Änderungen nur über neue Versionen. |
| SI-05 | Verkäufer dürfen keine Indexwerte vergeben oder bestehende Indexwerte verändern. |
| SI-06 | Indexwerte mit Nachkommastellen werden unterstützt. |
| SI-07 | Individuelle Indexstaffeln sind auch für Kombis möglich. |

Diese Entscheidungen bedürfen keiner erneuten PO-Freigabe.

## Auflösung für neue Bindungen

1. Aktive individuelle Staffel des Inventars für das gewählte Preisjahr.
2. Aktive Standardstaffel desselben Preisjahres.
3. Kontrollierter Fehler, falls keine gültige Staffel verfügbar ist.

Keine stillen Fallbacks auf ein anderes Jahr, auf 2026, auf Index 100, auf Entwürfe oder auf geschätzte Werte. Kombi-Mitglieder werden nicht auf die Kombi übertragen oder gemittelt. Maßgeblich ist das gewählte Preisjahr der Position.

## Snapshot-Vertrag

- Neue Position: aktive Staffel des gewählten Preisjahres.
- Wiederöffnen / unverändertes Speichern: gespeicherter Snapshot.
- Längenänderung: Index aus der gepinnten Staffel.
- Jahr-, Inventar- oder Werbemittelwechsel: kontrollierte Neubindung.
- Aktivierung einer neuen Version ändert bestehende Positionen nicht.
- Dispoübernahme kopiert den verwendeten Snapshot.
- Preview/Save prüfen `expected_spot_length_index_schedule_id` analog zum Preislisten-Expected-ID-Vertrag (HTTP 409).

## Abgrenzung

Nicht indexpflichtig bleiben SWF-Trailer, SWF-Allonge als eigenständiges Medium, SWF-Promo, SWF-Contest, Online Audio, Social Media, Events, Produktion und weitere nicht indexpflichtige Preisbestandteile. Fehlende Indexstaffeln sperren diese Produkte nicht.

## Abschlussarten

**Technischer Abschluss:** Funktionalität implementiert, getestet, gemergt und auf Staging technisch sowie fachlich abgenommen.  
**Operativer Abschluss:** Tatsächliche Indexstaffel 2027 vom PO geliefert, im Admin gepflegt, validiert, aktiviert und fachlich abgenommen. Stand 29.12.2026: Staffel 2027 ist auf Staging aktiv und operativ geprüft; die fachliche PO-Abnahme steht aus.

Eine fehlende operative Staffel 2027 darf nicht durch erfundene Daten ersetzt werden. Isolierte Teststaffeln 2027 sind ausschließlich in automatisierten Tests zulässig.

## Ablösung historischer Festlegungen

- `SPT-009` bleibt als Initialstaffel 2026 gültig, ist aber nicht mehr die operative Quelle für Folgejahre.
- Die Entscheidung vom 29.08.2026 zum gespeicherten `length_index` bleibt für unveränderte Länge gültig und wird um Staffelversion und Pin erweitert.
- Hartcodierte operative Lookups sind unzulässig.

## Technische Leitentscheidungen

- Tabellen `spot_length_index_schedules` und `spot_length_index_bands`.
- Höchstens eine aktive Staffel je Preisjahr und Geltungsbereich über `active_scope_key`.
- `length_index` als `decimal(8,4)`; JSON gibt ganze Zahlen weiter als Integer aus.
- Migration seedet ausschließlich die unveränderte Standardstaffel 2026 und pinnt nur zweifelsfrei zuordenbare 2026-Positionen mit `engine_profile_key = spot_classic`. SWF und andere nicht indexpflichtige Profile erhalten auch bei gleicher Länge und Index 100 keine Staffelreferenz. Fehlendes Profil wird nicht spekulativ zugeordnet.
