# CALC-DISCOUNT-01 + PO-01…10 – Abschlussbericht

**Datum:** 2026-12-16  
**Feature-Branch:** `fix/calc-discount-01-position-ux`  
**Basis `origin/main`:** `cfe414d1` (#315 Docs)  
**Staging-Release (unverändert):** `6950d170`  
**Docs-PR #316:** separat offen (nicht vermischt)

**STOP:** kein Merge/Deploy ohne Review+GO · kein CRM-Import · keine Phase-5-Schreibtests auf Live-Staging · kein `dispo_mat_core`-Schreiben

---

## 1. Ursache der Abweichung (Positionsrabatte)

Die Rabattengine, Persistenz (`position_discounts`), Preview und `DiscountListEditor` waren bereits vorhanden und fachlich korrekt verdrahtet.

Die UI hing jedoch im Wizard-Schritt **„3. Konditionen“** (`step === 2`), während der gewünschte Arbeitsablauf die Pflege **direkt am Werbeelement** unter **„2. Werbeelemente“** verlangt. Zusätzlich zeigte die Konditionen-Überschrift oft nur den Inventarnamen – bei mehreren Werbemitteln desselben Inventars war die Zuordnung nicht eindeutig genug.

---

## 2. Neue UI unter „2. Werbeelemente“

Pro Positionskarte (nach Inventar+Werbemittel):

- `DiscountListEditor` mit Titel **„Positionsrabatte – {Inventar} · {Werbemittel}“**
- Media-Brutto (Preview)
- Hinzufügen / Art / Prozent / Entfernen
- Media-Netto nach Positionsrabatten (`after_position_discount`)
- Social / Festpreis / nicht-rabattfähig: Editor disabled (bestehende Regeln)

Screenshot: `browser/01-werbeelemente-positionsrabatte.png`, `browser/04-reopen-werbeelemente.png`

---

## 3. Überarbeitete Darstellung unter „3. Konditionen“

- **Zusammenfassung Positionsrabatte** (read-only, `data-test="position-discounts-summary"`) – keine zweite Pflege, keine zweite Berechnung
- Produktion weiterhin hier
- **Auftragskonditionen:** Gesamtrabatte + AE unverändert

Screenshot: `browser/02-konditionen-summary-auftrag.png`

---

## 4. Screenshots

| Datei                                           | Inhalt                                             |
| ----------------------------------------------- | -------------------------------------------------- |
| `browser/01-werbeelemente-positionsrabatte.png` | 3 Positionen mit 20 %/10 %/5 % unter Werbeelemente |
| `browser/02-konditionen-summary-auftrag.png`    | Summary + Auftragsrabatt 10 %                      |
| `browser/03-nach-speichern.png`                 | Persistenz                                         |
| `browser/04-reopen-werbeelemente.png`           | Reopen Edit                                        |
| `browser/05-dispo.png`                          | Dispo-Handoff                                      |

---

## 5. Rechnerische Nachweise

| Nachweis                                                                                                   | Ergebnis                                                                                                |
| ---------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------- |
| Unit `LayeredDiscountTest::test_po09_reference_10000_times_080_times_090_equals_7200`                      | **PASS** – 10 000 → 20 % Pos → 10 % Auftrag = **7 200**                                                 |
| Unit `LayeredDiscountTest` gesamt (8 Tests)                                                                | **PASS**                                                                                                |
| Browser UX 3 Positionen (RH Spot 20 %, RH Trailer 10 %, Kombi Spot 5 %) + Auftrag 10 % + Save/Reopen/Dispo | **PASS** (`playwright.calc-discount-01.config.ts` gegen isolierte DB `dispo_calc_discount_ux_20261216`) |

Kaufmännische Verträge unverändert: Positionsrabatte vor Auftrag, multiplikativ, Social hard off, Rollen/Grenzen/Festpreis/Produktion wie zuvor.

---

## 6. Statusmatrix PO-01…10

Legende: **V** = Implementiert und im Browser verifiziert · **A** = Implementiert, Browsernachweis ausstehend · **F** = Fehlerhaft · **N** = Noch nicht umgesetzt

| ID    | Anforderung                               | Status     | Beleg / Bemerkung                                                                                                                   |
| ----- | ----------------------------------------- | ---------- | ----------------------------------------------------------------------------------------------------------------------------------- |
| PO-01 | Social-Zusatzbereiche Admin→Calculator    | **A**      | Admin UI Staging Cutover + Code vorhanden; leistungsartabhängige Calculator-Wirkung **nicht** in diesem Auftrag browser-verifiziert |
| PO-02 | Booster-Standardbeträge vorausfüllen      | **A**      | Admin UI Staging vorhanden; Auto-Fill beim bewussten Hinzufügen im Calculator **ausstehend**                                        |
| PO-03 | SWF-Zeitschienen Admin+Calculator         | **A**      | Admin/Staging + Transfer VERIFIED; Average/Calendar/Anzahl/Option A im Calculator **nicht** voll browser-abgenommen                 |
| PO-04 | Seitenaktualisierung UI-STALE-01          | **F/OPEN** | Weiter offen / nicht als behoben deklariert; in diesem Auftrag nicht reproduziert behoben                                           |
| PO-05 | Online Audio Targeting im Calculator      | **A**      | Engine/UI vorhanden (Pre-UAT); gezielter Browser-Nachweis Targeting add/remove + 2 Dezimalstellen **ausstehend**                    |
| PO-06 | Keine verfrühten Pflichtfehler            | **A**      | Pre-UAT UAT-01 / Code; in diesem Auftrag nicht erneut browser-assertiert                                                            |
| PO-07 | Kunde im Dispoauftrag nachtragen/zuordnen | **A**      | Feature DISPO-CUSTOMER-01 im Code; Browser **ausstehend**                                                                           |
| PO-08 | Kampagnenzeitraum Ableitung               | **A**      | Feature CAMPAIGN-PERIOD-01 im Code; Browser **ausstehend**                                                                          |
| PO-09 | Mediaberater Default/Änderung             | **A**      | Feature DISPO-ADVISOR-01 im Code; Browser **ausstehend**                                                                            |
| PO-10 | Positionsrabatte unter Werbeelemente      | **V**      | UX-Korrektur + isolierter Browser-Workflow inkl. Save/Reopen/Dispo + Screenshots                                                    |

---

## 7. Reproduzierbare offene Fehler

1. **UI-STALE-01 (PO-04):** weiterhin OPEN – kein Fix in diesem PR.
2. **OA S7-PO-04 Aktivierungswiderspruch:** unverändert offen (nicht Gegenstand dieses PR).
3. Keine neuen Soft-PASS; PO-01…09 Calculator-Tiefenprüfungen bewusst als **A** (ausstehend Phase 5), nicht als erfüllt deklariert.

---

## 8. PR, Feature-HEAD, CI

| Feld                 | Wert                                                                                                      |
| -------------------- | --------------------------------------------------------------------------------------------------------- |
| Branch               | `fix/calc-discount-01-position-ux`                                                                        |
| Feature-HEAD         | `7c4bda02`                                                                                                |
| PR                   | [#317](https://github.com/MORE-m/dispo/pull/317)                                                          |
| CI                   | nach Push; Merge/Deploy nur mit gesondertem GO                                                            |
| Geänderte Kern-Datei | `resources/js/pages/calculations/wizard.tsx`                                                              |
| Tests                | `tests/e2e/calc-discount-01-position-ux.spec.ts`, Anpassung UAT-04; Unit LayeredDiscount unverändert PASS |

---

## 9. Empfohlener nächster Schritt

1. Review + CI des Funktions-PR.
2. Docs-PR **#316** separat mergen (falls noch offen).
3. Nach GO: Staging-Deploy des Fix-Release.
4. Danach Phase-5-Browserabnahme PO-01…09 (schreibend nur nach Freigabe) und ggf. CRM-Import-GO.

**Kein ungeprüfter Merge. Kein ungeprüftes Staging-Deployment.**
