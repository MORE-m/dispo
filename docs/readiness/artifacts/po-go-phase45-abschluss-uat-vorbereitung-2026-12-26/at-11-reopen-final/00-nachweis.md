# AT-11 – finaler Save/Reopen-Nachweis auf Release `92c31daa`

**Datum:** 2026-12-26  
**Release lokal und Staging:** `92c31daaff97e1e9bc640f3ba2988cb3016824e7`  
**Umgebung:** Live-Staging `https://staging.dispo.more-marketing.de`  
**Marker:** `AT11-REOPEN-20261226`  
**Keine Secrets. Keine Kundenstammdaten aus Import 5.**

Der zuvor fehlgeschlagene Save/Reopen-Schritt einschließlich erneutem Speichern ist auf dem tatsächlich deployten Release nachgewiesen. Sonderfreigabe-Erteilung und Abschluss ohne Admin-Override bleiben durch den Restore-Nachweis [`../at-11-supplement/00-nachweis.md`](../at-11-supplement/00-nachweis.md) gedeckt. Diese Wege wurden nicht wiederholt, weil die Korrektur nur den Edit-Payload betrifft.

---

## 1. Verbindliche Referenz

| Feld | Wert |
|---|---|
| Regulärer Produktionslistenpreis | 600,00 € |
| Vereinbarter Produktionspreis | 400,00 € |
| Begründung | `AT11-REOPEN-20261226 vereinbarter Produktionspreis 400 statt Liste 600` |
| Werbemittel | Radio Hamburg · Werbespot |
| Zeitraum | 01.03.2027–14.03.2027 |
| Kalkulation | `K-2026-00052` · ID 52 |
| Dispoauftrag | `DA-2026-00052-01` · ID 49 |

---

## 2. Ablauf auf dem deployten Release

| Schritt | Ergebnis | Nachweis |
|---|---|---|
| Override 400 statt Liste 600 mit Begründung | PASS | Screenshot `01` |
| Sonderfreigabe erforderlich | PASS | Screenshot `02` |
| Speichern und wiederöffnen | PASS | Liste 600, vereinbart 400, Begründung sichtbar und editierbar. Screenshot `03` |
| Erneut speichern ohne Datenverlust | PASS | Playwright 1/1. Danach erneut geöffnet |
| Wiederöffnen nach erneutem Speichern | PASS | Liste 600, vereinbart 400, Begründung unverändert. Screenshot `05` |
| Dispo-Übernahme | PASS | `DA-2026-00052-01` · 400 / 600 / Begründung. Screenshot `06` |
| Historischer Preislistenpin | PASS | Liste 1 · Version 1 |

Screenshot `04` entstand unmittelbar nach dem Speichern, während Schema und Preview noch luden. Maßgeblich ist das anschließende Wiederöffnen in Screenshot `05`.

---

## 3. Persistenz vor der markierten Bereinigung

Aus dem Pre-Cleanup-Dump SHA256 `ad90f08bbb1e174f1d0fa86cae5f74a25db4460e0c65ef68f3a8962f6ffb77be`:

Kalkulation `K-2026-00052`:

- `unit_price=400.00`
- `list_unit_price=600.00`
- `override_reason` vollständig gesetzt
- `production_price_list_id=1`
- `production_price_list_version=1`
- `requires_special_approval=1`
- `lock_version=2` nach erneutem Speichern
- N/N `12400.00`

Dispo `DA-2026-00052-01`:

- Status `draft`
- `approval_kind=special`
- `requires_special_approval=1`
- eingefrorene Produktion 400 / 600 / Begründung

Audit: `calculation.created` 4082 · `calculation.updated` 4083 · `dispo_order.created` 4084. Begründung, 400 und 600 bleiben nach dem erneuten Speichern erhalten.

Details: [`persistenz.json`](persistenz.json)

---

## 4. Wiederverwendete Nachweise

| Teil | Status | Quelle |
|---|---|---|
| Sonderfreigabe durch zweite Person erteilt | PASS | Restore-Kopie 26.12., unverändert |
| Override-Auftrag bis Abgeschlossen ohne Admin-Override | PASS | Restore-Kopie 26.12., unverändert |
| Katalogwege Menge 0, Pin, Listenpreis, Sonstiges | PASS | vorhandene Nachweise |

Die Korrektur #328 ändert den Edit-Payload der Kalkulation. Freigabeerteilung und Abschluss wurden dadurch nicht berührt.

---

## 5. Bereinigung der neuen Testbewegung

Nach dem Nachweis wurden nur die markierten Sätze entfernt: Kalkulation 52, Dispo 49, provisional CRM 3521 und der zugehörige Rest-Snapshot. Import-5-Accounts 3507–3520 bleiben. Geschützte Restbewegungen K-23/27/28, K-48, K-50, K-51 und `DA-2026-00028-03` bleiben. Nummernkreis `last_seq=52` bleibt.

Nachher: CRM 3500 · Versionen 3515 · Import 5 `applied` · Calc 6 · Dispo 10 · Snapshots 53 · Users 3. CRM- und Bewegungsfingerprints entsprechen dem Stand vor dem AT-11-Lauf.

---

## 6. Screenshots

Nur Testdaten mit Marker `AT11-REOPEN-20261226`.

| Datei | Inhalt |
|---|---|
| [`screenshots/01-calc-override-reason.png`](screenshots/01-calc-override-reason.png) | Override 400 / Liste 600 mit Begründung |
| [`screenshots/02-calc-special-approval-required.png`](screenshots/02-calc-special-approval-required.png) | Sonderfreigabe erforderlich |
| [`screenshots/03-calc-reopen-override.png`](screenshots/03-calc-reopen-override.png) | Wiederöffnen: Begründung und Liste 600 sichtbar |
| [`screenshots/05-calc-reopen-after-resave.png`](screenshots/05-calc-reopen-after-resave.png) | Nach erneutem Speichern unverändert |
| [`screenshots/06-dispo-override-special-required.png`](screenshots/06-dispo-override-special-required.png) | Dispo mit eingefrorenem Override und Sonderfreigabe |

---

## 7. Bewertung

AT-11 einschließlich Save/Reopen und Zusatznachweis ist auf Release `92c31daa` **VERIFIED**. Der frühere `ACTUAL_BUG` auf `abe16017` ist behoben und historisch im Zusatznachweis dokumentiert.
