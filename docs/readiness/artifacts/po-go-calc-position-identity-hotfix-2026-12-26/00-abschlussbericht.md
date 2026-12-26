# PO-GO Kalkulations-Hotfix – Abschlussbericht

**Datum:** 2026-12-26  
**PR:** [#326](https://github.com/MORE-m/dispo/pull/326) MERGED  
**Feature-HEAD:** `19ab19e1043c1fbf8a1d89f8f07f628817d609bb`  
**Merge-SHA:** `abe1601774bf2749b9ca117a33c74b54849569b5`  
**Staging:** `https://staging.dispo.more-marketing.de` · DB `spn26jz7_dispo_staging`  
**Masterplan:** `1.9.26`  
**Phase 5:** weiter `IN_PROGRESS` · **nicht** ACCEPTED  
**Phase 6:** **nicht** freigegeben  

Operativer Hotfix-Bericht vom 26.12.2026. Die einzige verbindliche Phase-5-Freigabevorlage bleibt [`../po-go-dispo-ux-02-final-2026-12-22/01-phase5-freigabevorlage.md`](../po-go-dispo-ux-02-final-2026-12-22/01-phase5-freigabevorlage.md). Konsolidierung: [`../po-go-phase45-abschluss-uat-vorbereitung-2026-12-26/00-abschlussbericht-A-L.md`](../po-go-phase45-abschluss-uat-vorbereitung-2026-12-26/00-abschlussbericht-A-L.md).

---

## A. Technische Root Cause

Gemischte Wizard-Payloads sendeten für Spot-Positionen kein `id`, während OA/Social/Free `id: null` sendeten. Laravel `validated()` mit `excludeUnvalidatedArrayKeys=true` baute `positions` über `Arr::set` in Regelreihenfolge neu auf. Daraus entstanden Schlüssel `[1,2,0]` und die foreach-Reihenfolge OA/Social/Radio.

Preview-Beträge wurden vertauscht. `CalculationWriter::positionFreezeInputs()` ordnete die reindexierten Ergebnisse `$payload['positions'][$index]` zu und paarte OA-Werbemittel 37 mit dem Radio-Fingerprint. Folge: HTTP 409 trotz übereinstimmender Live-Fingerprints. Der Fehler war UAT-blockierend.

Kein bloßes Unterdrücken des 409. Keine Änderung der kaufmännischen Formeln. Fingerprint- und Konfliktprüfung unverändert fail-closed.

---

## B. Verbindliche Korrektur

- Payload-IDs für alle Berechnungsmethoden vereinheitlicht (`id ?? null`).
- Neue und bestehende Positionen über `id` / serverseitig vergebenen `client_key` unterschieden.
- Validierte Positionen kanonisch in Request-Reihenfolge über `client_key`, sonst `id`, sonst ursprünglichen Schlüssel.
- Preview, Writer, Freeze und Zusammenfassung ordnen über stabile Schlüssel zu, nicht ausschließlich über Array-Index.
- Anwenderreihenfolge bleibt erhalten.
- Doppelte, fehlende oder widersprüchliche Schlüssel werden serverseitig mit 422 abgelehnt.
- Bestehende `client_key`-Vergabe wiederverwendet; keine parallele Identitätsarchitektur.

Betroffene Produktdateien des Hotfix: `CalculationController`, `CalculationPayloadRequest`, `CalculationWriter`, `CalculationPositionPayloadCanonicalizer`, Summary-Panel, Wizard, Identity-HTTP- und Unit-Tests.

---

## C. Regressionstests

Lokal vor Merge: Pest **3007** (2872 passed, 135 skipped, 2 risky) · Vitest **512/512** · Pint · PHPStan · Composer Audit · Production npm Audit · Build PASS.

Nach Merge erneut: `CalculationPositionIdentityHttpTest` 10/10 · `CalculationPositionPayloadCanonicalizerTest` 3/3.

| Fall | Nachweis |
|---|---|
| Radio → OA → Social und alle fünf weiteren Reihenfolgen | HTTP DataProvider PASS; Preview/Store/Reopen über `client_key` und Beträge |
| Mehrere Positionen desselben Inventars/Werbemittels mit unterschiedlichen Preisen und Zeiträumen | HTTP PASS |
| Mischung neu/gespeichert, Hinzufügen, Entfernen, Umsortieren | HTTP PASS |
| Save/Reopen/Edit | HTTP + Live-Staging PASS |
| Kopieren einer Kalkulation | kein Produktpfad vorhanden |
| Budgetmodus | Setup sendet leere Positionen; Identitätsfehler dort nicht betroffen |
| Calc→Dispo inkl. Teilübernahme | HTTP PASS |
| Revision inkl. Produktionspositionen | HTTP PASS; Restore-Browser PASS |
| Doppelte `client_key` | 422, nichts gespeichert |
| Manipulierter Fingerprint | 409, nichts gespeichert |
| Veraltete OA-Preisgrundlage | 409, N/N unverändert |

Live gemischte Speicherung nach Hotfix: Radio 12.000,00 € · OA 5.600,00 € · Social 100,00 € vor und nach Wiederöffnen identisch. Distinct `client_key`. Pins und Snapshots positionsrichtig.

---

## D. Hotfix-PR und CI

| Gate | Ergebnis |
|---|---|
| PR #326 | MERGED · Feature-HEAD `19ab19e1` · Merge `abe16017` |
| Pre-Merge-CI `51928890937` | SUCCESS · `ci` / `mysql` / `e2e-spt008` |
| Post-Merge-CI `51937344611` | SUCCESS · `ci` / `mysql` / `e2e-spt008` |

Keine sachfremden Dateien im Hotfix-PR.

---

## E. Lokales Release

| Item | Wert |
|---|---|
| Dump | `~/dispo-local-backups/calc-position-identity-hotfix-20261226/local/dispo_mat_core-20261226T113959Z.sql` |
| Dump SHA256 | `c924dad11223b2db1633816a0caff08726c7dde9cd25499a88bad34453d5f7cf` |
| Restore-Kopie | `dispo_mat_core_restore_hotfix_20261226` · 90 / 14 / 15 / CRM 3460 / Users 8 |
| `dispo-main` | `abe16017` |
| Migrationen | **90** · keine neue Migration |
| OA-Listen lokal | 4/5 archived 41 · 6/7 active 6 |
| Login | `http://127.0.0.1:8000/login` **200** |

---

## F. Staging-Redeployment

Pre-Deploy-Stand: SHA `a9ae8ebd` · 90 Migrationen · Calc 10 · Dispo 12 · CRM 3492.

| Artefakt | Wert |
|---|---|
| Host-Backup Pre-Deploy | `/files/dispo-staging/backups/20261226T114032Z-hotfix/` |
| Dump SHA256 | `7f0df8c2efd210f21772f2f24f47071489d4c3b685d2f0e3f7f14aa40483b015` |
| Restore-Kopie | `dispo_staging_restore_hotfix_20261226` · 90 / 10 / 12 / 3 / CRM 3492 |
| Tarball SHA256 | `68488b5246d99d5c7b699a9b029bec3760374194f53f1cebe6d8daa4cde22712` |
| Deploy SHA | `abe16017` |
| APP_KEY SHA256 | `7485401d68a27d27462cd674a1ab6206f44d6f2afc8815495061a012ad0498bc` unverändert |
| ENV SHA256 | `72a9e3c03d2e40ceab9d34a6daec08fb7a6848dc4cbfac30c8e02199a48388c4` unverändert |
| Host | HTTPS 200 · HTTP→HTTPS 301 · robots Disallow · X-Robots noindex,nofollow · `APP_DEBUG=false` · `MAIL_MAILER=log` · Config nicht gecacht |

Keine vollständige Datenbankübertragung. `.env`, Storage und Sender-Logos erhalten. Kein `config:cache` über `/www/...`.

Post-Deploy-Accept-Dump SHA256 `2b7576452eeb4d2767aa5cb5c9883be83b9df252533be19ff63036b5f168c562` · Restore `dispo_staging_accept_hotfix_20261226`.

Rollback-Vertrag: Code-Rollback auf `a9ae8ebd` ohne Schemawechsel; Daten-Rollback nur über Restore, niemals `migrate:fresh`.

---

## G. Fortgesetzte Phase-5-Abnahme

Marker `FINALPROD-20261225`. Bereits erfolgreiche, vom Hotfix unberührte Läufe (S7 56+25=81 / 8.100, PRO-005 regulär/Override/Sonstiges inkl. Dispo) wurden nicht wiederholt.

| Prüfung | Ergebnis |
|---|---|
| Gemischte Kalkulation Radio/OA/Social speichern | PASS · `K-2026-00049` |
| Positionswerte nach Wiederöffnen | PASS · 12.000 / 5.600 / 100 |
| Automatischer Gesamtkampagnenzeitraum | PASS · 01.–28.03.2027 |
| Rechnung-per-Ende je Werbemittel | PASS · jeweils März 2027, Quelle auto |
| Dispoauftrag und eingefrorene Werte | PASS · `DA-2026-00049-01` · OA-Liste 7/2027 Rev 2 · Radio-Liste 20 · Social 100 |
| Restliche Rechnungsfälle | PASS auf Restore-Kopie mit lokalem Zweitfreigeber; Staging-Vier-Augen unverändert |
| Revision inkl. Produktion | PASS auf Restore-Kopie |
| PRO-005 | PASS live auf Vorgängerrelease, vom Hotfix unberührt |
| AT-11 Menge 0 Save/Reopen | PASS auf Restore-Kopie |
| AT-11 Preislistenpin nach Restore-Preisänderung 600→999 | PASS · gespeichert bleibt 600 / Liste 1; Staging-Produktionspreise unverändert |

Social-Seitenleiste kann nach dem Laden kurz „Noch keine Menge“ zeigen; der Positionsbetrag 100,00 € und der Dispo-Freeze sind korrekt. Kein Rechenfehler.

---

## H. Bestandsschutz

Nach Pre-Cleanup-Backup und markierter Bereinigung unverändert:

- Inventare 14 · Logo-SHA256
- Influencer 10 inkl. Zuordnungen
- Social-Preislisten 47 · Booster 13 · Policies 23
- OA-Listen 4/5 archived 41 · 6/7 active 6 · `oa_items` Fingerprint unverändert
- Users 3 · CRM 3486 · Imports 3
- Preislisten 17 / Items 1074
- APP_KEY und `.env`

Geschützt belassen: K-23 / K-27 / K-28 und deren Dispos einschließlich `DA-2026-00028-03`. Historische Snapshots dieser Vorgänge erhalten.

---

## I. Testdatenbereinigung

Pre-Cleanup-Backup `/files/dispo-staging/backups/20261226T114919Z-hotfix-precleanup/` · Dump SHA256 `3826177e4643b8aa621e10f89d80126bd14629d96a6963a54fe53d791e97447c` · Restore `dispo_staging_precleanup_hotfix_20261226` · 90 / 11 / 13 / CRM 3493.

Gelöscht:

- K-2026-00042…00047 und K-2026-00049 sowie zugehörige Dispos
- 7 provisorische CRM-Konten `FINALPROD-20261225*`
- zugehörige Test-Snapshots der gelöschten Vorgänge

Belassen:

- K-23 / K-27 / K-28 und deren Dispos
- unmarkierte Restbewegung `K-2026-00048` / `DA-2026-00048-01` (ROCK ANTENNE Hamburg, 2.655,00 €, ohne Kundenmarker)
- Audit-Historie
- Nummernkreis nicht zurückgesetzt

Nach Cleanup: Calc 4 · Dispo 7 · CRM 3486 · Users 3 · Snapshots 43 · Migration 90.

---

## J. Masterplan

Fortschreibung auf `1.9.26`. Hotfix gemerged, lokal aktiviert, Staging deployed. Gemischte Speicherung wieder möglich. AT-11/PRO-005 nachgewiesen. Phase 5 bleibt `IN_PROGRESS`. Phase 6 nicht freigegeben.

---

## K. Verbleibende tatsächliche Restpunkte und PO-Entscheidungen

1. **CRM-Import** – weiter nur PO-manuell; Phase 4 bleibt offen.
2. **UI-STALE-01** – weiter OPEN, nicht UAT-blockierend, solange Reload korrigiert.
3. **`DA-2026-00028-03`** – Rest-Dispo aus geschütztem K-28.
4. **`K-2026-00048` / `DA-2026-00048-01`** – unmarkierte Restbewegung vom 26.12.; vor UAT bereinigen oder bewusst behalten.
5. **Social-Sidebar „Noch keine Menge“** – Anzeige, kein Betragsfehler.
6. Formale Phase-5-Abnahme durch den PO.

---

## L. STOP

Kein CRM-Import. Keine Mitarbeitertests. Keine Produktionsänderungen. Kein MDT-Apply. Phase 5 nicht ACCEPTED. Phase 6 nicht freigegeben.
