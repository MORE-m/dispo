# Phase-5-Freigabevorlage – konsolidiert

**Stand:** 2026-12-31  
**Release:** `578d6bbcd03921b86c4aee4a7626a171b2665657`  
**Staging:** `https://staging.dispo.more-marketing.de` · Migrationen **93**  
**Diese Datei ist die einzige Phase-5-Freigabevorlage.**  

Nachweise:

- UX-03 Final Gate, Merge und Staging 31.12. [`../po-pre-uat-ux-03-2026-12-31/00-abschlussbericht.md`](../po-pre-uat-ux-03-2026-12-31/00-abschlussbericht.md)
- Go-live-Readiness 31.12. [`../po-phase5-final-2026-12-31/01-golive-readiness.md`](../po-phase5-final-2026-12-31/01-golive-readiness.md)
- PO-SPOT-INDEX-1 Merge/Staging 29.12. [`../po-spot-index-1-merge-staging-2026-12-29/00-abschlussbericht.md`](../po-spot-index-1-merge-staging-2026-12-29/00-abschlussbericht.md)
- Konsolidierter Abschluss 26.12. [`../po-go-phase45-abschluss-uat-vorbereitung-2026-12-26/00-abschlussbericht-A-L.md`](../po-go-phase45-abschluss-uat-vorbereitung-2026-12-26/00-abschlussbericht-A-L.md)
- AT-11 finaler Reopen-Nachweis [`../po-go-phase45-abschluss-uat-vorbereitung-2026-12-26/at-11-reopen-final/00-nachweis.md`](../po-go-phase45-abschluss-uat-vorbereitung-2026-12-26/at-11-reopen-final/00-nachweis.md)
- CRM-Import-Nachprüfung 26.12. [`../po-go-phase45-abschluss-uat-vorbereitung-2026-12-26/07-crm-import-nachpruefung.md`](../po-go-phase45-abschluss-uat-vorbereitung-2026-12-26/07-crm-import-nachpruefung.md)
- Historische UX-02-Berichte 22./25.12. in diesem Ordner, unverändert
- Historischer Vorlagenstand 26.12.2026 auf Release `92c31daa` / 90 Migrationen ist durch diesen Stand abgelöst

Phase 4 ist fachlich **ACCEPTED**.  
Phase 5 bleibt `IN_PROGRESS`, bis der PO entscheidet.  
Diese Vorlage erklärt Phase 5 **nicht** ACCEPTED und gibt Phase 6 **nicht** frei.

---

## 1. Technisch VERIFIED

| Punkt | Ist 31.12.2026 |
|---|---|
| `origin/main` / Staging | `578d6bbc` · Merge-Commit nach #332 |
| PR #332 | MERGED 31.12.2026 11:23:30Z · HEAD `8da3a676` · Merge `578d6bbc` |
| CI #332 | Pre-Merge `52939370239` SUCCESS · Post-Merge `52955772710` SUCCESS · `ci` / `mysql` / `e2e-spt008` |
| Migrationen | Staging **93** · letzte `2026_12_30_150000_po_pre_uat_ux_03_final_production` |
| Staging-Deploy | Tarball SHA-256 `e66ce4f1ab036242152c884f91aa1fdfca24aaf69e4ba4db661bd6d2baac80fc` · Login 200 · `X-Robots-Tag: noindex, nofollow` · `.env` / `APP_KEY` unverändert |
| Backup/Restore UX-03 | Host-Dump SHA-256 `761ee51e8d6fcd889f32a122d1f8acc8ab343904606435f274bd6e5da5dfd5f2` · Restore 92 Migrationen · Generalprobe 92 → 93 |
| PO-SPOT-INDEX-1 | #330 MERGED `ddcd7ed0` · Staging damals 92 · Staffelverwaltung auf Staging abgenommen |
| Staffel 2026 | `110 / 105 / 100 / 95` unverändert |
| Staffel 2027 | aktiv `112 / 108 / 100 / 95` · von UX-03 nur gelesen |
| AT-11 | `VERIFIED` auf `92c31daa`, nicht wiederholt |
| S7-PO-04 Option 1 | Listen 6/7 active je 6 Paare; 4/5 archived |
| CRM-Import | Import 5 `applied` · 3500 Accounts am 26.12. · Phase 4 `ACCEPTED` |
| Frühere Produkt-PRs | #321 DISPO-UX-02 · #324 FINAL-PROD-01 · #326 Hotfix · #328 Reopen · #329 Carbon 3.17.0 · jeweils MERGED und CI PASS |

Kein Staging-Redeploy für den anschließenden reinen Dokumentations-PR. Der finale Produkt-Release `578d6bbc` ist aktiv.

---

## 2. Technisch und fachlich nachgewiesen

Diese Punkte sind nachgewiesen. Die fachliche Bestätigung von Phase 5 bleibt PO-Sache. Bestandene frühere Läufe wurden nicht wiederholt.

| Bereich | Nachweisstand |
|---|---|
| DISPO-UX-02 inkl. positionsbezogene Zeiträume, Auto-Gesamtzeitraum, begründete Ausnahmen, Rechnungsempfänger-Pflicht | `VERIFIED` 22.12.; Flugzeitraum-Ausnahme 31.12. erneut Playwright 10/10 und Staging-Vorschau |
| Rechnung per Ende Variante B inkl. manueller Anpassung und Jahreswechsel | `VERIFIED` Restore 26.12. |
| OA-/Social-Calc-Flight-Felder | `VERIFIED` durch FINAL-PROD-01 / #324 |
| AT-09 | PASS, vorhandener Restore-Nachweis erhalten |
| AT-20 | PASS, vorhandener Live-Nachweis erhalten |
| AT-11 Katalog + PRO-005 inkl. Save/Reopen/Edit und Zusatznachweis | `VERIFIED` auf `92c31daa` |
| Gemischte Kalkulation, Save/Reopen/Edit, Calc→Dispo, Teilübernahme, Revision | nach Hotfix `VERIFIED` |
| Historische Preis- und Snapshot-Stabilität | geschützte Vorgänge und Staffelpins unverändert |
| AT-01…21 | alle 21 `FULLY_EVIDENCED` am 26.12.; kein Soft-PASS; nicht wiederholt |
| PO-SPOT-INDEX-1 SI-01…SI-07 | technisch und auf Staging `VERIFIED`; Staffel 2027 operativ aktiv |
| PO-PRE-UAT-UX-03 inkl. PRO-01 bis PRO-09 | lokal und auf Staging `VERIFIED`; Merge #332 |
| Produktion 2027 mit aktiver Staffel | Staging-Abnahme Werbespot, Jobspot, OA, Podcast, Events, Social-Zusatzkosten |
| Standardangebot mit Produktion | `SA-2026-00001` Freeze v5; Übernahme mit Bestätigung individueller Preise |
| Free-Position-Preisjahr | historisch fehlendes Jahr sichtbar; Speichern nach bewusster Jahreswahl |
| Dispo-S-Zeilen Preisjahr | `DA-2026-00056-01` `price_year=2027`, Quelle `list` / `individual` |
| Nicht freigegebene Werbemittel | bleiben gesperrt; Produktionsfreigabe öffnet keine Buchbarkeit |

### AT-09 / AT-11 / AT-20

| AT | Status | Bedeutung |
|---|---|---|
| AT-09 | PASS | Unter-Mindest-TKP und OA-Festpreis-Sonderfreigabe auf Restore-Kopie |
| AT-11 | `VERIFIED` | Katalogwege, Save/Reopen/Edit der Override-Begründung, Sonderfreigabe-Erteilung und Abschluss ohne Admin-Override |
| AT-20 | PASS | Änderung/Download/Export/Kommentar protokolliert; reine Ansicht nicht |

### PRO-01 bis PRO-09

| ID | Nachweis |
|---|---|
| PRO-01 | Individuelle Spotproduktion ohne Liste, `spot_production` muss nicht auf Sonstiges wechseln |
| PRO-02 | Admin kann optionale Produktionslisten für OA, Podcast und Events anlegen; keine operativen Preise erfunden |
| PRO-03 | Freie Positionen speichern explizites Preisjahr; historische Positionen ohne Jahr bleiben ohne spekulative Zuordnung |
| PRO-04 | Standardangebote enthalten Produktion; Übernahme löst Listenpreise neu auf und verlangt Bestätigung individueller Preise |
| PRO-05 | Social behält Social-Media-Produktion, Influencer-Produktion, Fremdkosten und Sonstiges |
| PRO-06 | Individuelle Produktion bei den freigegebenen Werbemitteln; Social nutzt den Zusatzkostenpfad |
| PRO-07 / PRO-08 | Individuelle Produktionskosten ohne Liste sind nicht rabatt- und nicht AE-fähig |
| PRO-09 | Listenabweichung behält Begründung und Sonderfreigabe; Preisquellenwechsel umgeht die Freigabe nicht |

---

## 3. Offene fachliche Entscheidungen

Diese Punkte sind keine Produktfehler. Sie brauchen eine PO-Entscheidung, bevor Phase 5 formal abgeschlossen und Phase 6 vorbereitet werden kann.

| ID | Stand | Folge |
|---|---|---|
| GLB-14 Staffel 2027 | operativ aktiv und rechnerisch geprüft; fachliche PO-Abnahme offen | Pre-UAT-/Go-live-Blocker bleibt bis zur PO-Abnahme |
| Formale Phase-5-Abnahme | Vorlage liegt vor, ACCEPTED nicht gesetzt | Phase 5 bleibt `IN_PROGRESS` |
| PO-04 optionale Produktionslisten 2027 | 8/8 Spotproduktion 2027 vorhanden; OA, Podcast und Event-Kombis ohne Produktionsliste | PO bestätigt, ob Individualpreis für UAT und Go-live genügt |
| Umgang mit Staging-Testdaten | nach UX-03 bewusst belassen | vor Mitarbeiter-UAT bereinigen oder bewusst behalten |
| UI-STALE-01 | OPEN, nicht reproduziert | als nicht UAT-blockierend belassen oder Beobachtungspunkt in der UAT |
| Phase 6 | nicht freigegeben | erst nach Phase-5-ACCEPTED und eigener Vorbereitung |

---

## 4. Echte UAT-Blocker

Diese Punkte verhindern den Start der Mitarbeiter-UAT. Sie sind nicht automatisch Phase-5-Produktfehler.

| ID | Art | Stand |
|---|---|---|
| Phase 5 nicht ACCEPTED | PO-Entscheidung | formale Gesamtabnahme offen |
| GLB-14 | PO-Entscheidung | fachliche Abnahme der Staffel 2027 offen |
| Verkäufer-Rollenprüfung | Nachweis | Live-Login mit Verkäuferkonto steht aus; Staging hat kein Sales-Konto; kein Konto angelegt |
| Testdatenbereinigung vor UAT | operatives Gate | Phase-5-Bewegungen nach UX-03 belassen; keine Löschung in diesem Auftrag |
| PO-04 Preise 2027 | PO-Bestätigung | Spot- und OA-Werbepreise 2027 sowie 8 Spotproduktionslisten vorhanden; optionale OA-/Podcast-/Event-Produktionslisten fehlen |
| Mitarbeiterkonten | Phase 6 | keine Anlage, keine Einladungen ohne gesondertes PO-GO |

Der frühere AT-11-Reopen-Fehler ist mit #328 behoben. UX-03 ist gemergt und auf Staging abgenommen.

---

## 5. Nicht UAT-blockierende Restpunkte

| ID | Befund | Bewertung |
|---|---|---|
| UI-STALE-01 | Persistenter Stale ohne Reload nicht reproduziert | OPEN als bekanntes Finding; UAT beobachtet die Anzeige |
| Social-Sidebar „Noch keine Menge“ | Betrag und Dispo-Freeze korrekt | Anzeige, kein Rechenfehler |
| Staging-Rollenläufe Phase 5 | mit Admin; Vier-Augen auf Restore-Kopie | Mitarbeitertests gehören nach Phase 6; Verkäufer-Live-Login bleibt gesondert offen |
| AT-01…08, AT-10, AT-12…19, AT-21 | früher `FULLY_EVIDENCED`, nicht erneut auf Staging gespielt | kein Soft-PASS; kein neuer Pflichtlauf |
| Kalkulationskopie | kein Produktpfad | nicht prüfbar, nicht blockierend |
| Einzelne Radio-Profile | gleicher Produktionseditor; nicht jedes Profil einzeln gespeichert | Feature- und Stichprobenachweis, kein bekannter Produktfehler |
| MariaDB-Bestandstests | `SwfTrailerCatalogMigrationTest`, `MasterDataTransferImporterV2PhaseBTest` | Testdialekt, keine UX-03-Regression; GitHub-CI `mysql` bleibt das Pflicht-Gate |
| Lokal fehlende Staffel 2027 | `dispo_mat_core` ohne Staffel 2027 | lokale 2027-Spotkalkulation bleibt fail-closed; Staffel nicht angelegt |
| Historische Vorlagen 22./25./26.12. | ältere Releases | nur Historie |
| Nummernkreise | nicht zurückgesetzt | erwartet |

---

## 6. Aktueller Testdatenbestand

Keine Löschung in diesem Auftrag. Kein Nummernkreis-Reset.

Stand nach UX-03-Abnahme 31.12.2026, aus den vorhandenen Berichten:

| Bestand | Nachweis |
|---|---|
| Restore vor UX-03-Deploy | Calc **2** · Dispo **4** · Users **4** · CRM **3501** |
| Unverändert belassen | `K-2026-00054` N/N 15.792,00 · `K-2026-00055` N/N 15.964,75 |
| UX-03-ACC belassen | `K-2026-00056` · `K-2026-00057` · `K-2026-00058` · `SA-2026-00001` · `DA-2026-00056-01` |
| Vorläufiger CRM-Datensatz | `UX-03-ACC-SA-Kunde` · CRM 3501 → 3502 |
| Staffeln und Preise | 2026/2027 und Produktionslisten SHA-256 unverändert |

Die vier Restore-Dispos sind im 31.12.-Bericht nicht einzeln nummeriert. Die PO-Entscheidung zur Bereinigung muss den gesamten aktuellen Bewegungsbestand umfassen, nicht nur die UX-03-ACC-Vorgänge.

Die Restliste vom 26.12.2026 mit K-23/27/28/48/50/51 ist **historisch**. Diese Vorgänge wurden am 29.12.2026 nach PO-SPOT-INDEX-1 als Testdaten bereinigt.

---

## 7. Noch erforderliche PO-Entscheidungen

| ID | Stand | Empfehlung |
|---|---|---|
| GLB-14 | Staffel 2027 aktiv `112 / 108 / 100 / 95` | fachlich abnehmen oder Werte korrigieren; keine Änderung durch diesen Auftrag |
| Phase 5 | formal offen | PO setzt ACCEPTED oder belässt `IN_PROGRESS` |
| PO-04 optionale Listen | OA/Podcast/Events ohne Produktionsliste 2027 | Individualpreis für UAT akzeptieren oder Listen vor UAT liefern; keine erfundenen Preise |
| Testdaten | K-54/K-55, UX-03-ACC, Restore-Dispos, vorläufiger CRM-Satz | vor UAT bereinigen oder bewusst als Nachweis behalten; Nummernkreis nicht zurücksetzen |
| Verkäufer-Rollenprüfung | Live-Login offen | in Phase 6 ein Sales-Konto mit gesondertem GO anlegen und prüfen |
| UI-STALE-01 | OPEN | als nicht UAT-blockierend akzeptieren |
| Phase 6 | nicht freigegeben | erst nach Phase-5-ACCEPTED und eigener Vorbereitung |

S7-PO-04 Option 1, Rechnung per Ende Variante B, FINAL-PROD-01, CRM-Import 5, PO-SPOT-INDEX-1 und UX-03 inkl. PRO-01 bis PRO-09 sind nachgewiesen. Phase 4 ist ACCEPTED.

---

## 8. PO-Entscheidung

Der PO setzt die fachliche Abnahme von Phase 5. Phase 4 ist bereits ACCEPTED. Nichts davon ist vorausgefüllt.

- [ ] Release `578d6bbc` und 93 Migrationen auf Staging bestätigt
- [ ] PR #332 Merge, Pre-Merge-CI `52939370239` und Post-Merge-CI `52955772710` bestätigt
- [ ] PO-PRE-UAT-UX-03 inkl. PRO-01 bis PRO-09 fachlich bestätigt
- [ ] PO-SPOT-INDEX-1 technisch bestätigt
- [ ] Staffel 2027 `112 / 108 / 100 / 95` fachlich abgenommen **oder** Korrektur beauftragt; GLB-14 bleibt bis dahin offen
- [ ] DISPO-UX-02 inkl. Zeitraum, Ausnahme und Rechnungsempfänger bestätigt
- [ ] Rechnung per Ende Variante B bestätigt
- [ ] FINAL-PROD-01 Calc-Flight OA/Social/Free bestätigt
- [ ] AT-09 PASS bestätigt
- [ ] AT-20 PASS bestätigt
- [ ] AT-11 einschließlich Save/Reopen und Zusatznachweis bestätigt
- [ ] S7-PO-04 Option 1 bestätigt
- [ ] UI-STALE-01 weiter OPEN belassen oder als nicht UAT-blockierend akzeptiert
- [ ] Umgang mit Staging-Testdaten K-54/K-55, UX-03-ACC-Vorgängen, Restore-Dispos und `UX-03-ACC-SA-Kunde` entschieden
- [ ] PO-04: 8/8 Spotproduktion 2027 bestätigt; Umgang mit fehlenden optionalen OA-/Podcast-/Event-Produktionslisten entschieden
- [ ] Verkäufer-Rollenprüfung bleibt vor Mitarbeiter-UAT offen und braucht ein Sales-Konto nach Phase-6-GO
- [ ] Bestandsschutz Logos/Influencer/Social/Booster/Policies/Benutzer bestätigt; CRM-Import 5 und der vorläufige UX-03-Satz getrennt bewertet
- [ ] Phase 5 ACCEPTED **oder** weiter `IN_PROGRESS`
- [ ] Phase 6 weiterhin **nicht** freigegeben, solange Phase 5 nicht ACCEPTED ist

---

## 9. STOP

Kein Staging-Redeploy. Keine Datenbankänderung. Keine Testdatenlöschung. Keine Änderung der Indexstaffel 2027. Keine eigenständige Schließung von GLB-14. Keine eigenständige Phase-5-Freigabe. Keine Mitarbeiterkonten. Keine Einladungen. Keine Mitarbeiter-UAT. Keine Produktionsänderungen. Kein MDT-Apply. Phase 5 nicht eigenmächtig ACCEPTED. Phase 6 nicht eigenmächtig freigeben.
