# Phase-5-Freigabevorlage – konsolidiert

**Stand:** 2026-12-25  
**Release:** `f2b6a7bc77167ba15e34e743de02ffb4059d9bc6`  
**Staging:** `https://staging.dispo.more-marketing.de` · Migrationen **88**  
**Nachweise:** [`00-abschlussbericht-A-L.md`](00-abschlussbericht-A-L.md) · [`02-readonly-nachpruefung-2026-12-25.md`](02-readonly-nachpruefung-2026-12-25.md)  
**Diese Datei ist die einzige Phase-5-Freigabevorlage.**  

Phase 5 bleibt `IN_PROGRESS`, bis der PO entscheidet.  
Diese Vorlage erklärt Phase 5 **nicht** ACCEPTED und gibt Phase 6 **nicht** frei.

---

## 1. Technischer Stand zur Entscheidung

| Punkt | Ist |
|---|---|
| PR #321 | MERGED · Feature-HEAD `39429e41` · Merge `f2b6a7bc` |
| CI | Pre-Merge `51071985998` SUCCESS · Post-Merge `51082832909` SUCCESS |
| Lokal | `dispo-main` `f2b6a7bc` · `dispo_mat_core` 88 Migrationen |
| Staging | `f2b6a7bc` · 88 Migrationen · HTTPS 200 · Debug aus · Mail `log` · noindex |
| Backup/Restore | Pre-Deploy und Pre-Cleanup vorhanden, SHA256 bestätigt |
| DISPO-UX-02 inkl. FINAL-01…03 | `VERIFIED` |
| PO-Stammdaten Logos/Influencer/Social/Booster/Policies/CRM | unverändert geschützt |

---

## 2. AT-09 / AT-11 / AT-20

| AT | Status | Bedeutung für die Abnahme |
|---|---|---|
| AT-09 | PASS | Unter-Mindest-TKP und OA-Festpreis-Sonderfreigabe auf Restore-Kopie nachgewiesen |
| AT-11 | `NEEDS_SUPPLEMENT` | reguläre Spotproduktion read-only belegt; PRO-005 in der Spot-UI nicht vorhanden |
| AT-20 | PASS | Änderung/Download/Export/Kommentar protokolliert; reine Ansicht nicht |

Fehlender AT-11-Nachweis und fehlende PRO-005-Funktion sind getrennt zu entscheiden.

---

## 3. Getrennte Restpunkte

### 3.1 Tatsächliche Produktbefunde

| ID | Befund | UAT-Relevanz |
|---|---|---|
| FINAL-02 Wizard | OA-/Social-Wizard rendert Calc-Flight-Felder nicht. Gespeicherter Calc-Flight wird übernommen. Ohne Zeitraum bleibt Submit fail-closed. | Kein stiller Fehlabschluss. Erst-Erfassung im OA-/Social-Wizard fehlt. PO entscheidet Akzeptanz oder Folgeauftrag. |
| AT-11 / PRO-005 | Spotproduktion ohne Typ Sonstiges und ohne reguläre Preisüberschreibung mit Begründung/Sonderfreigabe. Enum und Social-Sonstiges existieren, ersetzen PRO-005 nicht. | Kataloglücke. Kein UX-02-Regressionsfehler. Phase-5-Abnahme nur mit bewusster Teilscope-Akzeptanz oder Folgeauftrag. |

Kein neuer `ACTUAL_BUG` in AT-01…21 außer den oben genannten Katalog-/UI-Lücken.

### 3.2 Fehlende Testnachweise

| ID | Was fehlt | Bewertung |
|---|---|---|
| AT-11 PRO-005 | Kein ausführbarer Spot-UI-Lauf für Sonstiges/Überschreibung, weil die UI den Weg nicht anbietet | nicht durch Nachtesten schließbar |
| Staging-Rollenläufe | Phase 5 lief mit Admin; Vier-Augen-Abschluss auf Restore-Kopie | Mitarbeitertests gehören nach Phase 6 |
| UI-STALE-01 Ursachenbeweis | Persistenter Stale ohne Reload nie reproduziert; Ursache nicht dauerhaft nachgewiesen | siehe 3.5 |

Die UX-02-Läufe vom 22.12. wurden am 25.12. nicht wiederholt.

### 3.3 Fachliche Konfigurationsaufgaben

| ID | Stand | Operativ |
|---|---|---|
| S7-PO-04 | Listen 4/2026 und 5/2027 weiter active mit je 41 Items. Soll: bereinigte Revisionen nur mit 6 Required-Paaren. Isolat Option-1 für 2027 PASS. Staging unverändert. | **keine** operative Freigabe. Calculator AT-08 bleibt nutzbar. MDT-Activate weiter fail-closed. |
| Booster-Standardlisten | 13 PO-Listen vorhanden; frühere Lücke „0 Standards“ ist durch PO-Pflege überholt, soweit die 13 Listen den Bedarf decken | keine Änderung in diesem Lauf |

S7-PO-04 ist Konfiguration plus PO-GO, kein Rechenfehler.

### 3.4 Offene PO-Entscheidungen

| ID | Stand | Empfehlung |
|---|---|---|
| S7-PO-04 | Entscheidung Option 1 / Risikoakzeptanz offen | GO Option 1 für 2026 **und** 2027 erst nach eigenem PO-GO; bis dahin zurückstellen möglich |
| Rechnung per Ende | Ist manuell, keine Vorbelegung. Varianten A–D offen. Speicherung nur Monatsnummern ohne Jahr. | kurzfristig Variante **C** bestätigen |
| CRM | Import ausschließlich manuell durch den PO. Staging weiter 3486 / 3 Imports, letzter Apply 02.12. | Phase 4 bleibt offen, bis der PO den Import nachweist |
| AT-11 / PRO-005 | Teilscope oder Folgeauftrag | für Phase 5 als bekannten Teilscope akzeptieren oder Folgeauftrag vor UAT priorisieren |
| FINAL-02 Wizard-Felder | akzeptieren oder Folgeauftrag | für Phase 5 akzeptierbar, weil Submit fail-closed bleibt |
| DA-2026-00028-03 | Rest-Dispo aus geschütztem K-28 nach UX02-Cleanup | vor UAT bereinigen oder bewusst als PO-Bewegung behalten |

### 3.5 Nicht UAT-blockierende Restpunkte

| ID | Befund | Bewertung |
|---|---|---|
| UI-STALE-01 | Ursprünglich: UI wirkt veraltet, bis Reload. Phase 5: Preview-Debounce und kurze Unvollständigkeit nach Speichern erwartet. Persistenter Stale ohne Reload nicht reproduziert. Booster-Clear war CDP-Artefakt, kein Produktfehler. Status bleibt OPEN, weil kein Gegenbeweis und kein Fix. | Nicht UAT-blockierend, solange Reload den Stand korrigiert und kein Rechenfehler bleibt. Mitarbeiter-UAT kann das beobachten. |
| AT-Rest ohne Staging-Replay | AT-01…08, AT-10, AT-12…19, AT-21 früher `FULLY_EVIDENCED` | kein Soft-PASS; kein neuer Staging-Pflichtlauf in diesem Auftrag |
| Historischer Review-Bericht 18.12. | HEAD `79aa2f1a` | nur Historie |

---

## 4. PO-Entscheidung

Der PO setzt die fachliche Abnahme. Nichts davon ist vorausgefüllt.

- [ ] DISPO-UX-02 inkl. FINAL-01…03 auf Staging `f2b6a7bc` fachlich bestätigt
- [ ] FINAL-02-Finding OA/Social-Wizard ohne Calc-Flight-Felder akzeptiert oder als Folgeauftrag priorisiert
- [ ] AT-09 PASS bestätigt
- [ ] AT-20 PASS bestätigt
- [ ] AT-11/PRO-005 als Teilscope akzeptiert **oder** Folgeauftrag vor UAT
- [ ] S7-PO-04 entschieden **oder** bewusst zurückgestellt; Staging unverändert bis eigenes GO
- [ ] Rechnung per Ende: Variante A/B/C/D entschieden; Empfehlung C
- [ ] UI-STALE-01 weiter OPEN belassen **oder** als nicht UAT-blockierend akzeptiert
- [ ] CRM-Import durch den PO nachgewiesen **oder** weiter OPEN; Phase 4 bleibt dann offen
- [ ] UX02-Testdatenbereinigung bestätigt; Umgang mit `DA-2026-00028-03` entschieden
- [ ] Bestandsschutz Logos/Influencer/Social/Booster/CRM bestätigt
- [ ] Phase 5 ACCEPTED **oder** weiter IN_PROGRESS
- [ ] Phase 6 weiterhin **nicht** freigegeben, solange Phase 5 nicht ACCEPTED ist

---

## 5. STOP

Kein CRM-Import. Keine OA-Preislistenänderung. Keine automatische Fakturierungsregel. Keine Mitarbeiterkonten. Keine Mitarbeitertests. Keine Produktionsänderungen. Kein erneutes Deployment. Keine Änderung an PO-Stammdaten. Phase 5 nicht eigenmächtig ACCEPTED. Phase 6 nicht eigenmächtig freigeben.
