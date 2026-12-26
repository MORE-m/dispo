# AT-11-Zusatznachweis PRO-005 – Restore-Kopie 26.12.2026

**Release der Restore-Quelle:** `abe1601774bf2749b9ca117a33c74b54849569b5`  
**Umgebung:** isolierte lokale Restore-Kopie `dispo_staging_restore_at11_20261226`  
**Live-Staging:** unverändert, Users weiter **3**  
**Dump SHA256:** `126dd46d9534dc57f51b6f10eb639d0e315037856b9523d1e4684ea2d8aafc2d`  
**Restore-Freigeber:** nur auf der Kopie, ohne Spalte `email_verified_at`  
**Keine Staging-Benutzer angelegt.**

Der PO hat den Zusatznachweis ausdrücklich verlangt. Dieser Bericht dokumentiert den damaligen Restore-Lauf auf `abe16017`. Das Wiederöffnen zeigte die Begründung dort nicht. Sonderfreigabe-Erteilung und Abschluss ohne Admin-Override sind auf der Restore-Kopie nachgewiesen und bleiben gültig. Der finale Save/Reopen-Nachweis auf `92c31daa` steht in [`../at-11-reopen-final/00-nachweis.md`](../at-11-reopen-final/00-nachweis.md).

---

## 1. Verbindliche Referenz

| Feld | Wert |
|---|---|
| Regulärer Produktionslistenpreis | 600,00 € |
| Vereinbarter Produktionspreis | 400,00 € |
| Begründung | `AT11-SUPPLEMENT-20261226 vereinbarter Produktionspreis 400 statt Liste 600` |
| Werbemittelzeitraum | 01.03.2027–14.03.2027 |
| Rechnungsempfänger | Kunde |
| Rechnungsmonat | März 2027 |
| Kalkulation | `K-2026-00052` |
| Dispoauftrag | `DA-2026-00052-01` |

---

## 2. Ablauf gegen den aktuellen Release

| Schritt | Ergebnis | Nachweis |
|---|---|---|
| 1. Kalkulation erstellen | PASS | Restore-Lauf, NN 12.400,00 € |
| 2. Produktionspreis bewusst überschreiben | PASS | Screenshot `01` |
| 3. Begründung erfassen | PASS | Screenshot `01` |
| 4. Speichern und wiederöffnen | **FAIL** | Speichern persistiert 400 / 600 / Begründung. Wiederöffnen zeigt 400, Begründung leer. Screenshots `03`, `11` |
| 5. Dispoauftrag erstellen | PASS | `DA-2026-00052-01` aus dem gespeicherten Stand |
| 6. Sonderfreigabe erforderlich | PASS | Screenshot `04`, Freigabeart Sonderfreigabe |
| 7. Eigene Freigabe des Erstellers unzulässig | PASS | Screenshot `05`, kein Genehmigen-Button |
| 8. Sonderfreigabe durch zweiten berechtigten Benutzer | PASS | Restore-Freigeber, Screenshots `06`, `07` |
| 9. Freigabestatus und Audit | PASS | Approval `approved` / `special`; Audit `dispo_order.approved` |
| 10. Reguläre Freigabe- und Dispositionsschritte | PASS | In Bearbeitung, Rechnung per Ende März 2027, Disponiert |
| 11. Abschluss ohne Admin-Override | PASS | Status Abgeschlossen, `override=false` |
| 12. Eingefrorene Preise, Begründung, Pin, Rechnungsmonate | PASS | Dispo-Position 400 / Liste 600 / Begründung / Liste 1 Version 1 / Monat `2027-03` |

Die späteren Dispo-Schritte liefen aus dem persistierten Datenbankstand. Sie ersetzen den fehlgeschlagenen Wiederöffnen-Schritt nicht.

---

## 3. Produktfehler auf dem aktuellen Release

`CalculationController::wizardProps()` liefert beim Bearbeiten gespeicherter Produktionszeilen `unit_price`, aber weder `override_reason` noch `list_unit_price`. `CalculationWriter::payloadFromCalculation()` enthält beide Felder. Das Frontend mappt `override_reason` aus dem Edit-Payload.

Folge auf `abe16017`:

- Nach Speichern bleibt die Begründung in der Datenbank.
- Beim Wiederöffnen ist das Begründungsfeld leer, der Listenpreis zunächst unbekannt.
- Erneutes Speichern ohne sichtbare Begründung kann trotzdem gelingen, weil der Server die gespeicherte Pin-Begründung behält. Screenshot `12`. Danach bleibt die Begründung in der DB, die Oberfläche zeigt sie weiter nicht.

Das ist ein tatsächlicher Produktfehler für den geforderten Save/Reopen-Schritt. Deshalb kein Soft-PASS und kein AT-11 VERIFIED auf dem aktuellen Release.

Korrektur vorbereitet, nicht gemerged und nicht deployed: PR [#328](https://github.com/MORE-m/dispo/pull/328) ergänzt den Edit-Payload um `override_reason` und `list_unit_price`. Lokaler Fix-Nachweis: Screenshot `13` zeigt Begründung und Listenpreis 600 nach Wiederöffnen. Feature-Test `test_edit_payload_restores_override_reason_and_list_price`.

---

## 4. Persistenz Restore-Kopie

Kalkulation `K-2026-00052`:

- `unit_price=400.00`
- `list_unit_price=600.00`
- `override_reason` gesetzt
- `production_price_list_id=1`
- `production_price_list_version=1`
- `requires_special_approval=1`

Dispo `DA-2026-00052-01`:

- Status `completed`
- `approval_kind=special`
- Rechnungsempfänger `customer`
- Zeitraum 2027-03-01–2027-03-14
- Produktionszeile eingefroren: 400 / 600 / Begründung / Pin 1/1
- Medienposition Rechnungsmonat `2027-03`

Freigabe:

- eingereicht von User 1
- entschieden von Restore-User 5
- Status `approved`, Art `special`
- Notiz `AT11-SUPPLEMENT-20261226 Sonderfreigabe durch zweiten Admin`

Audit:

- `4048` `calculation.created` User 1
- `4052` `dispo_order.submitted_for_approval` User 1
- `4053` `dispo_order.approved` User 5
- `4055` `dispo_order.invoice_end_months_updated` User 5
- `4057` `dispo_order.completed` User 5, `override=false`

Statusereignisse ohne Completion-Override: `at_disposition → in_progress → disposed → completed`.

Nach dem Reopen-Save-Versuch auf dem ungefixten Release: Audit `4058` `calculation.updated`; DB weiter 400 / 600 / Begründung.

Details: [`persistenz.json`](persistenz.json)

---

## 5. Screenshots

Nur Restore-Testdaten mit Marker `AT11-SUPPLEMENT-20261226`. Keine Secrets.

| Datei | Inhalt |
|---|---|
| [`screenshots/01-calc-override-reason.png`](screenshots/01-calc-override-reason.png) | Override 400 / Liste 600 mit Begründung |
| [`screenshots/02-calc-special-approval-required.png`](screenshots/02-calc-special-approval-required.png) | Sonderfreigabe erforderlich vor Speichern |
| [`screenshots/03-calc-reopen-override-missing-reason.png`](screenshots/03-calc-reopen-override-missing-reason.png) | Wiederöffnen: Begründung leer |
| [`screenshots/04-dispo-override-special-required.png`](screenshots/04-dispo-override-special-required.png) | Dispo mit eingefrorenem Override und Sonderfreigabe |
| [`screenshots/05-creator-cannot-self-approve.png`](screenshots/05-creator-cannot-self-approve.png) | Ersteller kann nicht selbst freigeben |
| [`screenshots/06-approver-grant-dialog.png`](screenshots/06-approver-grant-dialog.png) | Zweiter Benutzer öffnet Genehmigung |
| [`screenshots/07-special-approval-granted.png`](screenshots/07-special-approval-granted.png) | Sonderfreigabe erteilt, Historie sichtbar |
| [`screenshots/08-invoice-month-and-in-progress.png`](screenshots/08-invoice-month-and-in-progress.png) | In Bearbeitung, Rechnungsmonat März 2027 |
| [`screenshots/09-completed-without-admin-override.png`](screenshots/09-completed-without-admin-override.png) | Abgeschlossen ohne Admin-Override |
| [`screenshots/10-completed-frozen-production.png`](screenshots/10-completed-frozen-production.png) | Abschluss mit eingefrorener Produktion |
| [`screenshots/11-calc-reopen-before-save.png`](screenshots/11-calc-reopen-before-save.png) | Erneutes Wiederöffnen, Begründung weiter leer |
| [`screenshots/12-calc-reopen-save-attempt.png`](screenshots/12-calc-reopen-save-attempt.png) | Speichern nach Reopen trotz leerer sichtbarer Begründung |
| [`screenshots/13-calc-reopen-after-fix.png`](screenshots/13-calc-reopen-after-fix.png) | Lokaler Fix: Begründung und Liste 600 nach Wiederöffnen |

---

## 6. Bewertung

| Teil | Status |
|---|---|
| Katalog AT-11 bisherige Wege | unverändert FULLY_EVIDENCED |
| Zusatznachweis Sonderfreigabe erteilt | nachgewiesen auf Restore-Kopie |
| Zusatznachweis Override-Abschluss ohne Admin-Override | nachgewiesen auf Restore-Kopie |
| Speichern und Wiederöffnen der Override-Begründung | historisch `ACTUAL_BUG` auf `abe16017` |
| AT-11 einschließlich Zusatznachweis vollständig VERIFIED | damals **nein**; nach #328 und finalem Nachweis auf `92c31daa` **VERIFIED** |

Dieser historische Lauf selbst enthielt keinen Produkt-Merge und kein Deployment. Die spätere Korrektur und der finale Nachweis sind gesondert dokumentiert.
