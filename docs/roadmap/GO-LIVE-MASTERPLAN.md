# Go-live Masterplan

**Dokument-ID:** `GO-LIVE-MASTERPLAN`  
**Version:** `1.7.1` (2026-12-02)  
**Status:** **verbindlich ab 26.11.2026** (Fortschreibung 02.12.2026)  
**Quelle:** PO-MASTER-AUDIT / verbindliche PO-Entscheidungen vom 26.11.2026; CRM-Pfad PO-CRM-IMPORT-PATH-1 (02.12.2026); WP-P2-01; WP-P2-03 Social S01–S07  
**Basis-SHA (Dokumentationsstand):** `d8a3a23cc70b816e68b146659bc9792379d17e8e` (`origin/main` nach PR #284)  
**Führendes Dokument:** dieses File ersetzt widersprechende frühere Go-live-Abgrenzungen für den weiteren Projektverlauf. Historische Entscheidungen bleiben erhalten und werden nicht rückwirkend gelöscht.

---

## 0. Verbindliche Arbeitsweise

Bei jedem zukünftigen Arbeitspaket:

1. Diesen Masterplan lesen.
2. Arbeitspaket der entsprechenden Phase zuordnen.
3. Abhängigkeiten und Acceptance-Gates prüfen.
4. Ausschließlich den freigegebenen Umfang bearbeiten.
5. Nach Abschluss diesen Masterplan aktualisieren (Status, PRs, SHAs, nächster Schritt).
6. Nächsten sinnvollen Arbeitsschritt empfehlen.
7. **STOP** bis zum nächsten PO-GO.

Keine isolierten REFOCUS-Arbeiten außerhalb dieses Masterplans ohne ausdrückliche PO-Freigabe.

### Statuswerte (Arbeitspakete / Phasen)

| Status | Bedeutung |
|---|---|
| `OPEN` | Freigegeben im Scope, noch nicht gestartet |
| `READINESS` | Fachliche/technische Klärung läuft oder steht an |
| `IN_PROGRESS` | Aktive Implementierung oder Dokumentation |
| `BLOCKED` | Wartet auf Abhängigkeit, PO-Entscheidung oder Gate |
| `IMPLEMENTED` | Technisch umgesetzt / dokumentiert – **nicht** abgenommen |
| `VERIFIED` | Tests/Belege vorhanden – **nicht** fachlich freigegeben |
| `ACCEPTED` | Explizite PO-/Fachabnahme erteilt |

**`IMPLEMENTED` ≠ `ACCEPTED`.** Eine Phase gilt erst nach Erfüllung der dokumentierten Abnahmekriterien als abgeschlossen.

### Harte Betriebsgrenzen (dauerhaft)

- Kein eigenmächtiger Merge
- Kein operativer Staging-Apply ohne PO-GO
- Kein Deployment ohne explizite Freigabe
- Keine realen Datenänderungen außerhalb freigegebener Slices
- Keine automatische Testdatenlöschung
- Kein vorgezogener CRM-Anteil in Slice 6b (`includes_crm=false` unverändert)
- Kein eigener CRM-Transfermechanismus (abgelöst durch regulären CRM-Import, PO-CRM-IMPORT-PATH-1)
- Keine eigenmächtige Implementierung von Social Media, Events oder Barter ohne gesonderte Readiness und PO-GO

---

## 1. Verbindliches Zielbild

Go-live auf **Produktion** (`dispo.more-marketing.de`) mit:

- freigegebenem Code
- vollständigen, geprüften Stammdaten (inkl. CRM)
- vollständiger Buchbarkeit aller vorgesehenen Werbemittel × Inventare × Berechnungsmethoden
- Social Media, Events, Barter und Contest **im Go-live-Scope**
- vollständigen Produktionspreisen und Werbepreislisten für den vorgesehenen Buchungsumfang (inkl. 2027)
- Mitarbeiter-UAT auf Staging nach kontrollierter Testdatenbereinigung
- Staging als dauerhaft eigenständige Testumgebung auch nach Go-live

### Umgebungen

| Umgebung | Domain / DB | Rolle |
|---|---|---|
| **LOKAL** | DB `dispo_mat_core` | Entwicklung; derzeitige Quelle fachlicher Stammdaten |
| **STAGING** | `staging.dispo.more-marketing.de` + separate Staging-DB | Vollständige geprüfte Stammdaten; eigene Testvorgänge und Benutzer; kontrollierter Mailversand; fachliche Abnahme und Mitarbeiter-UAT |
| **PRODUKTION** | `dispo.more-marketing.de` + separate Produktiv-DB | Freigegebener Code und freigegebene Stammdaten; **keine** lokalen/Staging-Testvorgänge |

---

## 2. Verbindliche PO-Entscheidungen (PO-01 … PO-07)

### PO-01 – CRM-Stammdaten

Alle echten, geprüften CRM-Stammdaten sollen auf Staging und später in Produktion vorhanden sein (lokal derzeit ca. **3.460** CRM-Accounts sowie fachlich erforderliche abhängige Stammdaten).

**Übertragungsweg (verbindlich ab 02.12.2026, PO-CRM-IMPORT-PATH-1):** über die **bereits vorhandene reguläre CRM-Importfunktion** auf Staging und später in Produktion – **nicht** über einen eigenen CRM-Transfermechanismus.

Vor dem operativen Import Pflichtprüfungen:

- Importdatei, Vollständigkeit und Datenqualität
- Echt- vs. Testdaten
- Dubletten und natürliche Schlüssel
- FK-/Zielreferenzen
- Datenschutz und Zugriffsschutz

**Unverändert:** `includes_crm=false` im Master-Data-Transfer; keine CRM-Erweiterung von Slice 6b/7; vorhandene CRM-Importfunktion nicht verändern. Historische CRM-Transfer-Readiness (inkl. Variante B) ist als Implementierungsgrundlage **abgelöst**, bleibt aber nachvollziehbar dokumentiert.

### PO-02 – Bewegungs- und Testdaten

Lokale Kalkulationen, Dispoaufträge und zugehörige Bewegungsdaten werden **niemals** als Bestandteil des Stammdatentransfers übernommen.

Bestehende Staging-Testvorgänge bleiben während technischer und fachlicher Projektabnahme zunächst erhalten und werden **unmittelbar vor Mitarbeiter-UAT** kontrolliert bereinigt.

Bereinigung erfordert: separates Verfahren, Backup, Dry-Run, Schutz der Stammdaten, explizites PO-GO. **Keine automatische Datenlöschung.** Spätere Mitarbeiter-Testvorgänge gehen nicht nach Produktion.

### PO-03 – Staging-Zugriff

Staging verwendet **ausschließlich** den regulären App-Login. **Keine zusätzliche Basic Auth.**

Die frühere Audit-Einstufung „fehlende Basic Auth“ ist **kein Go-live-Blocker** mehr.

Stattdessen zu prüfen:

- Authentifizierung und Autorisierung
- Login-Rate-Limiting
- Sichere Passwortverwaltung und Passwort-Reset
- Benutzeraktivierung/-deaktivierung
- Rollen und Zugriffsrechte
- Session-Sicherheit
- HTTPS
- Schutz vor Suchmaschinenindexierung
- `APP_DEBUG` deaktiviert
- Schutz personenbezogener CRM-Daten

### PO-04 – Produktionspreise 2027

Alle für die vorgesehenen Werbemittel erforderlichen Produktionspreise 2027 müssen **vor Beginn der Mitarbeiter-UAT** vollständig gepflegt sein.

Fehlende Preise dürfen nicht erfunden, geschätzt oder automatisch mit Null befüllt werden.

Liefergegenstand: vollständige Liste fehlender Preise (Medium, Inventar, Preisjahr, Preisposition), getrennt nach Produktionspreisen und regulären Werbepreislisten. Beide müssen für den vorgesehenen Buchungsumfang vollständig sein.

### PO-05 – Erweiterter Go-live-Scope

**Social Media, Events, Barter und Contest** gehören verbindlich zum Go-live-Scope.

Sie dürfen nicht mehr pauschal als V2 / Future / Stufe 3 / nachgelagerte Verbesserung aus dem Go-live ausgeschlossen werden.

Je Bereich gesonderte Readiness (Anforderungen, vorhandene Entscheidungen, Medien/Inventare, Werbemittel/Felder, Berechnungsmethoden, Preise/Regeln, Kalkulation, Speichern/Wiederöffnen, Dispo-Übernahme, Freigaben/Revisionen, Admin-Pflege, automatisierte Tests, fachliche Staging-Abnahme).

**Keine Berechnungslogik eigenmächtig definieren**, wenn fachliche Entscheidungen fehlen. Offene Punkte gesammelt dem PO vorlegen.

### PO-06 – Vollständige Buchbarkeit

Alle zum Go-live vorgesehenen Werbemittel und fachlich vorgesehenen Berechnungsmethoden müssen freigeschaltet, korrekt konfiguriert und getestet sein.

Liefergegenstand: Buchbarkeitsmatrix **Inventar × Werbemittel × vorgesehene Berechnungsmethode**. Keine Beschränkung auf Kernkombinationen oder Radio Hamburg. Nicht fachlich vorgesehene Kombinationen müssen nicht künstlich freigeschaltet werden.

### PO-07 – Umgebungen und Domains

Siehe Abschnitt 1 (Lokal / Staging / Produktion). Staging bleibt nach Go-live als eigenständige Testumgebung erhalten.

---

## 3. Go-live-Scope (Ziel)

### Im Go-live-Scope (verbindlich)

- Bestehender Spot-/SWF-/OA-/Free-Position-Kern soweit fachlich vorgesehen und freigeschaltet
- **Contest**
- **Social Media**
- **Events**
- **Barter / Gegengeschäft**
- Alle fachlich vorgesehenen Berechnungsmethoden für den Buchungsumfang
- Vollständige Stammdaten inkl. CRM (über regulären CRM-Import, Phase 4 / Produktionsvorbereitung)
- Produktionspreise und Werbepreislisten für den vorgesehenen Umfang (inkl. 2027)
- Staging-Abnahme, Mitarbeiter-UAT, Produktionsvorbereitung, freigegebener Go-live

### Explizit nicht durch diesen Masterplan freigegeben / unverändert getrennt

- Eigenmächtige Implementierung ohne Readiness/PO-GO
- Übernahme von Bewegungs-/Testdaten Lokal → Staging → Produktion
- Automatische Datenlöschung
- Merge / Deploy / Staging-Apply ohne PO-GO
- Budget-Produktisierung OA/Free/Mixed und vollständiger Standardangebots-Produktumfang bleiben an bestehende Entscheidungen `PO-OA-BUDGET-V2` / `PO-STD-V2` gebunden, **solange** der PO keine neue Entscheidung trifft (kein stilles Zurückholen)

---

## 4. Ablösung früherer Scope- und Priorisierungsentscheidungen

Historische Dokumente bleiben bestehen. Widersprechende Go-live-Abgrenzungen sind ab 26.11.2026 **für den weiteren Verlauf abgelöst**.

| Historisches Dokument | Was abgelöst wird | Was weiter gilt |
|---|---|---|
| [`PO-GOLIVE-CUT-1-DEC`](../entscheidungen/PO-GOLIVE-CUT-1-DEC-operative-v1.md) | Einstufung Social/Events (und verwandter Cluster) als **Stufe 3 / nicht Tag-1**; pauschale Go-live-Abgrenzung gegen erweiterten Katalog | Historischer Priorisierungskontext; bereits umgesetzte Kernmedien/Methoden; Fachparameter bleiben Umsetzungsvoraussetzungen |
| [`PO-V1-CLOSURE-1`](../entscheidungen/PO-V1-CLOSURE-1-backlog-status.md) | Social/Events = Stufe 3 / kein Tag-1-Blocker; Contest nicht als Go-live-Pflicht; Priorisierung P4 „Stufe-3-Entscheidungen“ als Go-live-Abgrenzung | Statuskonsolidierung zum 15.11.2026 als Historie; Tag-1-Betriebsblocker (BL-P11-01 etc.) bleiben relevant, werden aber in diesen Phasenplan eingeordnet |
| [`fortschritt.md`](../fortschritt.md) / [`backlog-v1.md`](../backlog-v1.md) / [`test-und-abnahmekatalog.md`](../test-und-abnahmekatalog.md) | Formulierungen „Social/Events = Stufe 3“, „kein Tag-1“ als aktuelle Go-live-Regel | Historische Statuszeilen; künftige Arbeit folgt diesem Masterplan |
| EPIC-03-F Vertrag/`includes_crm=false` | **Nicht** stillschweigend geändert | CRM bleibt **außerhalb** Master-Data-Transfer; Bereitstellung über regulären Import (PO-CRM-IMPORT-PATH-1); PO-01-Ziel unverändert |
| Historische CRM-Transfer-Readiness / Variante B | Als Grundlage einer Transferimplementierung abgelöst | Historischer Kontext bleibt; keine PO-CRM-01…04-Nachfrage; kein Vertrag/CLI/Paket |
| Audit „fehlende Basic Auth“ | Kein Go-live-Blocker mehr (PO-03) | App-Login- und Sicherheitsprüfungen gemäß PO-03 |

---

## 5. Phasen, Abhängigkeiten und Acceptance-Gates

### Übersicht

| Phase | Name | Status | Abhängigkeit |
|---|---|---|---|
| **0** | Master-Audit und PO-Entscheidungen | `ACCEPTED` | — |
| **1** | Transfermechanismus vervollständigen | `VERIFIED` (technisch) | Phase 0 |
| **2** | Fachliche Vollständigkeit lokal | `IN_PROGRESS` | Phase 0; Abschluss vor Phase 4/5 |
| **3** | Stammdaten vervollständigen | `OPEN` | fachliche Entscheidungen aus Phase 2 wo nötig |
| **4** | Vollständige Staging-Synchronisation | `BLOCKED` | Phase 1 technisch + operative Applies mit PO-GO; CRM via regulärem Import; Phase 3 Datenreife |
| **5** | Technische und fachliche Staging-Abnahme | `OPEN` | Phase 4 |
| **6** | Mitarbeiter-UAT vorbereiten | `OPEN` | Phase 5; PO-02 Bereinigungs-GO; PO-04 Preise |
| **7** | Mitarbeiter-UAT und Fehlerbehebung | `OPEN` | Phase 6 |
| **8** | Produktionsvorbereitung | `OPEN` | Phase 7 ACCEPTED |
| **9** | Explizit freigegebener Go-live | `OPEN` | Phase 8 + explizites PO-GO |

### Phase 0 – Master-Audit und PO-Entscheidungen

**Status:** `ACCEPTED` (26.11.2026)

Acceptance-Gate:

- [x] PO-01 … PO-07 verbindlich dokumentiert
- [x] Zentraler Masterplan im Repository
- [x] Widersprechende frühere Abgrenzungen nachvollziehbar abgelöst

### Phase 1 – Transfermechanismus vervollständigen

**Status:** `VERIFIED` (technisch abgeschlossen 02.12.2026; **kein** ACCEPTED; operative Applies weiter `OPEN`/STOP)

| Arbeitspaket | Status | Hinweise / Belege |
|---|---|---|
| EPIC-03-F Slice 6a Dry-Run CLI | `VERIFIED` | Voraussetzung; auf `main` |
| EPIC-03-F Slice 6b – Master Data Transfer 2.0.0 Apply | `VERIFIED` (inkl. Hardening) | PR [#279](https://github.com/MORE-m/dispo/pull/279) **MERGED** (`171aad7…`); Hardening mit PR [#281](https://github.com/MORE-m/dispo/pull/281). **Kein** Staging-Apply. CRM nicht in Scope. |
| EPIC-03-F Slice 7 – Preisstatus Apply | `VERIFIED` (Code); operativ `OPEN` | PR [#281](https://github.com/MORE-m/dispo/pull/281) **MERGED**; Merge-SHA `91441bb…`; CI `45849077903` PASS; Verarbeitungsvertrag 2.1.0; S7-PO-01…05. **Kein** operativer Status-Apply. |
| Operativer Inhalts-Apply Staging | `OPEN` | Eigenes PO-GO; Stop-Gates: Backup-Provenienz, Restore-Ebene C, Exklusivität, Backup A/B |
| Operativer Preisstatus-Apply | `OPEN` | Eigenes PO-GO nach Inhalts-Apply + Backup B |
| CRM-Transfermechanismus (eigener Vertrag/CLI/Paket) | `CANCELLED` | Abgelöst durch PO-CRM-IMPORT-PATH-1; historische Readiness/Variante B nur noch Historie |

Acceptance-Gate Phase 1 (technisch):

- [x] Slice 6b technisch implementiert und CI-verifiziert (`VERIFIED`; `ACCEPTED` erst nach PO)
- [x] Slice 6b gemergt (PR #279 → `171aad700ee2cd0a43e8e434a042fa16fcb28d09`)
- [x] Slice 7 CI-verifiziert und gemergt (`VERIFIED`; operativ weiter STOP) — PR #281 / `91441bb…`
- [x] Keine weiteren technischen Acceptance-Blocker für den Master-Data-Transfermechanismus
- [x] CRM-Eigenimplementierung entfällt (PO-CRM-IMPORT-PATH-1)
- [x] Kein operativer Staging-Apply ohne gesondertes PO-GO (weiterhin STOP)
- [ ] Operativer Inhalts-Apply / Preisstatus-Apply – bleiben bewusst `OPEN` (kein vorzeitiges ACCEPTED)

### Phase 2 – Fachliche Vollständigkeit lokal

**Status:** `IN_PROGRESS`

| Arbeitspaket | Status |
|---|---|
| Buchbarkeitsmatrix Inventar × Werbemittel × Methode (PO-06) | `VERIFIED` (Docs; kein ACCEPTED) – [`PO-GO-PHASE2-buchbarkeitsmatrix-2026-12-02.md`](../readiness/PO-GO-PHASE2-buchbarkeitsmatrix-2026-12-02.md) |
| Contest-Zuordnung WP-P2-01 (Repairer + Dry-Run) | `IMPLEMENTED` (Code/Draft-PR; **kein** lokaler Apply; kein ACCEPTED) |
| Social / Events / Barter PO-Vorlage | teilweise abgelöst – siehe P2-PO-02…04 |
| P2-PO-02 Social (WP-P2-03) | `IN_PROGRESS` – Wizard/Persistenz/Dispo/MDT 2.1.0 auf `feat/wp-p2-03-social-media`; Config-Dry-Run vorhanden; kein Apply/Merge/ACCEPTED |
| SWF `kind=spot_classic`-Cluster | `READINESS` (Gruppe B; keine pauschale Reparatur) |
| Spot-Festpreis vs Settlement | `READINESS` – Abgrenzung dokumentiert; keine Freischaltung |
| Vorgesehene Berechnungsmethoden vollständig | `IN_PROGRESS` |
| Weitere Audit-Blocker fachlich | `OPEN` |

Acceptance-Gate Phase 2:

- [x] Buchbarkeitsmatrix erstellt (379 Zeilen; CSV/JSON) und gegen lokalen Bestand geprüft
- [x] Je Bereich Contest/Social/Events/Barter Gap mit Ursachenklassifikation vorgelegt
- [ ] Offene PO-Fragen (Social/Events/Barter/SWF-Cluster/Spot-Festpreis) entschieden
- [ ] Keine eigenmächtige Berechnungslogik ohne PO-Entscheidung
- [ ] Blocker behoben bzw. bewusst `NOT_APPLICABLE` / abgenommen

### Phase 3 – Stammdaten vervollständigen

**Status:** `OPEN`

| Arbeitspaket | Status |
|---|---|
| Werbemittel / Medien / Inventare | `OPEN` |
| Preislisten (Werbung) | `OPEN` |
| Produktionspreise 2027 (PO-04) – Fehlermeldeliste | `OPEN` |
| CRM-Qualität vor regulärem Import (PO-01 / PO-CRM-IMPORT-PATH-1) | `OPEN` |
| Weitere Referenz-/Konfigurationsdaten | `OPEN` |

Acceptance-Gate Phase 3:

- [ ] Fehlende Produktions- und Werbepreise gelistet; keine Null-/Schätzbefüllung
- [ ] Für UAT vorgesehene Preise vollständig gepflegt (Gate vor Phase 6/7)
- [ ] CRM-Importdatei und Datenqualität vor Staging-Import geprüft

### Phase 4 – Vollständige Staging-Synchronisation

**Status:** `BLOCKED` (wartet auf operative Applies mit PO-GO + Phase-3-Datenreife)

Acceptance-Gate:

- [ ] Geprüfter Stammdatentransfer (Fachkatalog 2.0.0) mit Backup/Dry-Run/Report (Inhalts- + Status-Apply)
- [ ] CRM-Stammdaten über **regulären CRM-Import** (PO-CRM-IMPORT-PATH-1); Importfunktion unverändert
- [ ] Bewegungsdaten nicht übernommen (PO-02)
- [ ] Staging-Schutzziele (Admin, bestehende Pins/Testvorgänge während Abnahme) eingehalten
- [ ] Operative Stop-Gates: Backup-Provenienz, Restore-Ebene C, Exklusivität, Backup A/B, separates PO-GO; G1–G7 weiter beachtet

### Phase 5 – Technische und fachliche Staging-Abnahme

**Status:** `OPEN`

Acceptance-Gate:

- [ ] Technische Checks (HTTPS, `APP_DEBUG`, Session, AuthZ, Indexierungsschutz, Mail-Kontrolle) laut PO-03
- [ ] Fachliche Abnahme der Go-live-Scope-Bereiche auf Staging
- [ ] Bekannte Blocker dokumentiert oder behoben

### Phase 6 – Mitarbeiter-UAT vorbereiten

**Status:** `OPEN`

Acceptance-Gate:

- [ ] Kontrollierte Testdatenbereinigung mit Backup/Dry-Run/PO-GO (PO-02)
- [ ] Benutzerkonten und Rollen
- [ ] Mail-Sicherheit
- [ ] UAT-Testkatalog
- [ ] Feedback-/Fehlerprozess
- [ ] Produktionspreise 2027 vollständig (PO-04)

### Phase 7 – Mitarbeiter-UAT und Fehlerbehebung

**Status:** `OPEN`

Acceptance-Gate:

- [ ] UAT durchgeführt und dokumentiert
- [ ] Kritische Befunde behoben oder bewusst akzeptiert
- [ ] Keine Übernahme der UAT-Bewegungsdaten nach Produktion

### Phase 8 – Produktionsvorbereitung

**Status:** `OPEN`

Acceptance-Gate:

- [ ] Produktivumgebung vorbereitet (Code, Stammdaten, Benutzer, Mail, Monitoring)
- [ ] Go-live-Checkliste vollständig
- [ ] Rollback-/Backup-Plan bestätigt

### Phase 9 – Explizit freigegebener Go-live

**Status:** `OPEN`

Acceptance-Gate:

- [ ] Explizites PO-GO
- [ ] Produktionsschaltung durchgeführt und verifiziert
- [ ] Staging bleibt als Testumgebung erhalten

---

## 6. Priorisierte offene Aufgaben (aktuell)

| Prio | Aufgabe | Phase | Status |
|---:|---|---|---|
| 1 | **Separates PO-GO: lokaler Contest-Repair-Apply** (`dispo:repair-swf-method-overrides --apply`) anhand Dry-Run-Vorschau | 2 | `OPEN` |
| 2 | SWF-Kind/Profil-Klärung (Gruppe B) + Social/Events/Barter Entscheidungen | 2 | `READINESS` |
| 3 | Spot-Festpreis Method vs Settlement entscheiden | 2 | `READINESS` |
| 4 | Produktionspreise 2027 fehlende 7 Inventare liefern/pflegen (PO-04) | 3 | `OPEN` |
| 5 | Operativer Inhalts-Apply Staging (eigenes PO-GO; Ebene C, Exklusivität, Provenienz, Backup A/B) | 1/4 | `OPEN` |
| 6 | Operativer Preisstatus-Apply (nach Inhalts-Apply + Backup B) | 1/4 | `OPEN` |
| 7 | Regulärer CRM-Import Staging (PO-CRM-IMPORT-PATH-1; Datei+Qualität+Referenzen) | 4 | `OPEN` |
| 8 | Staging-Sicherheitscheckliste ohne Basic Auth (PO-03) | 5 | `OPEN` |
| 9 | UAT-Bereinigungsverfahren spezifizieren (PO-02) | 6 | `OPEN` |

---

## 7. Risiken und Go-live-Blocker (aktueller Stand)

| ID | Risiko / Blocker | Schwere | Status | Bemerkung |
|---|---|---|---|---|
| GLB-01 | Transfer Apply 2.0.0 + Status-Phase: Code `VERIFIED` (PR #281); fachlich/operativ nicht `ACCEPTED`; Inhalts- und Status-Apply offen | hoch | teilweise entschärft | Operativer Apply = eigenes GO; Stop-Gates G5/Ebene C, Provenienz, Runbook-Exklusivität |
| GLB-02 | CRM-Stammdaten auf Staging/Prod | hoch | Weg geklärt | Regulärer Import (PO-CRM-IMPORT-PATH-1); operativ Phase 4 `OPEN`; kein eigener Transfer |
| GLB-03 | Social / Events / Barter fachlich unvollständig | hoch | teilweise | Social S01–S07 entschieden + Code-IN_PROGRESS; Events/Barter/Apply/Abnahme offen |
| GLB-04 | Contest lokal nicht buchbar (Zuordnung) | mittel | Repair vorbereitet | Dry-Run PASS; Apply erst nach PO-GO; danach PARTIAL bis Abnahme |
| GLB-05 | Produktionspreise 2027 lückenhaft | hoch | offen | PO-04; nur MORE Hamburg-Kombi 2027 vorhanden |
| GLB-06 | Buchbarkeit unvollständig / Matrix ohne READY | hoch | teilweise | Matrix erstellt (379); 0 READY; viele BLOCKED/PARTIAL |
| GLB-07 | Staging-Sicherheitslage jenseits Basic Auth | mittel | offen | PO-03 Prüfungen |
| GLB-08 | UAT-Bereinigung ohne automatische Löschung | mittel | offen | PO-02 Verfahren + PO-GO |
| GLB-09 | Betriebs-/Deploy-Readiness (BL-P11-01 / ADR-003) | hoch | offen | Phase 8/9 |
| — | „Fehlende Basic Auth“ | — | **kein Blocker mehr** | PO-03 |

### Transfervertrag §16.9 – Lücken G1–G7 (Klassifikation)

| ID | Lücke | Klasse | Behandlung |
|---|---|---|---|
| G1 | Proof-Max-Age fachlich offen (Default 1440 min) | **E** PO_DECISION | Config vorhanden; PO kann Wert festlegen |
| G2 | Multi-Active Produktion ohne DB-Constraint | **E**/**D** | Code `blocked`; manuelle Klärung / optional Schema-FOLLOW_UP |
| G3 | „Ungeschützt“ = nur Pin-Schutz | **E** PO_DECISION | bewusst eng |
| G4 | Receipt-Widerruf / Restore-Verhalten | **D** FOLLOW_UP; nach DB-Restore vor Status-Apply **B** | Plan-Hash/Drift bleiben wirksam |
| G5 | Restore-Verifikation Ebene C manuell | **B** OPERATIONAL_APPLY_BLOCKER + **C** GO_LIVE | Pflicht vor erstem operativen Transfer |
| G6 | HMAC-Rotation | **E** PO_DECISION | Proofs/Receipts neu erzeugen |
| G7 | OA-Aktivierung abhängig von Ziel-Regelbestand | **B** bedingt | fail-closed bis Slice-6b-Regeln vollständig |
| — | Backup-Proof attestiert Dump-Herkunft nicht kryptografisch | **B** | HMAC schützt Claims; Ebene C + Runbook-Prozess binden Dump-Erstellung |
| — | Kein technischer Cluster-Lock paralleler Applies | **B** | Runbook-Exklusivität als Stop-Gate |

---

## 8. Offene PO-Entscheidungen (Sammelstelle)

Noch offen bzw. nachzureichen:

1. **Social:** WP-P2-03 Draft erweitert (Wizard, Persistenz, Dispo-Kinder, MDT Schema 2.1.0, Feature-Tests); Config-Dry-Run gegen `dispo_mat_core` schreibfrei; Apply/E2E/CI-Abschluss/Abnahme offen.
2. SWF-Cluster mit `kind=spot_classic`: Spot-Engine vs. SWF-Profil vs. Free-Position je Mediumgruppe.
3. Ob/wann Spot-Methode `fixed_price` (`spot_classic×fixed_price`) für Go-live released wird.
4. Ob/wie `PO-STD-V2` und `PO-OA-BUDGET-V2` für den erweiterten Go-live-Scope angepasst werden.
5. Zeitpunkt und Verfahren der Staging-Testdatenbereinigung vor UAT (nur mit PO-GO).
6. Explizite Go-live-Freigabe (Phase 9).
7. G1 Proof-Max-Age, G3 Schutzbegriff, G6 HMAC-Rotation (siehe §16.9-Tabelle) – **weiterhin offen**, nicht erledigt.

**Erledigt / abgelöst (02.12.2026):** CRM-Transfer Implementierungs-GO und PO-CRM-01…04 – entfallen durch PO-CRM-IMPORT-PATH-1 (regulärer Import).

---

## 9. Relevante PRs und Commit-SHAs

| Bezug | PR / SHA | Anmerkung |
|---|---|---|
| Dokumentationsbasis Masterplan 1.5.0 | `6e11c131570de86cd399559d567d40924f8c239c` | `main` nach PR #283 |
| WP-P2-01 Contest-Repair | Draft-PR (dieser Branch) | Apply auf `dispo_mat_core` weiter STOP |
| EPIC-03-F Vertrag 2.0.0 | Docs auf `main` (u. a. PR #276 Operational Readiness) | technisch abgenommen |
| Slice 6a Dry-Run CLI | PR #277 / Merge in Basislinie | Voraussetzung für operativen Dry-Run |
| Slice 6b Apply | PR [#279](https://github.com/MORE-m/dispo/pull/279) MERGED / Merge-SHA `171aad700ee2cd0a43e8e434a042fa16fcb28d09` | Feature-/Post-Merge-CI pass; Staging-Apply weiter STOP |
| Docs Slice 6b VERIFIED | PR [#280](https://github.com/MORE-m/dispo/pull/280) MERGED | Statusnachzug |
| Slice 6b Hardening + Slice 7 | PR [#281](https://github.com/MORE-m/dispo/pull/281) MERGED / Merge-SHA `91441bb24c2d6f328492eb0dfe09e002c119aa27` | Feature-HEAD `72a98de…`; CI `45849077903` PASS; Verarbeitungsvertrag 2.1.0; kein operativer Apply |
| Docs Slice 7 VERIFIED | PR [#282](https://github.com/MORE-m/dispo/pull/282) MERGED | Statusnachzug |
| Tabellenklassifikation | `docs/readiness/EPIC-03-F-table-classification-2-0-0.md` | alle Tabellen; CRM außerhalb 6b |
| PO-CRM-IMPORT-PATH-1 | `docs/entscheidungen/PO-CRM-IMPORT-PATH-1-regulaerer-import.md` | CRM = regulärer Import |
| Buchbarkeitsmatrix PO-06 | `docs/readiness/PO-GO-PHASE2-buchbarkeitsmatrix-2026-12-02.md` | Phase 2 |
| Historische CUT/Closure | siehe Abschnitt 4 | abgelöst bzgl. Scope-Abgrenzung |

*(Tabelle bei jedem abgeschlossenen Arbeitspaket aktualisieren.)*

---

## 10. Aktuelle Phase und nächster freigegebener Arbeitsschritt

- **Aktuelle Phase:** **Phase 2 – Fachliche Vollständigkeit lokal** (`IN_PROGRESS`)
- **Phase 1:** technisch `VERIFIED` (Slice 6a/6b/7 + Hardening gemergt); **kein** ACCEPTED; operative Inhalts-/Preisstatus-Applies weiter `OPEN`/STOP
- **CRM:** eigener Transfer `CANCELLED`; Bereitstellung über regulären Import in Phase 4 (`OPEN`); Importfunktion unverändert
- **Buchbarkeitsmatrix:** erstellt (379 Zeilen); `READY=0`; Gaps Contest/Social/Events/Barter dokumentiert
- **Operative Sicherheitsgates** (Provenienz, Ebene C, Exklusivität, Backup A/B, G1–G7): **weiterhin offen**, nicht erledigt
- **Empfohlener nächster Arbeitsschritt:** **Separates PO-GO für lokalen Contest-Repair-Apply** auf `dispo_mat_core` (Dry-Run-Report liegt vor) — kein Apply ohne GO; kein Staging-Apply
- WP-P2-01 Code/Docs: Contest in `dispo:repair-swf-method-overrides`; Matrix-Artefakte; Social/Events/Barter-Vorlage; Preise-2027-Liste

---

## 11. Änderungsprotokoll

| Version | Datum | Änderung |
|---|---|---|
| `1.0.0` | 2026-11-26 | Erste verbindliche Fassung nach PO-MASTER-AUDIT; Ablösung widersprechender Go-live-Abgrenzungen dokumentiert |
| `1.1.0` | 2026-11-26 | Slice 6b auf `IMPLEMENTED` gesetzt (Draft-PR #279); Tabellenklassifikation verlinkt; Staging-Apply weiter STOP; Phase 1 weiter `IN_PROGRESS` |
| `1.2.0` | 2026-11-26 | Slice 6b auf `VERIFIED` nach CI `ci`/`mysql`/`e2e-spt008` grün (Run `45795039370`); Staging-Apply/Slice 7/CRM weiter OPEN; kein ACCEPTED |
| `1.2.1` | 2026-11-26 | Slice 6b Merge-Status nachgezogen: PR #279 MERGED (`171aad7…`); Post-Merge-CI `45806036882` grün; Staging-Apply/Slice 7/CRM weiter OPEN; Hardening-Nachweise ausstehend; kein ACCEPTED |
| `1.3.0` | 2026-11-26 | Slice 7 + Slice-6b-Hardening `IMPLEMENTED` (Feature-Branch; Verarbeitungsvertrag 2.1.0; S7-PO-01…05); operativer Inhalts-/Status-Apply und CRM weiter OPEN; kein ACCEPTED |
| `1.4.0` | 2026-11-26 | PR #281 MERGED (`91441bb…`); Slice 6b-Hardening + Slice 7 `VERIFIED`; CRM `READINESS` (Variante B); G1–G7 klassifiziert; operative Applies weiter OPEN/STOP; kein ACCEPTED |
| `1.5.0` | 2026-12-02 | Phase 1 technisch `VERIFIED`; CRM-Transfermechanismus `CANCELLED` (PO-CRM-IMPORT-PATH-1 → regulärer Import, Phase 4); Phase 2 `IN_PROGRESS` mit Buchbarkeitsmatrix; operative Applies/Gates weiter OPEN/STOP; kein ACCEPTED |
| `1.6.0` | 2026-12-02 | WP-P2-01: Contest-Repairer `IMPLEMENTED` (Dry-Run PASS, kein lokaler Apply); Matrix-Artefakte; Social/Events/Barter-Vorlage; Spot-Festpreis-Abgrenzung; Preise-2027-Liste; nächster Schritt = PO-GO für Apply |
| `1.7.0` | 2026-12-02 | WP-P2-03 Social: S01–S07 GO; Datenmodell/Engine/Admin-Draft auf `feat/wp-p2-03-social-media` (Base `d8a3a23`); Phase 2 weiter `IN_PROGRESS`; kein Apply/Merge/ACCEPTED |
| `1.7.1` | 2026-12-02 | WP-P2-03: Wizard/Persistenz/Dispo/MDT 2.1.0 + Feature-Tests; Config-Dry-Run Report; Phase 2 `IN_PROGRESS`; kein Apply/Merge |
