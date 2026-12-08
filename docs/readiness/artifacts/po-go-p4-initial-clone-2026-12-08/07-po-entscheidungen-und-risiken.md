# 07 – PO-Entscheidungen und Risiken WP-P4-INITIAL-CLONE

**Stand:** 2026-12-08 · Alle Punkte **offen** (kein ACCEPTED). Empfehlungen sind Vorschläge, keine Beschlüsse. Messbasis: read-only Inventur laut `00-overview.md`.

## Übersicht

| ID | Thema | Dringlichkeit | Empfehlung |
|---|---|---|---|
| **D-01** | Umsetzungsvariante: A tabellenweiser Ersatz vs. B komplette DB ersetzen | vor Generalprobe | **A** |
| **D-02** | **CRM im Clone:** `include` vs. `exclude` – **ID-Kollisionsrisiko** | **vor Clone-Bereinigung** | **`exclude`** (CRM weiter über regulären Import) |
| **D-03** | **OA-TKP-Status** (S7-PO-04 bleibt NICHT behoben, Clone umgeht Guard) | **vor Cutover** | A: bewusst als `active` übernehmen + dokumentierte Risikoakzeptanz |
| D-04 | CRM-PII/Mail auf Staging | vor Cutover | Guard/`log`, kein SMTP bis Allowlist |
| D-05 | Preislisten gehen ohne Draft-/Status-Apply direkt `active` auf Staging | vor Cutover | akzeptieren (Clone = Ist lokal ACCEPTED) |
| D-06 | `social_price_lists`-Drift (1 Zeile, unit_price 1234) | vor Clone-Bereinigung | im Clone entfernen (Soll: keine Social-Standardpreise) |
| D-07 | Benutzer: keine lokale Übernahme; Staging-Admin bleibt; UAT-Konten Phase 6 | informativ | bestätigen |
| D-08 | Indexierungsschutz (noindex/robots) Umsetzungsweg | vor Phase 5 / vor UAT | O1 Host-Ebene |
| D-09 | Entscheidung „Gate-G-Ausnahme vs OA-S7-PO-04“ (Vorlage 08.12.) für Erstbefüllung | – | **gegenstandslos** für den Clone-Weg; bleibt nur für späteren MDT-Lauf |

---

## D-02 – CRM: ID-Kollisionsrisiko (**PO-Entscheidung nötig – potenziell unsicher**)

**Messung (08.12., read-only):**

| | Lokal `dispo_mat_core` | Staging (Backup 08.12.) |
|---|---:|---:|
| `crm_accounts` | 3460 | 3486 |
| Salesforce-ID in beiden | 3453 | 3453 |
| nur lokal | 7 (alle `provisional`, ohne SF-ID: Smoke-/Pilot-Testkunden) | – |
| nur Staging | – | **32** reale Importkonten (+ 1 provisorischer) |
| PK-Bereich | 1…3463 | 1…3486 |
| Konten mit gleicher PK **und** gleicher SF-ID | **0** | |

**Konsequenz:** Die Primärschlüssel-Räume sind **unabhängig**. Ein Ersatz von `crm_accounts` aus dem Clone ändert **jede** PK auf Staging.

| Risiko | Bewertung heute | Bewertung später |
|---|---|---|
| FK-Brüche (`calculations`, `dispo_orders` → `crm_accounts`) | **kein Bruch**, solange Staging 0/0 Kalkulationen/Dispo hat (Precondition C2) | **unsicher**, sobald UAT-/Testdaten existieren: ein erneuter CRM-Ersatz per ID würde Verweise stillschweigend auf **falsche Kunden** umbiegen (kein FK-Fehler, da IDs weiter existieren!) |
| Verlust von 32 realen Staging-Konten | tritt bei `include` ein (bis zum CSV-Import 12-05 mit 3749 Zeilen) | – |
| Test-/Smoke-Kunden auf Staging | bei `include` nur nach Entfernen der 7 provisorischen (im Skript vorgesehen) | – |
| Versionsreferenzen auf lokale User/Importläufe (3458/3453) | im Clone auf `NULL` zu setzen (Skript) | – |
| Parallelität zu regulärem CRM-Import (PO-CRM-IMPORT-PATH-1, Matching über Salesforce-ID) | Import ist ID-unabhängig und bleibt gültig | Doppelpflege vermeiden |

**Optionen**

| Option | Inhalt | Vorteil | Nachteil |
|---|---|---|---|
| **`exclude` (Empfehlung)** | CRM nicht Teil des Transfers; Staging-CRM (3486) bleibt; Aktualisierung per regulärem Import (P4-E, CSV 12-05, 3749 Zeilen) | keine PK-Änderung, kein Verlust der 32, kein Testkundenrisiko, Importpfad PO-CRM-IMPORT-PATH-1 unverändert, entspricht PO-01 | weicht vom Wortlaut „volle Kopie“ ab; CRM-Aktualität hängt an P4-E |
| `include` | CRM 3453 reale Konten aus lokaler DB (ohne Testkunden) | schnell, lokal bereits geprüft | PK-Wechsel; 32 Staging-Konten fehlen bis zum Import; nur zulässig, solange 0 Bewegungsdaten; später nie wiederholbar |
| `include`+Merge | Union lokal+Staging | keine Verluste | eigene Merge-Logik = neuer Mechanismus (verboten laut PO-CRM-IMPORT-PATH-1) |

**Regel unabhängig von der Wahl:** Ein **zweiter** Clone/Ersatz von CRM-Tabellen nach Beginn von Phase 5/UAT ist **ausgeschlossen**, sobald `calculations`/`dispo_orders` > 0.

## D-03 – OA-TKP-Status / S7-PO-04 (**Blocker bleibt dokumentiert NICHT behoben**)

**Stand:** MDT-Generalprobe 08.12.: Status-Apply fail-closed, da OA-TKP 2026|r1 und 2027|r1 Paare außerhalb der 6 aktiven OA-Zuordnungen enthalten (`in_stream|inv_radio_hamburg` u. a.). Lokal sind beide Listen seit der Abnahme `active` (WP-P2-07 OA AT-08 = 5600 ACCEPTED). **Der Clone kopiert Status 1:1 und umgeht dadurch den MDT-Guard** – der Blocker ist damit weder gelöst noch fachlich entschieden.

| Option | Wirkung | Risiko |
|---|---|---|
| **A (Empfehlung)** | OA-Listen als `active` übernehmen; PO akzeptiert schriftlich, dass die Guard-Prüfung für die Erstbefüllung entfällt; Staging-Test AT-08 (5600) als Soll | inkonsistente Items bleiben in aktiver Liste sichtbar (lokal abgenommen) |
| B | OA-Listen im Clone auf `draft` setzen (**würde Script-Erweiterung + eigenes GO brauchen**, nicht vorhanden) | OA-Kalkulation auf Staging nicht nutzbar bis Aktivierung (`oa:activate-price-list` bzw. Lösung des S7-PO-04) |
| C | Cutover erst nach fachlicher Bereinigung der OA-Listen | verzögert Pre-UAT |

Bei jedem MDT-Delta danach bleibt der Guard wirksam. **Masterplan/Blockerlog führen S7-PO-04 weiter als offen.**

## D-01 – Variante

| | A (empfohlen) | B |
|---|---|---|
| Methode | `DELETE` + `INSERT` der 26 (bzw. 29) Transfertabellen in **einer** Transaktion | kompletter DB-Ersatz durch Clone-Dump |
| Preserve | automatisch (nicht angefasst) | Users/Audit/Nummernkreise müssen re-injiziert werden |
| Schemaabhängigkeit | Schema muss identisch sein (80/80 Migrationen, 0 Spaltendifferenzen – gemessen) | Schema des Clone ersetzt Staging-Schema |
| Risiko | FK-Zyklen → Session-`FOREIGN_KEY_CHECKS=0` + Orphan-Check | höher (Secrets/Referenzen, `APP_KEY`-Datenbindung) |

## Weitere Risiken (kurz)

| ID | Risiko | Gegenmaßnahme |
|---|---|---|
| R-01 | Quelle `dispo_mat_core` ändert sich zwischen Clone und Cutover | `CHECKSUM TABLE`-Vergleich (E3); Clone-Neubau bei Abweichung |
| R-02 | Neue Migration/Tabelle vor Cutover | Skripte brechen bei unklassifizierter Tabelle ab; Staging-Code muss mit Clone-Schema übereinstimmen |
| R-03 | Staging-Code ≠ lokaler Code (Stammdaten abhängig von Code `1192abe…`) | E5; kein Deploy in diesem Paket |
| R-04 | `configuration_snapshots` auf Staging (1) verwaist nach Ersatz | Precondition + C3 (eigenes GO) |
| R-05 | Wartungsmodus-Dauer/Parallelzugriff | E7; Dauer in Generalprobe messen (G-R9) |
| R-06 | LiveBookability-Prüfskript fehlt im Repo | kleines Vorbereitungspaket vor Generalprobe (WP-PRE-UAT-01) |
| R-07 | Dumps enthalten PII | siehe `05-security-gates.md` §3 |
| R-08 | Atomarität: DDL-freie Transaktion nur bei InnoDB | gemessen: 83/83 InnoDB lokal und in Staging-Backup; in Generalprobe R7 belegen |
| R-09 | `social_price_lists`-Drift (lokal) kann erneut auftreten | V3 prüft Soll 0; Lokalfix durch PO außerhalb dieses Pakets |
| R-10 | Spätere MDT-Deltas nach Clone: natürliche Schlüssel müssen übereinstimmen | optional nach Cutover: MDT-**Dry-Run** (read-only) gegen Staging, Erwartung `conflicts=[]`, Medien unverändert – nur als Information, kein Apply |

## Entscheidungsvorlage (kleinster nächster Schritt)

☐ **GO Generalprobe lokal** (isoliert; `03-…`), D-01 = A, D-02 = `exclude` (oder `include`, dann beide Modi proben), D-06 = Entfernen im Clone  
☐ D-03 = A (Risikoakzeptanz OA) / B / C  
☐ D-08 = O1 / O2  
☐ **STOP** – Begründung: ______________________

Kein operativer Staging-Schritt (C1–C8) ohne eigenes GO.
