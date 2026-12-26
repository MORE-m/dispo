# Phase-5-Freigabevorlage – konsolidiert

**Stand:** 2026-12-26  
**Release:** `92c31daaff97e1e9bc640f3ba2988cb3016824e7`  
**Staging:** `https://staging.dispo.more-marketing.de` · Migrationen **90**  
**Diese Datei ist die einzige Phase-5-Freigabevorlage.**  

Nachweise:

- Konsolidierter Abschluss [`../po-go-phase45-abschluss-uat-vorbereitung-2026-12-26/00-abschlussbericht-A-L.md`](../po-go-phase45-abschluss-uat-vorbereitung-2026-12-26/00-abschlussbericht-A-L.md)
- Lesender Ist-Stand 26.12. [`../po-go-phase45-abschluss-uat-vorbereitung-2026-12-26/01-readonly-iststand.md`](../po-go-phase45-abschluss-uat-vorbereitung-2026-12-26/01-readonly-iststand.md)
- CRM-Import-Nachprüfung 26.12. [`../po-go-phase45-abschluss-uat-vorbereitung-2026-12-26/07-crm-import-nachpruefung.md`](../po-go-phase45-abschluss-uat-vorbereitung-2026-12-26/07-crm-import-nachpruefung.md)
- AT-11 finaler Reopen-Nachweis [`../po-go-phase45-abschluss-uat-vorbereitung-2026-12-26/at-11-reopen-final/00-nachweis.md`](../po-go-phase45-abschluss-uat-vorbereitung-2026-12-26/at-11-reopen-final/00-nachweis.md)
- Operativer Hotfix-Bericht 26.12. [`../po-go-calc-position-identity-hotfix-2026-12-26/00-abschlussbericht.md`](../po-go-calc-position-identity-hotfix-2026-12-26/00-abschlussbericht.md)
- Historische UX-02-Berichte 22./25.12. in diesem Ordner, unverändert

Phase 4 ist fachlich **ACCEPTED**.  
Phase 5 bleibt `IN_PROGRESS`, bis der PO entscheidet.  
Diese Vorlage erklärt Phase 5 **nicht** ACCEPTED und gibt Phase 6 **nicht** frei.

---

## 1. Technisch VERIFIED

| Punkt | Ist 26.12.2026 |
|---|---|
| `origin/main` / lokal / Staging | `92c31daa` · Frontend-Manifest SHA256 identisch |
| PR #329 | MERGED · HEAD `dddd3a41` · Merge `15311506` · Carbon 3.15.2 → 3.17.0 |
| CI #329 | Pre-Merge `51955781530` SUCCESS · Post-Merge `51963396832` SUCCESS · `ci` / `mysql` / `e2e-spt008` |
| PR #328 | MERGED · HEAD `4792e140` · Merge `92c31daa` |
| CI #328 | Pre-Merge `51963470079` SUCCESS · Post-Merge `51973362862` SUCCESS · `ci` / `mysql` / `e2e-spt008` |
| Migrationen | lokal und Staging **90** · letzte `2026_12_25_150000_pro_005_production_override_and_other` |
| Host | HTTPS `/login` 200 · HTTP→HTTPS 301 · `APP_DEBUG=false` · `MAIL_MAILER=log` · robots `Disallow: /` · `X-Robots-Tag: noindex, nofollow` · App-Login, kein Basic Auth |
| Backup/Restore | Host-Dumps Pre-Deploy, Accept und Pre-Cleanup sowie lokaler Dump SHA256 bestätigt; Restore-Kopien lokal vorhanden |
| S7-PO-04 Option 1 | Listen 6/7 active je 6 Paare; 4/5 archived mit 41 Items; `assertActivatable` PASS; lokal und Staging gleich |
| Hotfix Positionszuordnung | gemischte Speicherung Radio/OA/Social nach #326 abgeschlossen |
| PO-Stammdaten | Logos, Influencer, Social, Booster, Policies, Benutzer unverändert; CRM 3500 nach Import 5 |
| CRM-Import | Import 5 `applied` · 14 neu · 15 neue Version · 3470 unverändert · 0 Konflikte · `VERIFIED` · Phase 4 `ACCEPTED` |
| AT-11 Save/Reopen | auf `92c31daa` nachgewiesen einschließlich erneutem Speichern |

Kein erneutes Deployment für den anschließenden reinen Dokumentations-Merge. Der finale Produkt-Release `92c31daa` ist aktiv.

---

## 2. Fachlich nachgewiesen

Diese Punkte sind nachgewiesen. Die fachliche Bestätigung von Phase 5 bleibt PO-Sache. Phase 4 ist ACCEPTED.

| Bereich | Nachweisstand |
|---|---|
| DISPO-UX-02 inkl. positionsbezogene Zeiträume, Auto-Gesamtzeitraum, begründete Ausnahmen, Rechnungsempfänger-Pflicht | `VERIFIED` 22.12., nicht wiederholt |
| Rechnung per Ende Variante B inkl. manueller Anpassung und Jahreswechsel | `VERIFIED` Restore 26.12. |
| OA-/Social-Calc-Flight-Felder | `VERIFIED` durch FINAL-PROD-01 / #324 |
| AT-09 | PASS, vorhandener Restore-Nachweis erhalten |
| AT-20 | PASS, vorhandener Live-Nachweis erhalten |
| AT-11 Katalog + PRO-005 inkl. Save/Reopen/Edit und Zusatznachweis | `VERIFIED` auf `92c31daa` |
| Gemischte Kalkulation, Save/Reopen/Edit, Calc→Dispo, Teilübernahme, Revision | nach Hotfix `VERIFIED` |
| Historische Preis- und Snapshot-Stabilität | geschützte Vorgänge K-23/K-27/K-28 unverändert |
| AT-01…21 | siehe Matrix; kein Soft-PASS |

### AT-09 / AT-11 / AT-20

| AT | Status | Bedeutung |
|---|---|---|
| AT-09 | PASS | Unter-Mindest-TKP und OA-Festpreis-Sonderfreigabe auf Restore-Kopie |
| AT-11 | `VERIFIED` | Katalogwege, Save/Reopen/Edit der Override-Begründung, Sonderfreigabe-Erteilung und Abschluss ohne Admin-Override |
| AT-20 | PASS | Änderung/Download/Export/Kommentar protokolliert; reine Ansicht nicht |

---

## 3. Tatsächlich noch offene Blocker

| ID | Art | Stand | Folge |
|---|---|---|---|
| Formale PO-Abnahme Phase 5 | Entscheidung | Vorlage liegt vor, ACCEPTED nicht gesetzt | Phase 5 bleibt `IN_PROGRESS` |

Der frühere Reopen-Fehler ist mit #328 behoben, deployed und auf dem finalen Release nachgewiesen.

Nachweis AT-11: [`../po-go-phase45-abschluss-uat-vorbereitung-2026-12-26/at-11-reopen-final/00-nachweis.md`](../po-go-phase45-abschluss-uat-vorbereitung-2026-12-26/at-11-reopen-final/00-nachweis.md)

### AT-11 – getrennte Bewertung, kein Soft-PASS

| Teil | Status | Einordnung |
|---|---|---|
| Menge 0 speichern/wiederöffnen | PASS | Restore-Kopie |
| Preislistenpin nach Admin-Preisänderung | PASS | Restore-Kopie, gespeichert bleibt 600 |
| Regulärer Listenpreis | PASS | Live-Staging |
| Typ Sonstiges mit freiem Preis | PASS | Live-Staging |
| Override ohne Begründung | PASS fail-closed | Live-Staging |
| Override mit Begründung speichern | PASS | Live `92c31daa`, DB 400 / 600 / Begründung |
| Override speichern und wiederöffnen | PASS | Begründung sichtbar und editierbar, Liste 600 |
| Erneutes Speichern ohne Datenverlust | PASS | Live `92c31daa`, `lock_version=2` |
| Override mit Begründung in Dispo | PASS | `DA-2026-00052-01` |
| Sonderfreigabe ausgelöst | PASS | Live und Restore |
| Ersteller kann eigene Freigabe nicht erteilen | PASS | Restore-Kopie |
| Sonderfreigabe durch zweite Person erteilt | PASS | Restore-Freigeber, Audit vorhanden |
| Override-Auftrag bis Abgeschlossen ohne Admin-Override | PASS | Status Abgeschlossen, `override=false` |

AT-11 einschließlich Zusatznachweis ist deshalb vollständig **VERIFIED**.

---

## 4. Nicht UAT-blockierende Restpunkte

| ID | Befund | Bewertung |
|---|---|---|
| UI-STALE-01 | Persistenter Stale ohne Reload nicht reproduziert. Nicht erneut untersucht. | OPEN als bekanntes Finding. Mitarbeiter-UAT beobachtet Anzeige nach Positionsänderung, Speicherung, Positionswechsel, Preview und ohne Reload |
| Social-Sidebar „Noch keine Menge“ | Betrag 100,00 € und Dispo-Freeze korrekt | Anzeige, kein Rechenfehler |
| Staging-Rollenläufe | Phase 5 mit Admin; Vier-Augen auf Restore-Kopie | Mitarbeitertests gehören nach Phase 6 |
| AT-01…08, AT-10, AT-12…19, AT-21 | früher `FULLY_EVIDENCED`, nicht erneut auf Staging gespielt | kein Soft-PASS; kein neuer Pflichtlauf |
| Kalkulationskopie | kein Produktpfad | nicht prüfbar, nicht blockierend |
| Historische Vorlagen 22./25.12. | ältere Releases | nur Historie |
| Nummernkreis nach AT-11-Lauf | `last_seq=52` nach markierter Bereinigung | erwartet, nicht zurücksetzen |

---

## 5. Noch erforderliche PO-Entscheidungen

| ID | Stand | Empfehlung |
|---|---|---|
| Restbewegungen vor UAT | K-23/27/28 geschützt; Rest K-48, K-50 und K-51 | vor Phase 6 bereinigen oder bewusst behalten; Nummernkreis nicht zurücksetzen |
| `DA-2026-00028-03` | Rest-Dispo aus geschütztem K-28 | vor UAT bereinigen oder als PO-Bewegung behalten |
| UI-STALE-01 | OPEN, nicht reproduziert | als nicht UAT-blockierend akzeptieren, Beobachtungspunkt in der UAT |
| Phase 5 | formal offen | PO setzt ACCEPTED oder belässt `IN_PROGRESS` |
| Phase 6 | nicht freigegeben | erst nach Phase-5-ACCEPTED und eigener Phase-6-Vorbereitung |

S7-PO-04 Option 1, Rechnung per Ende Variante B, FINAL-PROD-01 und der CRM-Import 5 sind nachgewiesen. Phase 4 ist ACCEPTED.

---

## 6. PO-Entscheidung

Der PO setzt die fachliche Abnahme von Phase 5. Phase 4 ist bereits ACCEPTED. Nichts davon ist vorausgefüllt.

- [ ] Release `92c31daa` lokal und Staging bestätigt
- [ ] Hotfix #326 und gemischte Speicherung Radio/OA/Social fachlich bestätigt
- [ ] DISPO-UX-02 inkl. Zeitraum, Ausnahme und Rechnungsempfänger bestätigt
- [ ] Rechnung per Ende Variante B bestätigt
- [ ] FINAL-PROD-01 Calc-Flight OA/Social/Free bestätigt
- [ ] AT-09 PASS bestätigt
- [ ] AT-20 PASS bestätigt
- [ ] AT-11 einschließlich Save/Reopen und Zusatznachweis bestätigt
- [ ] S7-PO-04 Option 1 bestätigt
- [ ] UI-STALE-01 weiter OPEN belassen oder als nicht UAT-blockierend akzeptiert
- [ ] Umgang mit Restbewegungen K-48, K-50, K-51 und `DA-2026-00028-03` entschieden
- [ ] Variante vollständig saubere UAT nur nach ausdrücklicher PO-Bestätigung, dass sämtliche Restvorgänge Testdaten sind
- [ ] Bestandsschutz Logos/Influencer/Social/Booster/Policies/Benutzer bestätigt; CRM 3500 nach Import 5 erhalten
- [ ] Phase 5 ACCEPTED **oder** weiter `IN_PROGRESS`
- [ ] Phase 6 weiterhin **nicht** freigegeben, solange Phase 5 nicht ACCEPTED ist

---

## 7. STOP

Kein erneuter CRM-Import durch Cursor. Keine OA-Preislistenänderung. Keine Löschung bestehender Restbewegungen. Keine Mitarbeiterkonten. Keine Mitarbeitereinladungen. Keine Mitarbeitertests. Keine Produktionsänderungen. Kein MDT-Apply. Kein erneutes Deployment für den Dokumentations-Merge. Phase 5 nicht eigenmächtig ACCEPTED. Phase 6 nicht eigenmächtig freigeben.
