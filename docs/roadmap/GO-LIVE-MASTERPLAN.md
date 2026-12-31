# Go-live Masterplan

**Dokument-ID:** `GO-LIVE-MASTERPLAN`  
**Version:** `1.9.39` (2026-12-31)  
**Status:** **verbindlich ab 26.11.2026** (Fortschreibung 31.12.2026 PO-PHASE5-FINAL Dokumentationsabschluss)  
**Quelle:** PO-MASTER-AUDIT; CRM-Pfad PO-CRM-IMPORT-PATH-1; WP-P2-01; P2-PO-01…05; BAR-01…07 / BAR-04-A; WP-P2-03 Social S01–S07; WP-P2-06 / PO-GO Sondersendung C; WP-P2-07 BAR-07 + lokale Fachabnahme; PO-GO P2/P3 lokale Abnahme 06.12.2026; PO-02 Nachtrag Testdatenbereinigung Phase 4; PO-GO P4 Medienreparatur/Generalprobe 08.12.2026; PO-08 initiale Staging-Befüllung per bereinigtem Clone 08.12.2026; PO-09 Pre-UAT Completion + Merge #306–#311 (09.12.2026); PO-09 Acceptance Closure (10./12.12.2026); PO-GO Merge #313 + lokales finales Release; PO-GO Phase-4 operativer Staging-Cutover (12.12.2026); PO-GO Phase-5 Final Closure (17.12.2026); PO-GO DISPO-UX-02 PERIOD/UX (18.12.2026); PO-GO DISPO-UX-02 Finalisierung, Merge und Staging (22.12.2026); PO-GO DISPO-UX-02 Abschlussdokumentation und Phase-5-Freigabevorlage (25.12.2026); PO-GO finale Produktkorrekturen vor Mitarbeiter-UAT (25.12.2026); PO-GO Hotfix Kalkulationsspeicherung und stabile Positionszuordnung (26.12.2026); PO-GO finaler Phase-4/5-Abschluss und Vorbereitung Mitarbeiter-UAT (26.12.2026); PO-GO AT-11-Zusatznachweis und Abschluss der technischen Phase-5-Arbeiten (26.12.2026); PO-GO CRM-Import-Nachprüfung und Phase-4-Abschluss (26.12.2026); **PO-GO Security-PR #329, AT-11 und Phase-4-Abnahme (26.12.2026)**; PO-SPOT-INDEX-1 Merge/Staging (29.12.2026); **PO-PRE-UAT-UX-03 Feature-Branch inkl. Produktionsfreigabe für alle Profile (29.12.2026)**; **PO-PRE-UAT-UX-03 Finale Erweiterung PRO-01 bis PRO-09 (30.12.2026)**; **PO-PRE-UAT-UX-03 Final Gate, Merge und Staging (31.12.2026)**; **PO-PHASE5-FINAL Dokumentationsabschluss (31.12.2026)**  
**Basis-SHA (Dokumentationsstand):** Produktstand main `578d6bbc`; Staging-Code `578d6bbc`; Migrationen Staging **93**; Phase 2/3 lokal `ACCEPTED`; Phase 4 `ACCEPTED`; Phase 5 `IN_PROGRESS` (AT-11 `VERIFIED`; kein ACCEPTED); PO-SPOT-INDEX-1 technisch und auf Staging abgenommen; Staffel 2027 auf Staging aktiv, fachliche PO-Abnahme offen; PO-PRE-UAT-UX-03 gemergt und auf Staging abgenommen; einzige Phase-5-Freigabevorlage fortgeschrieben  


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

**Nachtrag 07.12.2026:** Bestehende Staging-Kalkulationen und Dispoaufträge sind vom PO als **Testdaten** bestätigt und dürfen gelöscht werden. Die Bereinigung dieses Bestands wird von Phase 6 nach **Phase 4 vorgezogen** (nur Staging-DB `spn26jz7_dispo_staging`). Erneute abschließende Testdatenbereinigung vor Mitarbeiter-UAT bleibt erforderlich, falls während Phase 5 neue Testvorgänge entstehen.

Bereinigung erfordert: separates Verfahren, Backup, Dry-Run/Generalprobe, Schutz der Stammdaten, explizites PO-GO. **Keine automatische Datenlöschung.** Spätere Mitarbeiter-Testvorgänge gehen nicht nach Produktion.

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

### PO-08 – Initiale Staging-Befüllung per bereinigter Datenbankkopie (Entscheidung 08.12.2026)

**Verbindlich (PO 08.12.2026):** Die **initiale** Befüllung von Staging (`spn26jz7_dispo_staging`, `https://staging.dispo.more-marketing.de`) erfolgt **nicht** per MDT-Apply, sondern aus einer **bereinigten, vollständigen lokalen Datenbankkopie** (Quelle `dispo_mat_core`, nur lesend).

- **MDT bleibt** für spätere **inkrementelle** Änderungen nach der Erstbefüllung (Vertrag, Guards und Tests unverändert; kein Code geändert).
- **Isolierte Bereinigung:** `dispo_mat_core` wird **nie** bereinigt oder verändert; Bereinigung nur auf einer neu angelegten lokalen Clone-DB (`dispo_initial_clone_*`).
- **Preserve-from-Staging:** Staging-Admin/Benutzer, Sessions, Audit, Outbox, Importläufe, Nummernkreise, `.env`/Secrets bleiben unangetastet. Lokale Kalkulationen, Dispoaufträge, Snapshots, Testuser, Mailzustände werden **nie** übertragen (PO-02 unverändert).
- **Kein pauschales GO:** Generalprobe (isoliert), Backup/Freeze, Preconditions, Cutover-Transaktion und Rollback je **eigenes PO-GO**.
- **Nicht behoben (bleibt offen):** OA-TKP-Aktivierung / S7-PO-04. Der Clone kopiert den lokalen Status (`active`) 1:1 und **umgeht** damit den MDT-Guard; fachliche Entscheidung D-03 steht aus. Der MDT-Blocker selbst ist **nicht** gelöst.
- **CRM:** Entscheidung D-02 (`include`/`exclude`) wegen unabhängiger CRM-Primärschlüsselräume (Lokal 1…3463, Staging 1…3486; 0 identische PK+Salesforce-ID) **offen**; Empfehlung `exclude`. Regulärer CRM-Import (PO-CRM-IMPORT-PATH-1) bleibt der PO-01-Weg.
- **Pre-UAT:** Vor der vollständigen Staging-Funktionsabnahme werden die Pakete **WP-PRE-UAT-01…04** (siehe §5; Inhalt verbindlich aus PO-GO 08.12.2026: Kalkulation, Produktkonfiguration, Dispo-Workflow, UI) eingeschoben. Separat: **WP-P4-INITIAL-CLONE**. Phase 2/3 bleiben lokal `ACCEPTED` (Basis).

Dokumentation und dry-run-sichere Skripte: [`po-go-p4-initial-clone-2026-12-08`](../readiness/artifacts/po-go-p4-initial-clone-2026-12-08/00-overview.md), `scripts/p4-initial-clone/`. **Status: Vorbereitung (`READINESS`), nichts ausgeführt.**

---


### PO-09 – Pre-UAT Completion und bedingtes Merge-GO (08./09.12.2026)

**Bedingtes Merge-GO** für PR #306–#311 nach Umsetzung der PO-Entscheidungen, Review-Findings und erfolgreicher CI des finalen Feature-HEADs. Isolierte Clone-Generalprobe: GO. **Nicht freigegeben:** operativer Staging-Cutover/Deployment/Migrationen, CRM-Import, operativer MDT-Apply, Produktionsänderungen, ungenehmigte Änderungen an `dispo_mat_core`.

| ID | Entscheidung |
|---|---|
| **SWF-01** | Calendar Option A: Datum + Zeitschiene + Anzahl; Ø-Sekundenpreis × Anzahl × Länge × Aufschlag; Referenz 780 EUR; fail-closed; historische Stundenpläne bleiben |
| **SWF-02** | Vordefinierte Zeitschienen bevorzugen; individuelle Abweichung bewusst; ohne Konfiguration alter Workflow |
| **SWF-03** | Abweichung nur kennzeichnen; kein Pflichtkommentar; keine Sonderfreigabe |
| **SOC-01** | Mischpositionen: `required > optional > hidden`; Bestandsschutz |
| **SOC-02** | Booster-Standard beim bewussten Hinzufügen vorausfüllen |
| **SOC-03** | Booster-Preis: leistungsartspezifisch → allgemein → individual |
| **SOC-04** | Pflichtbooster = Betrag > 0; keine Rückwirkung; S4 = 1.500 EUR |
| **CALC-01** | Kampagnenzeitraum automatisch ableiten; manueller Positionszeitraum als Fallback |
| **DISPO-01** | Kunde nachtragen; Freitext→CRM bewusst; kein stiller Namensmatch |
| **DISPO-02** | Standard-Mediaberater = Dispo-Ersteller |
| **DISPO-03** | Auswählbar: Vertrieb, GF/Management, Admin, Produktmanagement |
| **D-01** | Fachlicher Tabellenersatz mit Sicherheitsgates |
| **D-02** | CRM-Modus `exclude` |
| **D-03** | OA-TKP inkl. aktivem Status 1:1; S7-PO-04 nicht behoben |
| **D-06** | Social-Preiszeile 1.234 EUR nur bei eindeutigem Testdatensatz entfernen |
| **D-08** | robots/Noindex vorbereiten; Host-Änderung erst mit Cutover-GO |

Phase 4 ist `ACCEPTED`. UI-STALE-01 bleibt OPEN und nicht UAT-blockierend.

### PO-09 Acceptance Closure (10.12.2026)

Gezielte Nachweislücken + Clone-Security C1–C6 geschlossen; frisches Staging-Backup ≤24 h + isolierte Generalprobe `preuat10a`/`rehearsal10a` PASS (Idempotenz/Rollback). S4 ohne Preislisten nicht mehr als Lieferblocker geführt. Soft-PASS in Pre-UAT-Suite korrigiert. **Closure-PR ohne Merge** bis gesondertes GO. Artefakt: [`po-go-po-09-acceptance-closure-2026-12-10`](../readiness/artifacts/po-go-po-09-acceptance-closure-2026-12-10/00-abschlussbericht-A-L.md).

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
| **2** | Fachliche Vollständigkeit lokal | `ACCEPTED` (lokal 06.12.2026) | Phase 0; Abschluss vor Phase 4/5 |
| **3** | Stammdaten vervollständigen | `ACCEPTED` (lokal 06.12.2026) | fachliche Entscheidungen aus Phase 2 |
| **4** | Vollständige Staging-Synchronisation | `ACCEPTED` (26.12.2026; Tabellenersatz `VERIFIED` 12.12.2026; CRM-Import 5 `VERIFIED`; 3500 Accounts) | Phase 1 technisch + CRM via regulärem Import; Phase 3 lokal ACCEPTED |
| **Pre-UAT** | WP-PRE-UAT-01…04 (neu 08.12.2026, PO-08) | `VERIFIED` lokal (#306–#311); Staging-Nachweis in Phase 5 | Phase 3 lokal ACCEPTED; Feature-Branches; Merge nur mit PO-GO; **vor** Staging-Funktionsabnahme |
| **5** | Technische und fachliche Staging-Abnahme | `IN_PROGRESS` (Deploy `578d6bbc` / 93 Migrationen; Phase 4 `ACCEPTED`; AT-11 `VERIFIED`; PO-SPOT-INDEX-1 Staging abgenommen; UX-03 Staging abgenommen; UI-STALE `OPEN`; kein ACCEPTED) | Phase 4 (+ Pre-UAT); Social-V2 #318; DISPO-UX-02 #321; #324; #326; #328; #329; #330; #332 |
| **6** | Mitarbeiter-UAT vorbereiten | `OPEN` (Checkliste 26.12. konzeptionell; keine Benutzer, keine Tests) | Phase 5; **Pre-UAT-01…04**; PO-02 Bereinigungs-GO; PO-04 Preise |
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

**Status:** `ACCEPTED` (lokale fachliche Vollständigkeit; PO-Freigabe 06.12.2026)

| Arbeitspaket | Status |
|---|---|
| Buchbarkeitsmatrix Inventar × Werbemittel × Methode (PO-06) | `ACCEPTED` lokal – n=422; READY=285; PARTIAL=0; BLOCKED=0; UNKNOWN=0; NA=137 ([Artefakt](../readiness/artifacts/po-go-phase2-buchbarkeit-2026-12-07-po-accepted/)) |
| Contest-Zuordnung WP-P2-01 | `ACCEPTED` lokal (im Matrix-/Fachbereichsumfang) |
| P2-PO-01 Spot-Festpreis = Settlement | `ACCEPTED` lokal (BL-P4-02d; Method-Key bleibt planned) |
| P2-PO-03 Events/Off-Air Free Position | `ACCEPTED` lokal |
| P2-PO-04 / BAR-01…07 Barter | `ACCEPTED` lokal (BAR-04-A; REP weiter aus) |
| P2-PO-02 Social (WP-P2-03) + Social-V2 (#318) | `ACCEPTED` lokal – **17 Leistungsarten**; Influencer/Line-Booster/V2-Vertrag; **S4 ACCEPTED** lokal; Staging-Deploy `VERIFIED`, Browser-Suite `OPEN` |
| P2-PO-05 SWF Einzelzuordnung | `ACCEPTED` lokal inkl. `special_broadcast` Variante C |

| Vorgesehene Berechnungsmethoden vollständig | `ACCEPTED` lokal |
| Weitere Audit-Blocker fachlich | bewusst geschlossen bzw. NA / Staging-Abnahmepunkte |

Acceptance-Gate Phase 2:

- [x] Buchbarkeitsmatrix erstellt (CSV/JSON) und gegen lokalen Bestand geprüft (Reconciliation Contest+Festpreis+Off-Air+Barter)
- [x] Je Bereich Contest/Social/Events/Barter Gap mit Ursachenklassifikation vorgelegt
- [x] P2-PO-01…05 dokumentiert ([`P2-PO-01-05`](../entscheidungen/P2-PO-01-05-phase2-buchbarkeit.md))
- [x] Off-Air Config-Apply lokal + technische Abnahmeevidenz
- [x] SWF-Gruppen A–D individuell entschieden und technisch vorbereitet (WP-P2-06; Apply separat)
- [x] Social-Struktur-/Preisfamilien-Implementierung (WP-P2-03 / PR #287 MERGED)
- [x] Social Repairer-Hardening (#299/#300) + Migration + Config-Apply lokal ([Abschluss](../readiness/PO-GO-PHASE2-social-swf-activation-abschluss-2026-12-03.md))
- [x] Social-Stammdatenpflege Leistungsarten (17 aktiv, keine Standardpreise) lokal 04.12.2026 ([Abschluss](../readiness/PO-GO-WP-P2-P3-final-stammdaten-abschluss-2026-12-04.md))
- [x] Social S4 kaufmännische Fachabnahme (**ACCEPTED** 06.12.2026; N/N 1.500 / media_gross 800)
- [x] BAR-01…07 entschieden ([`BAR-01-07`](../entscheidungen/BAR-01-07-barter-gegengeschaeft.md)); BAR-04 = Variante A
- [x] BAR-07 Anwender-Calc/Dispo-Filter+Summen umgesetzt; REP-Modul weiter `available: false` ([Abschluss](../readiness/PO-GO-WP-P2-07-bar-07-anwenderauswertung-2026-12-04.md))
- [x] WP-P2-07 lokale Funktionsabnahme + PO-Freigabe ([Artefakte](../readiness/artifacts/wp-p2-07-po-abnahme/summary.md); [`PO-Abnahme`](../readiness/PO-GO-P2-P3-local-acceptance-2026-12-06.md))
- [x] Barter-Config-Apply lokal + technische Abnahmeevidenz ([Abschluss](../readiness/PO-GO-PHASE2-barter-apply-abschluss-2026-12-02.md))
- [x] WP-P2-06 Config-Apply lokal (17 Medien) + Matrix-Reconciliation Social/SWF
- [x] Sondersendung 4×90 (`special_broadcast`) fachlich entschieden (Variante C / Free Position)
- [x] Sondersendung Config-Apply lokal (PR #302 MERGED; Apply `dispo_mat_core` PASS 04.12.2026)
- [x] Keine eigenmächtige Berechnungslogik ohne PO-Entscheidung
- [x] Blocker behoben bzw. bewusst `NOT_APPLICABLE` / abgenommen (READY 285 / NA 137)

### Phase 3 – Stammdaten vervollständigen

**Status:** `ACCEPTED` (lokaler fachlicher Stammdaten- und Preisumfang; PO-Freigabe 06.12.2026; **kein** CRM-Import, **kein** Staging-Transfer)

| Arbeitspaket | Status |
|---|---|
| Werbemittel / Medien / Inventare | `ACCEPTED` lokal (14 Inventare / 42 Werbemittel; schreibfrei bestätigt 07.12.2026) |
| Preislisten (Werbung) | `ACCEPTED` lokal für Spot 2026/2027 inkl. bewusst nicht buchbarer Sparse-Zellen; Social ohne Standardlisten |
| Produktionspreise 2027 (PO-04) – acht Spot-Inventare | `ACCEPTED` lokal (8 active 2027; 07.12.2026 bestätigt) |
| CRM-Qualität vor regulärem Import (PO-01 / PO-CRM-IMPORT-PATH-1) | `OPEN` (operatives Gate vor Staging-Import) |
| Weitere Referenz-/Konfigurationsdaten | `ACCEPTED` lokal im MDT-Whitelist-Umfang; Staging-Transfer offen |

Acceptance-Gate Phase 3:

- [x] Fehlende Spotproduktionspreise 2027 der acht Inventare gelistet und lokal gepflegt; Sparse-Spotzellen bewusst nicht buchbar (keine Null-/Schätzbefüllung)
- [x] Für den lokalen Go-live-Kern vorgesehene Preise gepflegt (Staging-Transfer = Phase 4)
- [x] CRM-Importdatei und Datenqualität vor Staging-Import geprüft (operatives Gate; Apply 26.12.2026 mit 3499 gültigen Zeilen, 0 Fehler; nicht Teil der lokalen Phase-3-Freigabe)

### Phase 4 – Vollständige Staging-Synchronisation

**Status:** `ACCEPTED` (26.12.2026; operativer Staging-Cutover 12.12.2026 **PASS**; fachlicher Tabellenersatz **`VERIFIED`**; CRM-Import **`VERIFIED`** 26.12.2026; vollständige Staging-Stammdaten nachgewiesen; S7-PO-04 operativ bereinigt; MDT-Apply weiter STOP)

MDT-Vertrag im Code: Paketschema **2.1.0**, Processing **2.2.0** (Historie 2.0.0/2.1.0 Processing bleibt in älteren Docs; aktueller Code ist maßgeblich).

**Abgrenzung (PO-08):** *Initial-Clone* = einmalige Erstbefüllung (WP-P4-INITIAL-CLONE, Tabellen-Ersatz in einer Transaktion, Status/PKs wie lokal). *MDT* = spätere inkrementelle Änderungen nach der Erstbefüllung. Operativer Cutover 12.12.2026 hat die Clone-Erstbefüllung auf Staging ausgeführt (D-01/D-02/D-03/D-06/D-08). Historisch war S7-PO-04 beim Cutover nicht behoben (D-03: OA-Status 1:1). Operativ am 25./26.12.2026 nach Option 1 bereinigt; Listen 6/7 active je 6 Paare.

Acceptance-Gate:

- [x] **Initiale Staging-Befüllung per bereinigtem Clone (PO-08/PO-GO Cutover 12.12.2026)**: Gates A–J PASS; Bericht [`po-go-phase4-staging-cutover-2026-12-12`](../readiness/artifacts/po-go-phase4-staging-cutover-2026-12-12/00-abschlussbericht-A-L.md); Tabellenersatz **`VERIFIED`**
- [ ] Geprüfter Stammdatentransfer (Schema 2.1.0 / Processing 2.2.0) mit Backup/Dry-Run/Report – **seit PO-08 nur noch für spätere inkrementelle Änderungen**; Apply nur mit gesondertem PO-GO
- [x] CRM-Stammdaten über **regulären CRM-Import** (PO-CRM-IMPORT-PATH-1); Import 5 `applied` 26.12.2026; 3500 Accounts; Nachprüfung [`07-crm-import-nachpruefung.md`](../readiness/artifacts/po-go-phase45-abschluss-uat-vorbereitung-2026-12-26/07-crm-import-nachpruefung.md); Importfunktion unverändert
- [x] Bewegungsdaten nicht übernommen (PO-02); Staging Calc/Dispo weiter 0/0 nach Cutover
- [x] Vorgezogene Staging-Testdatenbereinigung (bestehender Testbestand Calc/Dispo) mit Backup/Dry-Run/PO-GO – **PO-02 Nachtrag 07.12.2026**; Nachweis unter `artifacts/po-go-p4-testdata-cleanup-2026-12-07/`
- [x] Staging-Schutzziele (Admin, CRM, Stammdaten/Preise; Nummernkreise Preserve; Indexierungsschutz D-08) – technischer Smoke PASS; volle Phase-5-Abnahme offen
- [x] Operative Stop-Gates Cutover: frisches Backup + Restore-Nachweis, Exklusivität/Wartung, Baseline-Bindung, C3, Apply ohne `--force`

### Pre-UAT – WP-PRE-UAT-01…04 (neu, PO-08 08.12.2026)

**Status:** `VERIFIED` lokal (PO-09 Merge #306–#311 auf `6a62e17e`; Browser/Clone-Evidenz unter [`po-go-pre-uat-completion-2026-12-09`](../readiness/artifacts/po-go-pre-uat-completion-2026-12-09/00-abschlussbericht-A-O.md)). Scope **vor** der vollständigen Staging-Funktionsabnahme. Phase 2/3 bleiben lokal `ACCEPTED` (Baseline). `WP-P4-INITIAL-CLONE` ist **kein** Pre-UAT-Paket, sondern Phase-4-Vorbereitung.

| Paket | Verbindlicher Inhalt (PO 08.12.2026) | Findings | Status | Worktrees / Branches |
|---|---|---|---|---|
| **WP-PRE-UAT-01** | Kalkulation und kaufmännische Logik | OA-TARGETING-01; OA 2 Dezimalstellen; CALC-DISCOUNT-01 | `VERIFIED` (#306 MERGED; Rabatt-UI Browser PASS) | `fix/pre-uat-01-oa-targeting-decimals` → main |
| **WP-PRE-UAT-02** | Produktkonfiguration und Ausstrahlungsplanung | SOCIAL-CONFIG-01/02; SWF-SCHEDULE-01 | `VERIFIED` (#309/#310 MERGED; S4 lokal BLOCKED wegen leerer Preislisten) | Social/SWF Branches → main |
| **WP-PRE-UAT-03** | Kalkulations-/Dispo-Workflow | DISPO-CUSTOMER-01; CAMPAIGN-PERIOD-01; DISPO-ADVISOR-01 | `VERIFIED` (#308 MERGED) | `feat/pre-uat-03-dispo-customer-advisor` → main |
| **WP-PRE-UAT-04** | UI-Aktualität und Validierung | UI-STALE-01; UI-VALIDATION-01 | `VERIFIED` Validation (#307); UI-STALE-01 nicht reproduziert | `fix/pre-uat-04-ui-validation` → main |
| **WP-P4-INITIAL-CLONE** | Initiale Staging-Befüllung per bereinigter DB-Kopie (Phase 4) | PO-08 Clone statt MDT-Erstapply | `VERIFIED` Skripte+Generalprobe+**Live-Cutover 12.12.2026** | [`po-go-phase4-staging-cutover-2026-12-12`](../readiness/artifacts/po-go-phase4-staging-cutover-2026-12-12/00-abschlussbericht-A-L.md) |

Acceptance-Gate Pre-UAT:

- [x] Feature-/Fix-PRs reviewt und mit PO-Merge-GO gemergt (#306–#311)
- [x] Gezielte Browser-/Regressionsevidenz je Finding (kein 422-Zeilen-Audit)
- [x] D-01…D-03 (Clone) entschieden – D-03 ohne Behebung von S7-PO-04 ausdrücklich dokumentiert
- [x] Offene kaufmännische Entscheidungen (Social-Mischregeln, SWF-Calendar, Dispo-Header-Feinheiten) entschieden oder bewusst zurückgestellt
- [x] Kein ACCEPTED für nicht ausgeführte operative Staging-Schritte

### Phase 5 – Technische und fachliche Staging-Abnahme

**Status:** `IN_PROGRESS` (31.12.2026; Staging-Code `578d6bbc` / 93 Migrationen; Phase 4 `ACCEPTED`; AT-11 `VERIFIED`; PO-SPOT-INDEX-1 Staging abgenommen; UX-03 Staging abgenommen; **kein** ACCEPTED)

| Arbeitspaket | Status | Hinweise |
|---|---|---|
| Staging-Deploy PO-PRE-UAT-UX-03 `578d6bbc` | `VERIFIED` | 31.12. #332; Migrationen **93**; Staffeln 2026/2027 und Produktionspreise unverändert; Abnahme inkl. Preisjahr 2027; Bericht [`po-pre-uat-ux-03-2026-12-31/00-abschlussbericht.md`](../readiness/artifacts/po-pre-uat-ux-03-2026-12-31/00-abschlussbericht.md) |
| Staging-Deploy PO-SPOT-INDEX-1 `ddcd7ed0` | `VERIFIED` | 29.12. #330; Migrationen **92**; historisch; Standardstaffel 2026 unverändert; Staffel 2027 damals noch nicht Inhalt dieses Deploys |
| Vorheriges Staging-Deploy `92c31daa` | `VERIFIED` | 26.12. #329 Carbon 3.17.0 und #328 Reopen-Korrektur; Migrationen **90**; HTTPS/Host-Schutz bestätigt; historisch |
| Vorheriges Staging-Deploy `abe16017` | `VERIFIED` | 26.12. Hotfix #326; historisch |
| Vorheriges Staging-Deploy `f2b6a7bc` | `VERIFIED` | 25.12. lesend bestätigt; Migrationen **88**; historisch |
| Merge #319 Logos + Migration-87-Vertrag | `VERIFIED` | main `214c45b2`; kein Staging-Redeploy in diesem Auftrag |
| Merge #320 Final Closure Doku + Booster-Regression | `VERIFIED` | main `0cb07324`; Phase-5-Arbeitspaket Closure erledigt, nicht ACCEPTED |
| DISPO-UX-02 PERIOD-01…06 + UX-02…08 | `VERIFIED` | PR #321 MERGED `f2b6a7bc`; FINAL-01…03; Pre-Merge-CI `51071985998`; Post-Merge-CI `51082832909`; Staging 88 Migrationen; Bericht [`po-go-dispo-ux-02-final-2026-12-22`](../readiness/artifacts/po-go-dispo-ux-02-final-2026-12-22/00-abschlussbericht-A-L.md) |
| PO-Stammdaten Schutz (Logos/Influencer/Social/Policies) | `VERIFIED` | 26.12. nach CRM-Import: Logos SHA256, Influencer 10, Social 47, Booster 13, Policies 23 unverändert; CRM 3500 nur durch Import 5 |
| Social-V2 Engine S4 / Booster-Zero / Legacy | `VERIFIED` | Unit 6/6 |
| Social-V2 Calculator/Dispo Kernworkflow | `VERIFIED` | Browser Kern + Isolat Standardpreis/Dispo PASS |
| Social-Standardpreise (Admin-Listen) | `VERIFIED` | Isolatkopie; unabhängige Influencer-Revisionen; Override |
| Booster-Clear bei 2. Leistungszeile | `VERIFIED` | Nicht reproduziert (CDP-Artefakt); Unit-Regression im Review-PR |
| Positionsrabatte 10k×0,8×0,9 | `VERIFIED` | Browser Save/Dispo 7.200 |
| OA-Targeting Browser-Referenz 56+25→81 | `VERIFIED` | Final 81 / Media 8.100; Save/Reopen/Dispo |
| UI-STALE-01 | `OPEN` | Debounce abgegrenzt; kein persistenter Stale ohne Reload; nicht UAT-blockierend, solange Reload korrigiert |
| S7-PO-04 | `VERIFIED` | Option 1 operativ: Listen 6/7 active je 6 Paare; 4/5 archived mit 41 Items; `assertActivatable` PASS; kein MDT-Apply; Bericht [`01-s7-po-04-nachweis.md`](../readiness/artifacts/po-go-final-prod-corrections-2026-12-25/01-s7-po-04-nachweis.md) |
| AT-01…21 Traceability | `VERIFIED` | AT-09 und AT-20 PASS erhalten; AT-11 einschließlich Save/Reopen und Zusatznachweis `VERIFIED` auf `92c31daa` |
| Rechnung per Ende Variante B | `VERIFIED` | #324 MERGED `a9ae8ebd`; Jahr-Monat, Auto-Vorschlag je Werbemittel, Restore-Restfälle PASS |
| FINAL-PROD-01 Calc-Flight OA/Social/Free | `VERIFIED` | Wizard-Felder sichtbar; gemischte Flights 01.–28.03.2027 live |
| PRO-005 / AT-11 Spot-Override und Sonstiges | `VERIFIED` | #328 MERGED `92c31daa`; Save/Reopen/Edit und erneutes Speichern auf Staging nachgewiesen; Erteilung und Abschluss auf Restore erhalten |
| Kalkulations-Hotfix Positionszuordnung | `VERIFIED` | #326 MERGED `abe16017`; gemischte Speicherung nach Hotfix vollständig abgeschlossen |
| CRM-Import | `VERIFIED` | PO-manuell 26.12.2026; Import 5 `applied`; 3500 Accounts; 14 neu / 15 neue Version / 3470 unverändert; 0 Konflikte; Nachweis [`07-crm-import-nachpruefung.md`](../readiness/artifacts/po-go-phase45-abschluss-uat-vorbereitung-2026-12-26/07-crm-import-nachpruefung.md) |
| Testdatenbereinigung Closure | `VERIFIED` | FINALPROD und AT-11-Live-Bewegung am 26.12. entfernt; Rest damals inventarisiert; am 29.12. nach PO-SPOT-INDEX-1-Abnahme Calc/Dispo auf Staging 0/0 |
| Phase-5-Freigabevorlage | `VERIFIED` | genau eine Vorlage [`01-phase5-freigabevorlage.md`](../readiness/artifacts/po-go-dispo-ux-02-final-2026-12-22/01-phase5-freigabevorlage.md) auf `578d6bbc` / 93 Migrationen; formale PO-Abnahme `OPEN` |
| Go-live-Readiness 31.12. | `VERIFIED` | kompakte Übersicht [`01-golive-readiness.md`](../readiness/artifacts/po-phase5-final-2026-12-31/01-golive-readiness.md); keine Phase-5-Freigabe |
| Phase-6-Checkliste | `IMPLEMENTED` | konzeptionell [`05-phase-6-uat-checkliste.md`](../readiness/artifacts/po-go-phase45-abschluss-uat-vorbereitung-2026-12-26/05-phase-6-uat-checkliste.md); Phase 6 nicht freigegeben |

Acceptance-Gate:

- [x] Technische Checks (HTTPS, `APP_DEBUG=false`, `MAIL_MAILER=log`, robots Disallow, X-Robots-Tag, kein Basic Auth) – Staging 17.12.2026; 26.12.2026 auf `92c31daa` erneut bestätigt
- [x] AT-11 einschließlich Reopen-Korrektur technisch `VERIFIED` auf `92c31daa`
- [ ] Fachliche Gesamt-Abnahme Phase 5 (formale PO-Abnahme) – `OPEN`; Vorlage [`01-phase5-freigabevorlage.md`](../readiness/artifacts/po-go-dispo-ux-02-final-2026-12-22/01-phase5-freigabevorlage.md)
- [x] Bekannte Blocker/Openings dokumentiert (kein Soft-PASS)
- [ ] Phase-6-Freigabe – **nicht erteilt**

### Phase 6 – Mitarbeiter-UAT vorbereiten

**Status:** `OPEN`

Acceptance-Gate:

- [ ] Pre-UAT-Pakete WP-PRE-UAT-01…04 abgeschlossen bzw. vom PO bewusst zurückgestellt (PO-08)
- [ ] Erneute kontrollierte Testdatenbereinigung vor UAT, falls nach Phase-4-Bereinigung in Phase 5 neue Testvorgänge entstanden (PO-02 Nachtrag) – 29.12.2026 nach PO-SPOT-INDEX-1 auf Calc/Dispo 0/0; am 31.12.2026 nach UX-03-Abnahme bewusst belassen: K-54/K-55 sowie UX-03-ACC-Vorgänge K-56/K-57/K-58, SA-2026-00001, DA-2026-00056-01; keine pauschale Bereinigung
- [ ] Benutzerkonten und Rollen – Live-Login-Test mit Verkäuferkonto für PO-SPOT-INDEX-1 steht aus; Staging hat kein Sales-Konto
- [ ] Mail-Sicherheit
- [ ] UAT-Testkatalog
- [ ] Feedback-/Fehlerprozess
- [ ] Produktionspreise 2027 vollständig (PO-04)
- [ ] PO-SPOT-INDEX-1 technisch abgeschlossen und Staffel 2027 operativ aktiviert – technisch/Staging **erledigt** 29.12.2026; Staffel 2027 auf Staging aktiv; fachliche PO-Abnahme weiter offen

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
| 1 | ~~PO-Fachfreigabe WP-P2-07 / Matrix READY / S4 / Phase 2+3 lokal~~ | 2/3 | `ACCEPTED` 06.12.2026 |
| 2 | ~~Phase-4-Vorbereitung (Export, Diff, Restore C, Runbook)~~ | 4 | `VERIFIED` Vorbereitung 07.12.2026 |
| 3 | ~~Vorgezogene Staging-Testdatenbereinigung (PO-02 Nachtrag)~~ | 4 | `VERIFIED` 07.12.2026 (Calc/Dispo 0) |
| 4 | ~~Staging-Code-Deployment (ADR-003; Backend+Frontend-Build kongruent)~~ | 4 | `VERIFIED` `1192abe…` + Social-Migration |
| 5 | Operativer Inhalts-Apply Staging (MDT; eigenes PO-GO; Konflikte + Ebene C) – **für Erstbefüllung durch Clone ersetzt (PO-08), nicht ausgeführt; bleibt für spätere Deltas** | 1/4 | `OPEN` (Erstbefüllung: ersetzt) |
| 6 | Operativer Preisstatus-Apply (MDT; nach Inhalts-Apply + Backup B) – **für Erstbefüllung ersetzt (PO-08); S7-PO-04 operativ 25./26.12. Option 1, kein MDT-Apply** | 1/4 | `OPEN` (Erstbefüllung: ersetzt; S7 operativ `VERIFIED`) |
| 7 | **PO-Entscheidungen D-01…D-08 + SWF/SOC/CALC/DISPO (PO-09)** | Pre-UAT/4 | `ACCEPTED` 08.12.2026 |
| 8 | **WP-P4-INITIAL-CLONE + operativer Staging-Cutover** | 4 | `ACCEPTED` 26.12.2026; Tabellenersatz 12.12.2026 VERIFIED |
| 8b | **Merge-GO für Pre-UAT-Feature-PRs** #306–#311 (bedingt nach Gates) | Pre-UAT | `VERIFIED` MERGED 09.12.2026 |
| 9 | Regulärer CRM-Import Staging (PO-CRM-IMPORT-PATH-1) | 4 | `VERIFIED` 26.12.2026; Import 5; Phase 4 `ACCEPTED` |
| 10 | Staging-Sicherheitscheckliste ohne Basic Auth (PO-03) inkl. Indexierungsschutz = WP-PRE-UAT-02 | Pre-UAT/5 | `VERIFIED` 17.12. und 26.12. auf `92c31daa` |
| 11 | Erneute UAT-Bereinigung falls neue Phase-5-Testvorgänge (PO-02) | 6 | `OPEN` |

---

## 7. Risiken und Go-live-Blocker (aktueller Stand)

| ID | Risiko / Blocker | Schwere | Status | Bemerkung |
|---|---|---|---|---|
| GLB-01 | Transfer Apply 2.0.0 + Status-Phase: Code `VERIFIED` (PR #281); fachlich/operativ nicht `ACCEPTED`; Inhalts- und Status-Apply offen | hoch | teilweise entschärft | Operativer Apply = eigenes GO; Stop-Gates G5/Ebene C, Provenienz, Runbook-Exklusivität |
| GLB-02 | CRM-Stammdaten auf Staging/Prod | hoch | Staging `VERIFIED` | Regulärer Import 26.12.2026 nachgewiesen; Produktion weiter eigener Schritt; kein eigener Transfer |
| GLB-03 | Social / Events / Barter fachlich unvollständig | hoch | lokal entschärft | Lokal `ACCEPTED` 06.12.2026 inkl. S4; Staging-Transfer offen; BAR-07 REP weiter aus |
| GLB-04 | Contest lokal nicht buchbar (Zuordnung) | mittel | lokal entschärft | Apply PASS 02.12.2026; in READY-Matrix enthalten |
| GLB-05 | Produktionspreise 2027 lückenhaft | hoch | lokal entschärft | 8/8 Spotproduktion 2027 aktiv lokal; Staging-Transfer offen |
| GLB-06 | Buchbarkeit unvollständig / Matrix ohne READY | hoch | lokal entschärft | Matrix n=422; READY=285; PARTIAL=0; BLOCKED=0; UNKNOWN=0; NA=137 (lokal; Staging offen) |
| GLB-07 | Staging-Sicherheitslage jenseits Basic Auth | mittel | entschärft | HTTPS, `APP_DEBUG=false`, Mail `log`, robots/noindex 26.12. auf `92c31daa` bestätigt |
| GLB-08 | UAT-Bereinigung ohne automatische Löschung | mittel | entschärft | Staging-Calc/Dispo nach PO-SPOT-INDEX-1-Abnahme am 29.12.2026 bereinigt; vor Mitarbeiter-UAT erneut prüfen |
| GLB-09 | Betriebs-/Deploy-Readiness (BL-P11-01 / ADR-003) | hoch | offen | Phase 8/9 |
| GLB-10 | Initial-Clone (PO-08): OA-TKP-Aktivierung / S7-PO-04 | hoch | operativ entschärft | Cutover kopierte Status 1:1; Option 1 am 25./26.12.2026: Listen 6/7 active je 6; MDT-Guard bleibt für Deltas |
| GLB-11 | Initial-Clone (PO-08): CRM-Primärschlüsselräume Lokal/Staging unabhängig (0 identische PK+SF-ID; 32 reale Staging-only-Konten; 7 lokale Testkunden) | hoch | offen | D-02; Empfehlung `exclude`; Ersatz per ID nur bei 0 Bewegungsdaten und nie wiederholbar |
| GLB-12 | Initial-Clone: Ersatz verwaist `configuration_snapshots` (1 Bestand) / FK-Zyklen / fehlendes LiveBookability-Prüfskript | mittel | vorbereitet | Preconditions + eigenes GO C3; Skript in WP-P4-INITIAL-CLONE |
| GLB-13 | Staging indexierbar (`robots.txt` `Disallow:` leer, kein `X-Robots-Tag`) | mittel | entschärft | D-08 aktiv: `Disallow: /` und `X-Robots-Tag: noindex, nofollow` |
| GLB-14 | PO-SPOT-INDEX-1 Spotlängenindex 2027 / administrierbare Jahresstaffeln | hoch | Staffel 2027 auf Staging aktiv und operativ geprüft; fachliche PO-Abnahme offen | Pre-UAT-/Go-live-Blocker bleibt bis zur fachlichen PO-Abnahme der tatsächlichen Staffel 2027; keine Wertänderung durch UX-03 |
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

1. ~~**Social S4 Fachabnahme**~~ – **erledigt ACCEPTED** (06.12.2026); N/N 1.500 / media_gross 800.
2. ~~**`special_broadcast`**~~ – **erledigt Variante C** (04.12.2026); PR #302 MERGED + lokaler Apply PASS.
3. ~~**BAR-04 Fakturierung**~~ – **erledigt Variante A** (02.12.2026).
4. Ob/wie `PO-STD-V2` und `PO-OA-BUDGET-V2` für den erweiterten Go-live-Scope angepasst werden.
5. ~~Zeitpunkt Staging-Testdatenbereinigung~~ – Bestand in Phase 4 vorgezogen (07.12.2026); erneute UAT-Bereinigung falls Phase-5-Neuanlage.
6. Explizite Go-live-Freigabe (Phase 9).
7. G1 Proof-Max-Age, G3 Schutzbegriff, G6 HMAC-Rotation (siehe §16.9-Tabelle) – **weiterhin offen**, nicht erledigt.
8. Operative Phase-4-Schritte: Deployment und CRM-Import erledigt; MDT-Inhalts-/Status-Apply weiter nur mit eigenem PO-GO, für die Erstbefüllung durch Clone ersetzt.
9. **PO-08-Folgeentscheidungen (08.12.2026, alle offen):** D-01 Variante A/B; **D-02 CRM `include`/`exclude` (ID-Kollision, Empfehlung `exclude`)**; **D-03 OA-TKP-Status beim Clone (S7-PO-04 nicht behoben; Empfehlung A mit Risikoakzeptanz)**; D-04 CRM-PII/Mail; D-05 Preislisten direkt `active`; D-06 `social_price_lists`-Drift entfernen; D-07 Benutzerhandhabung; D-08 Indexierungsschutz-Weg; Inhalt WP-PRE-UAT-01…04 bestätigen. Details: [`07-po-entscheidungen-und-risiken`](../readiness/artifacts/po-go-p4-initial-clone-2026-12-08/07-po-entscheidungen-und-risiken.md).

**Erledigt / abgelöst (02.12.2026):** CRM-Transfer Implementierungs-GO (PO-CRM-IMPORT-PATH-1); Spot-Festpreis Method-Key vs Settlement (**P2-PO-01** = Settlement / BL-P4-02d); Events Free Position (**P2-PO-03**); Barter keine eigene Engine (**P2-PO-04**); **BAR-01…07** inkl. **BAR-04 Variante A** (Meridian manuell; keine Tool-Fakturierung).

---

## 9. Relevante PRs und Commit-SHAs

| Bezug | PR / SHA | Anmerkung |
|---|---|---|
| Sondersendung Variante C | PR [#302](https://github.com/MORE-m/dispo/pull/302) MERGED / `420ffa046a525e5dd9ceeaebf692f9f82283913c` | Apply `dispo_mat_core` PASS 04.12.; Post-Merge-CI `47321946100`; Backup `local-backups/wp-p2-06-special-broadcast-apply-20261204-120833` |
| Matrix nach Sondersendung | [`matrix-reconciliation-special-broadcast-2026-12-04`](../readiness/PO-GO-PHASE2-matrix-reconciliation-special-broadcast-2026-12-04.md) | n=422; PARTIAL 270; BLOCKED 15; NA 137 |
| BAR-07 Anwenderauswertung | PR [#303](https://github.com/MORE-m/dispo/pull/303) MERGED / `c8b2179…` | Calc-/Dispo-Filter+Summen; REP weiter aus; technisch verifiziert; Post-Merge-CI SUCCESS |
| Social-/Prod-Stammdaten lokal | Backup `local-backups/wp-p2-p3-final-stammdaten-20261204-145100` | 17 Leistungsarten + 7 Prod-Listen 2027; Sparse PO-Entscheidung |
| Matrix nach Stammdaten | [`matrix-reconciliation-social-prod-stammdaten-2026-12-04`](../readiness/PO-GO-PHASE2-matrix-reconciliation-social-prod-stammdaten-2026-12-04.md) | n=422; PARTIAL 285; BLOCKED 0; NA 137 |
| `main` nach Hardening #300 | `31b7bb2ea662bfe2b16911e23d456269ce9c7814` | Social-Repairer DB-Gate/Transaktion/#300 Realign; Post-Merge `47168853979` |
| Lokaler Social/SWF-Apply | Backup `local-backups/wp-p2-social-swf-activation-20261203-180905` | Migration+3 Applies PASS; Abschlussbericht 03.12.2026 |
| Matrix nach Social/SWF | [`matrix-reconciliation-social-swf-2026-12-03`](../readiness/PO-GO-PHASE2-matrix-reconciliation-social-swf-2026-12-03.md) | n=418; PARTIAL 266; BLOCKED 23; NA 129 |
| `main` nach PR #292 | `f3c6f563753aeb3602493777411a47413c5233f4` | SWF WP-P2-06; Integrations-CI `47112613869`; Post-Merge-CI `47123630292` |
| Social Merge PR #287 | `30336584bca6b70ce9185d7fe78e72c5af9163e5` | Post-Merge-CI `47112480936` SUCCESS; S4 PARTIAL |
| Aktivierungsplan Social+SWF | [`PO-GO-PHASE2-social-swf-local-activation-plan-2026-12-03`](../readiness/PO-GO-PHASE2-social-swf-local-activation-plan-2026-12-03.md) | EXECUTED lokal |
| `main` nach PR #294 | `fcd77da3034dc0b51b3ee56dd02cc219cc7a4d39` | Barter Closure BAR-04-A; Feature-CI `46935945471` |
| Barter lokaler Apply | Backup `local-backups/wp-p2-05-barter-apply-20261202-203034` | PASS; 8 Inventare × avg/cal bookable |
| Abschlussbericht Barter | [`PO-GO-PHASE2-barter-apply-abschluss`](../readiness/PO-GO-PHASE2-barter-apply-abschluss-2026-12-02.md) | A–9 |
| `main` nach PR #286 | `739f28e3ff74d2e0fe6c8e01bfe1581fc3888f37` | Phase-2 Buchbarkeit P2-PO-01…05 gemergt |
| Feature-CI PR #286 | Run `46893285843` | ci/mysql/e2e-spt008 success (nach PHPStan-Fix) |
| Post-Merge-CI main (#286) | Run `46901203798` | **success** (ci/mysql/e2e-spt008) |
| Docs Off-Air-Nachzug | PR [#288](https://github.com/MORE-m/dispo/pull/288) MERGED / `e411a20…` | Masterplan 1.8.0 + Matrix; Post-Merge-CI `46902216988` success |
| Contest lokaler Apply | Backup `local-backups/wp-p2-01-contest-apply-20261202-131436` | PASS; Contest bookable |
| Contest-Apply-Evidenz | [`PO-GO-WP-P2-01-contest-apply-2026-12-02.md`](../readiness/PO-GO-WP-P2-01-contest-apply-2026-12-02.md) | aus PR #285/#289 nachgezogen; PRs schließen |
| Off-Air lokaler Apply | Backup `local-backups/wp-p2-offair-apply-20261202-151929` | PASS; Off-Air free_position bookable |
| Abschlussbericht Off-Air | [`PO-GO-PHASE2-offair-apply-abschluss`](../readiness/PO-GO-PHASE2-offair-apply-abschluss-2026-12-02.md) | A–J |
| `main` nach PR #284 | `d8a3a23cc70b816e68b146659bc9792379d17e8e` | Contest-Repairer gemergt |
| EPIC-03-F Vertrag 2.0.0 | Docs auf `main` (u. a. PR #276 Operational Readiness) | technisch abgenommen |
| Slice 6a Dry-Run CLI | PR #277 / Merge in Basislinie | Voraussetzung für operativen Dry-Run |
| Slice 6b Apply | PR [#279](https://github.com/MORE-m/dispo/pull/279) MERGED / Merge-SHA `171aad700ee2cd0a43e8e434a042fa16fcb28d09` | Feature-/Post-Merge-CI pass; Staging-Apply weiter STOP |
| Docs Slice 6b VERIFIED | PR [#280](https://github.com/MORE-m/dispo/pull/280) MERGED | Statusnachzug |
| Slice 6b Hardening + Slice 7 | PR [#281](https://github.com/MORE-m/dispo/pull/281) MERGED / Merge-SHA `91441bb24c2d6f328492eb0dfe09e002c119aa27` | Feature-HEAD `72a98de…`; CI `45849077903` PASS; Verarbeitungsvertrag 2.1.0; kein operativer Apply |
| Docs Slice 7 VERIFIED | PR [#282](https://github.com/MORE-m/dispo/pull/282) MERGED | Statusnachzug |
| Tabellenklassifikation | `docs/readiness/EPIC-03-F-table-classification-2-0-0.md` | alle Tabellen; CRM außerhalb 6b |
| PO-CRM-IMPORT-PATH-1 | `docs/entscheidungen/PO-CRM-IMPORT-PATH-1-regulaerer-import.md` | CRM = regulärer Import |
| Buchbarkeitsmatrix PO-06 | `docs/readiness/PO-GO-PHASE2-buchbarkeitsmatrix-2026-12-02.md` | Phase 2 Historie |
| Pre-UAT PRs (08.12.2026) | #306 OA Targeting/Dezimal; #307 UI-Validation; #308 Dispo Kunde/Advisor; #309 Social Config; #310 SWF Zeitschienen; #311 Docs/Clone | **OPEN** – kein Merge ohne PO-GO |
| Abschlussbericht A–M | [`po-go-pre-uat-kurskorrektur-2026-12-08`](../readiness/artifacts/po-go-pre-uat-kurskorrektur-2026-12-08/00-abschlussbericht-A-M.md) | STOP bis Merge-/Cutover-GO |
| WP-P4-INITIAL-CLONE (PO-08) | [`po-go-p4-initial-clone-2026-12-08`](../readiness/artifacts/po-go-p4-initial-clone-2026-12-08/00-overview.md); Skripte `scripts/p4-initial-clone/` | Vorbereitung 08.12.2026; **kein** PR/Commit, nichts ausgeführt; Basis-SHA unverändert `1192abe…` |
| Matrix READY PO-ACCEPTED | [`po-go-phase2-buchbarkeit-2026-12-07-po-accepted`](../readiness/artifacts/po-go-phase2-buchbarkeit-2026-12-07-po-accepted/) | READY 285 / NA 137; führend |
| PO lokale Abnahme P2/P3 | [`PO-GO-P2-P3-local-acceptance-2026-12-06`](../readiness/PO-GO-P2-P3-local-acceptance-2026-12-06.md) | ACCEPTED lokal |
| WP-P2-07 Evidenz + Closure | PR [#305](https://github.com/MORE-m/dispo/pull/305) | Merge nach grüner CI freigegeben |
| Historische CUT/Closure | siehe Abschnitt 4 | abgelöst bzgl. Scope-Abgrenzung |

*(Tabelle bei jedem abgeschlossenen Arbeitspaket aktualisieren.)*

---

## 10. Aktuelle Phase und nächster freigegebener Arbeitsschritt

- **Aktuelle Phase:** **Phase 5 – Technische und fachliche Staging-Abnahme** (`IN_PROGRESS`; Release `578d6bbc` / 93 Migrationen; Phase 4 `ACCEPTED`; AT-11 `VERIFIED`; PO-SPOT-INDEX-1 Staging abgenommen; UX-03 Staging abgenommen; formale PO-Abnahme offen; MDT weiter STOP)
- **Phase 1:** technisch `VERIFIED`; inkrementelle MDT-Applies weiter `OPEN`/STOP
- **Phase 2:** lokal `ACCEPTED` (06.12.2026)
- **Phase 3:** lokal `ACCEPTED` (06.12.2026; kein CRM-Import)
- **Contest / Off-Air / Barter / SWF / Social:** lokal applied und fachlich `ACCEPTED`; BAR-07 REP weiter `available: false`
- **Social S4:** `ACCEPTED` – N/N 1.500; media_gross 800; Rabatt/AE aus; Steuer/Faktura OUT
- **Produktionspreise 2027:** 8/8 Spotproduktion aktiv (lokal + Staging nach Cutover); Sparse-Spotstunden bewusst nicht buchbar (75/Jahr)
- **Buchbarkeitsmatrix:** n=422; `READY=285`; PARTIAL=0; BLOCKED=0; UNKNOWN=0; NA=137; Staging LiveBookability **285/285** ([führendes Artefakt](../readiness/artifacts/po-go-phase2-buchbarkeit-2026-12-07-po-accepted/))
- **PO-02 Nachtrag:** Staging-Testbewegungsdaten-Bereinigung in Phase 4; Artefakte `artifacts/po-go-p4-testdata-cleanup-2026-12-07/`
- **P4 Medien/Generalprobe 08.12.2026:** Artefakte `artifacts/po-go-p4-media-repair-2026-12-08/` — isoliert 0 Medienkonflikte; Inhalts-Apply PASS; LiveBookability 285/285; Preisstatus-Apply STOP (OA/S7-PO-04)
- **Abschluss Stammdaten:** [`PO-GO-WP-P2-P3-final-stammdaten-abschluss-2026-12-04`](../readiness/PO-GO-WP-P2-P3-final-stammdaten-abschluss-2026-12-04.md)
- **Lokale PO-Abnahme P2/P3:** [`PO-GO-P2-P3-local-acceptance-2026-12-06`](../readiness/PO-GO-P2-P3-local-acceptance-2026-12-06.md)
- **WP-P2-07:** Harness **80/80** · Browser **15/15** · AT-01 **23.448** · OA AT-08 **5600** · Artefakte `docs/readiness/artifacts/wp-p2-07-po-abnahme/`
- **Staging (nach Cutover 12.12.2026):** Code `6950d170`; Migrationen 84; Calc/Dispo 0/0; CRM 3486; Users 1; fachlicher Tabellenersatz VERIFIED; Indexierungsschutz D-08 aktiv; Bericht: [`po-go-phase4-staging-cutover-2026-12-12`](../readiness/artifacts/po-go-phase4-staging-cutover-2026-12-12/00-abschlussbericht-A-L.md)
- **PO-08 (08.12.2026):** Erstbefüllung Staging per bereinigtem lokalem Clone statt MDT-Apply; MDT nur für spätere Deltas; Pre-UAT-Pakete WP-PRE-UAT-01…04 vor voller Staging-UAT
- **PO-09 (09.12.2026):** PRs #306–#311 MERGED auf `6a62e17e`; Docs #312 MERGED (`1c3ca832`); Post-Merge-CI `48346459240` SUCCESS; Abschlussbericht A–O: [`po-go-pre-uat-completion-2026-12-09`](../readiness/artifacts/po-go-pre-uat-completion-2026-12-09/00-abschlussbericht-A-O.md)
- **PO-09 Acceptance Closure (10./12.12.2026):** C1–C6 + Preserve/Drift-Gates; #313 MERGED (`6950d170`); Post-Merge-CI `48998260756` SUCCESS; lokales Release `dispo_mat_core` aktiviert; Docs #315 MERGED (`cfe414d1`); Bericht: [`po-go-po-09-acceptance-closure-2026-12-10`](../readiness/artifacts/po-go-po-09-acceptance-closure-2026-12-10/00-abschlussbericht-A-L.md)
- **S7-PO-04:** am 25.12.2026 operativ nach Option 1 bereinigt; UI-STALE-01 nicht reproduziert (OPEN)
- **Social-V2 (16.12.2026):** #318 MERGED `e96ca6ab`; lokal `dispo_mat_core` 86 Migrationen; Artefakte `artifacts/po-go-social-v2-2026-12-16/`; Staging weiter `6950d170`
- **DISPO-UX-02 (22.12.2026):** #321 MERGED `f2b6a7bc`; lokal `dispo_mat_core` 88 Migrationen; Staging `f2b6a7bc` / 88; UX02-Testdaten bereinigt; Bericht [`po-go-dispo-ux-02-final-2026-12-22`](../readiness/artifacts/po-go-dispo-ux-02-final-2026-12-22/00-abschlussbericht-A-L.md)
- **DISPO-UX-02 Abschlussdokumentation (25.12.2026):** GitHub/Release/Backup lesend bestätigt; PO-Stammdaten unverändert; Rest `DA-2026-00028-03` dokumentiert; damalige Freigabevorlage historisch
- **Security #323 / Docs #322 (25.12.2026):** #323 MERGED `419c3391` (pki-framework 1.6.5, es-toolkit 1.53.1); #322 MERGED `8d23ef54`
- **S7-PO-04 Option 1 (25./26.12.2026):** Staging und lokales `dispo_mat_core` OA-Listen 6/7 active je 6 Paare; historische 41-Item-Listen archiviert; kein MDT-Apply
- **Produktkorrekturen #324 (26.12.2026):** MERGED `a9ae8ebd`; Rechnung per Ende Variante B, FINAL-PROD-01, PRO-005/AT-11; lokal und Staging 90 Migrationen
- **REV-FINAL-01/02 (25.12.2026):** Revisionsmapping nur Medienpositionen; neue Rechnungsmonate nur YYYY-MM
- **Kalkulations-Hotfix #326 (26.12.2026):** MERGED `abe16017`; stabile Positionszuordnung; Pre-Merge-CI `51928890937`; Post-Merge-CI `51937344611`; lokal + Staging deployed; gemischte Abnahme PASS; FINALPROD-Testdaten bereinigt; Bericht [`po-go-calc-position-identity-hotfix-2026-12-26`](../readiness/artifacts/po-go-calc-position-identity-hotfix-2026-12-26/00-abschlussbericht.md)
- **Phase-4/5-Konsolidierung (26.12.2026):** Release `abe16017` lesend bestätigt; kein Redeploy; AT-Matrix, CRM-Anleitung, Restbewegungen inkl. K-50, Phase-6-Checkliste; Bericht [`po-go-phase45-abschluss-uat-vorbereitung-2026-12-26`](../readiness/artifacts/po-go-phase45-abschluss-uat-vorbereitung-2026-12-26/00-abschlussbericht-A-L.md)
- **AT-11-Zusatznachweis (26.12.2026):** Restore-Kopie; Sonderfreigabe erteilt; Override-Auftrag ohne Admin-Override abgeschlossen; Save/Reopen `ACTUAL_BUG`; Korrektur-PR #328 vorbereitet, nicht gemerged; kein Deployment
- **CRM-Import-Nachprüfung (26.12.2026):** PO-Import 5 `applied`; 3500 Accounts; Bestandsschutz außerhalb CRM unverändert; Bericht [`07-crm-import-nachpruefung.md`](../readiness/artifacts/po-go-phase45-abschluss-uat-vorbereitung-2026-12-26/07-crm-import-nachpruefung.md)
- **Phase 4 ACCEPTED (26.12.2026):** PO-Abnahme; CRM-Import 5 und vollständige Staging-Stammdaten nachgewiesen
- **Security #329 (26.12.2026):** MERGED `15311506`; Carbon 3.17.0; Pre-Merge-CI `51955781530`; Post-Merge-CI `51963396832`
- **AT-11-Korrektur #328 (26.12.2026):** MERGED `92c31daa`; Save/Reopen/Edit nachgewiesen; Pre-Merge-CI `51963470079`; Post-Merge-CI `51973362862`; lokal und Staging deployed; AT-11 `VERIFIED`; Bericht [`at-11-reopen-final/00-nachweis.md`](../readiness/artifacts/po-go-phase45-abschluss-uat-vorbereitung-2026-12-26/at-11-reopen-final/00-nachweis.md)
- **PO-SPOT-INDEX-1 Merge/Staging (29.12.2026):** PR #330 gemergt `ddcd7ed0`; Post-Merge-CI `52499669117` PASS; Staging migriert auf 92; Standardstaffel 2026 unverändert; keine Staffel 2027; Staging-Testdaten Calc/Dispo bereinigt; Bericht [`artifacts/po-spot-index-1-merge-staging-2026-12-29/00-abschlussbericht.md`](../readiness/artifacts/po-spot-index-1-merge-staging-2026-12-29/00-abschlussbericht.md)
- **Weiter offen nach PO-SPOT-INDEX-1:** GLB-14 bis zur fachlichen PO-Abnahme der aktiven Staffel 2027; Live-Login-Test mit Verkäuferkonto; MariaDB-Bestandstests `SwfTrailerCatalogMigrationTest` und `MasterDataTransferImporterV2PhaseBTest`
- **PO-PRE-UAT-UX-03 (29.12.2026):** PR [#332](https://github.com/MORE-m/dispo/pull/332) auf `feat/po-pre-uat-ux-03`; ergänzende Produktionsfreigabe für alle freigegebenen Profile; Staffel 2027 nur gelesen; kein Merge ohne PO-GO; Bericht [`artifacts/po-pre-uat-ux-03-2026-12-29/00-abschlussbericht.md`](../readiness/artifacts/po-pre-uat-ux-03-2026-12-29/00-abschlussbericht.md)
- **PO-PRE-UAT-UX-03 Finale Erweiterung (30.12.2026):** PRO-01 bis PRO-09 umgesetzt auf demselben Feature-Branch; individuelle Produktionspreise ohne Liste, Free-Position-Preisjahr, Standardangebote mit Produktion; Staffel 2027 unverändert; damals noch kein Merge; Bericht [`artifacts/po-pre-uat-ux-03-2026-12-30/00-abschlussbericht.md`](../readiness/artifacts/po-pre-uat-ux-03-2026-12-30/00-abschlussbericht.md) historisch
- **PO-PRE-UAT-UX-03 Final Gate, Merge und Staging (31.12.2026):** PR #332 gemergt `578d6bbc`; Pre-Merge-CI `52939370239` PASS; Post-Merge-CI `52955772710` PASS; Staging migriert auf 93; Staffeln 2026/2027 und Produktionspreise unverändert; Bericht [`artifacts/po-pre-uat-ux-03-2026-12-31/00-abschlussbericht.md`](../readiness/artifacts/po-pre-uat-ux-03-2026-12-31/00-abschlussbericht.md)
- **PO-PHASE5-FINAL Dokumentationsabschluss (31.12.2026):** UX-03-Abschlussbericht und Screenshots gesichert; historische Berichte gekennzeichnet; einzige Phase-5-Freigabevorlage fortgeschrieben; Go-live-Readiness dokumentiert; Docs-only-PR ohne Merge bis PO-GO; Bericht [`artifacts/po-phase5-final-2026-12-31/00-abschlussbericht.md`](../readiness/artifacts/po-phase5-final-2026-12-31/00-abschlussbericht.md)
- **Empfohlener nächster PO-Arbeitsschritt:** Freigabevorlage prüfen; fachliche Abnahme der operativen Staffel 2027 (GLB-14); formale Phase-5-Entscheidung; Docs-PR nur mit gesondertem Merge-GO; Live-Login-Test mit Verkäuferkonto erst nach Phase-6-Vorbereitung; keine Mitarbeiter-UAT und keine Produktion ohne gesondertes PO-GO; Phase 6 nicht ohne gesonderte PO-Freigabe beginnen

---

## 11. Änderungsprotokoll

| Version | Datum | Änderung |
|---|---|---|
| `1.9.39` | 2026-12-31 | **PO-PHASE5-FINAL:** Dokumentationsabschluss; einzige Phase-5-Freigabevorlage auf `578d6bbc` / 93 Migrationen; Go-live-Readiness; historische Berichte gekennzeichnet; GLB-14 und Phase-5-ACCEPTED weiter offen; Docs-only-PR ohne Merge |
| `1.9.38` | 2026-12-31 | **PO-PRE-UAT-UX-03 Final Gate, Merge und Staging:** PR #332 gemergt `578d6bbc`; Staging 93 Migrationen; Staffeln 2026/2027 unverändert; GLB-14 weiter offen; keine Produktion und keine Mitarbeiter-UAT |
| `1.9.37` | 2026-12-30 | **PO-PRE-UAT-UX-03 Finale Erweiterung:** PRO-01 bis PRO-09; individuelle Produktionspreise ohne Liste; optionale Listen für OA/Podcast/Events; Free-Position-Preisjahr; Standardangebote mit Produktion; Staffel 2027 unverändert; kein Merge/Deploy ohne PO-GO |
| `1.9.36` | 2026-12-29 | **PO-PRE-UAT-UX-03 Ergänzung:** Produktion optional für alle freigegebenen Profile; frühere Spot-Classic-×-Durchschnitt-Beschränkung abgelöst; offene PO-Fragen zu Listen/Individualpreis/Standardangeboten; Staffel 2027 unverändert; kein Merge/Deploy ohne PO-GO |
| `1.9.35` | 2026-12-29 | **PO-PRE-UAT-UX-03:** Feature-Branch; Live-Übersicht Produktion, Festpreis mit Produktion, Flugzeitraum-Ausnahme; Staffel 2027 auf Staging aktiv und operativ geprüft, GLB-14 bis PO-Abnahme offen; kein Merge/Deploy ohne PO-GO |
| `1.9.34` | 2026-12-29 | **PO-SPOT-INDEX-1 Merge/Staging:** PR #330 gemergt `ddcd7ed0`; Staging-Abnahme PASS; Testdaten Calc/Dispo bereinigt; operative Staffel 2027, Live-Login-Test mit Verkäuferkonto und Mitarbeiter-UAT weiter ohne PO-GO |
| `1.9.33` | 2026-12-29 | **PO-SPOT-INDEX-1 Final Review:** historischer Backfill nur `spot_classic`; Korrekturmigration für Fehlpins; PR #330 bleibt offen; Merge und operative Staffel 2027 weiter ohne PO-GO |
| `1.9.32` | 2026-12-28 | **PO-SPOT-INDEX-1 CI:** PR #330 @ `6feaaac2`; `ci`/`mysql`/`e2e-spt008` PASS; technischer Branch-Abschluss; Merge und operative Staffel 2027 weiter offen |
| `1.9.31` | 2026-12-28 | **PO-SPOT-INDEX-1:** Pre-UAT-/Go-live-Blocker GLB-14; SI-01…SI-07 verbindlich; technischer vs. operativer 2027-Abschluss getrennt; kein Merge/Staging ohne PO-GO |
| `1.9.30` | 2026-12-26 | **Security #329 / AT-11 / Phase-4-Abnahme:** #329 `15311506`; #328 `92c31daa`; lokal und Staging deployed; AT-11 VERIFIED; Phase 4 ACCEPTED; Phase 5 weiter IN_PROGRESS; kein Phase-6; STOP |
| `1.9.29` | 2026-12-26 | **CRM-Import-Nachprüfung:** PO-Import 5 `applied`; 3486→3500; 14/15/3470; 0 Konflikte; Bestandsschutz VERIFIED; Phase 4 technisch vollständig nachgewiesen und zur PO-Abnahme bereit; Phase 4/5 nicht ACCEPTED; kein Phase-6; STOP |
| `1.9.28` | 2026-12-26 | **AT-11-Zusatznachweis:** Restore-Kopie; Sonderfreigabe erteilt; Override-Abschluss ohne Admin-Override; Save/Reopen `ACTUAL_BUG`; Korrektur vorbereitet; CRM unverändert; Rest inkl. K-51; #327 nicht gemerged; Phase 4/5 weiter IN_PROGRESS; kein Phase-6; STOP |
| `1.9.27` | 2026-12-26 | **Phase-4/5-Konsolidierung:** Release `abe16017` lesend bestätigt; einzige Freigabevorlage bleibt UX-02-Pfad; AT-11-Zusatz NEEDS_SUPPLEMENT; CRM weiter PO-manuell; Restbewegungen inkl. K-50 inventarisiert; Phase-6-Checkliste konzeptionell; Phase 4/5 weiter IN_PROGRESS; kein Phase-6; STOP |
| `1.9.26` | 2026-12-26 | **Kalkulations-Hotfix #326:** stabile Positionszuordnung; Merge `abe16017`; CI `51928890937`/`51937344611`; lokal + Staging 90 Migrationen; gemischte Abnahme PASS; AT-11/PRO-005 VERIFIED; FINALPROD bereinigt; genau eine Phase-5-Freigabevorlage; Phase 5 weiter IN_PROGRESS; kein Phase-6; STOP |
| `1.9.25` | 2026-12-25 | **REV-FINAL-01/02:** Revisionsmapping und eindeutige Rechnungsmonate auf PR #324; Feature-HEAD `67fe89f7`; Merge/Staging erst nach CI-Gate; Phase 5 weiter IN_PROGRESS; kein Phase-6 |
| `1.9.24` | 2026-12-25 | **Finale Produktkorrekturen:** #323/#322 auf main; S7-PO-04 Option 1 operativ VERIFIED; Rechnung per Ende Variante B, FINAL-PROD-01 und PRO-005 lokal im offenen Review-PR; kein Produkt-Merge; kein Staging-Deploy; Phase 5 weiter IN_PROGRESS; kein Phase-6; STOP |
| `1.9.23` | 2026-12-25 | **DISPO-UX-02 Abschlussdokumentation:** operativer Bericht gesichert; Release/Backup/Bestandsschutz lesend bestätigt; FINAL-01…03 und AT-09/11/20 ausgewiesen; Restpunkte getrennt; genau eine Phase-5-Freigabevorlage; Phase 5 weiter IN_PROGRESS; kein Phase-6; STOP |
| `1.9.22` | 2026-12-22 | **DISPO-UX-02 Finalisierung:** FINAL-01…03; #321 MERGED `f2b6a7bc`; CI `51071985998`/`51082832909`; lokal + Staging 88 Migrationen; AT-09/20 PASS; AT-11 weiter NEEDS_SUPPLEMENT; UX02-Cleanup; Phase 5 weiter IN_PROGRESS; kein Phase-6; STOP |
| `1.9.21` | 2026-12-20 | **DISPO-UX-02 Review-Korrektur:** REV-01…10; PERIOD T01–T24 und Browser A–P lokal PASS; GitHub-CI `50665212832` auf `79aa2f1a` grün; PR #321 weiter IN_REVIEW; kein Merge ohne GO; Phase-5 Openings S7/UI-STALE-01/CRM/AT-09/11/20 erhalten; STOP |
| `1.9.19` | 2026-12-17 | **Phase-5 Final Closure:** 86/87 Mig erklärt; Social-Standardpreis Isolat PASS; S7 Option-1 Isolat PASS + Entscheidungsvorlage; AT-01…21 Traceability; Review-PR Docs+Booster-Test; Phase 5 weiter IN_PROGRESS; kein Deploy/Merge/Phase-6; STOP |
| `1.9.18` | 2026-12-17 | **Phase-5 Acceptance Closure:** PO-Stammdaten-Schutz; Diff; Backup; Social/OA/Rabatt Browser PASS; Booster-Clear nicht reproduziert; S7 konkretisiert; Cleanup PHASE5-CLOSURE-*; Phase 5 weiter IN_PROGRESS; kein Deploy/Merge/Phase-6; STOP |
| `1.9.17` | 2026-12-16 | **PO-GO Social-V2:** #318 MERGED `e96ca6ab`; REV-01…10; lokales Release mat_core (Backup+Probe+Migrate+Build); Staging unverändert; CRM/UI-STALE/S7-PO-04 OPEN; STOP |
| `1.9.16` | 2026-12-12 | **PO-GO Staging-Cutover:** Gates A–J PASS; Release `6950d170` auf Staging; 80→84 Migrationen; C3 Legacy-Snapshot; fachlicher Tabellenersatz VERIFIED; LiveBookability 285; D-08 robots/noindex; #315 MERGED; Phase 4 IN_PROGRESS (CRM offen); STOP |
| `1.9.15` | 2026-12-12 | **PO-GO #313:** Clone-Review 3.1–3.4; Merge `6950d170`; Post-Merge-CI grün; lokales finales Release aktiviert; Transferpaket+Runbook; Phase 4 weiter IN_PROGRESS; kein Staging-Cutover |
| `1.9.14` | 2026-12-10 | **PO-09 Acceptance Closure:** C1–C6 Apply-Gates; 10 Negativtests realer Apply-Pfad; UAT Soft-PASS/S4/UAT-17 korrigiert; frisches Staging-Backup + Generalprobe `preuat10a`; Closure-PR ohne Merge; UI-STALE OPEN; kein Live-Cutover |
| `1.9.13` | 2026-12-09 | **PO-09 Completion:** #306–#311 MERGED (`6a62e17e`); Pre-UAT-01…04 lokal VERIFIED; isolierte Clone-Generalprobe+Negativtests PASS; Abschlussbericht A–O; kein Staging-Cutover; S7-PO-04/UI-STALE/S4-Preise offen |
| `1.9.12` | 2026-12-09 | PO-09 Merge-GO + Clone-Gates SIGNAL; Feature-Branches; Masterplan-Zwischenstand vor Merge |
| `1.9.11` | 2026-12-08 | **PO-08:** Erstbefüllung Staging per bereinigtem lokalem Clone statt MDT-Apply (MDT nur inkrementell); Pre-UAT-Scope WP-PRE-UAT-01…04 verbindlich (Kalkulation/Produkt/Dispo-UI); PRs #306–#311 OPEN; Phase 4 `IN_PROGRESS`, Phase 2/3 `ACCEPTED` unverändert; Clone-Doku + dry-run-sichere Skripte (`po-go-p4-initial-clone-2026-12-08`, `scripts/p4-initial-clone/`); OA/S7-PO-04 **nicht behoben** (Clone umgeht Guard, D-03); CRM-ID-Kollision D-02 zur PO-Entscheidung; nichts ausgeführt, kein ACCEPTED |
| `1.9.10` | 2026-12-08 | PO-GO Medienkonfliktlösung: isolierte Repair+Inhalts-Generalprobe PASS (0 Medienkonflikte, LiveBookability 285); Preisstatus-Apply STOP (OA/S7-PO-04); Gate G nicht ausgeführt; Staging weiter 17 Konflikte; P4-C/D STOP; G1/G3/G6 Vorlage |
| `1.9.9` | 2026-12-07 | PO-02 Nachtrag: Staging-Testdatenbereinigung (Calc/Dispo) von Phase 6 nach Phase 4 vorgezogen; Gates/Backup/Dry-Run bleiben; erneute UAT-Bereinigung bei Phase-5-Neuanlage; MDT-Apply weiter STOP |
| `1.9.8` | 2026-12-07 | PO-Freigabe 06.12.2026 dokumentiert: Phase 2+3 lokal ACCEPTED; S4 ACCEPTED; Matrix READY 285 / NA 137; Phase 4 IN_PROGRESS nur Vorbereitung; Merge #305 GO; operativer Staging-Transfer weiter STOP |
| `1.9.7` | 2026-12-06 | WP-P2-07 UI-/Workflow-Abschluss: Browser 15/15; Social/Produktion Soft-PASS als Testfehler korrigiert; AT-08 OA Browser; keine Produktfixes; Phase 2 IN_PROGRESS; kein READY/ACCEPTED/Staging |
| `1.9.7` | 2026-12-06 | WP-P2-07 Acceptance-Closure: Harness 80/80, Browser 10/10; AT-01 23448 inkl. Prod; S4 1500; Matrix-Nachweise verdichtet; PO-Freigabevorlage; Phase 2 IN_PROGRESS; kein READY/ACCEPTED/Staging |
| `1.9.6` | 2026-12-04 | Social 17 Leistungsarten + 7 Prod-Preise 2027 lokal; Sparse bewusst nicht buchbar; Matrix PARTIAL 285 / BLOCKED 0; BAR-07 MERGED/verifiziert; Phase 2 IN_PROGRESS; Phase 3 Teil VERIFIED lokal; nächster Schritt WP-P2-07 Fachabnahme |
| `1.9.5` | 2026-12-04 | Konsolidierung: Sondersendung Variante C (#302 MERGED + Apply PASS); BAR-07 Anwender-Calc/Dispo (#303); Matrix-Ist n=422 PARTIAL 270 / BLOCKED 15; REP weiter aus; Phase 2 IN_PROGRESS |
| `1.9.4` | 2026-12-03 | Social-Repairer Hardening #299/#300; lokaler Social-Migration+Apply + SWF/FP-Apply PASS; Matrix n=418 PARTIAL 266 / BLOCKED 23; S4+Stammdaten+BAR-07+special_broadcast offen; Phase 2 IN_PROGRESS |
| `1.9.3` | 2026-12-03 | PR #287 + #292 MERGED; Integrations-CI grün; lokaler Aktivierungsplan Social+SWF; Matrix n=391 unverändert; Applies/Migration STOP; S4 + BAR-07 + special_broadcast offen; Phase 2 IN_PROGRESS |
| `1.9.2` | 2026-12-03 | PR #287 MERGED (Social); WP-P2-06 integriert SocialMedia-Kind/Kompatibilität; 17 SWF-Zuordnungen erhalten; Matrix n=391 unverändert; Applies STOP; Phase 2 IN_PROGRESS |
| `1.9.1` | 2026-12-02 | Contest-Apply-Evidenz aus PR #285/#289 auf aktuellen Stand nachgezogen; Matrix-Rechenkette ohne Doppelzählung; Matrix-Ist PARTIAL 164 / n=391 unverändert; #285/#289 schließen; Phase 2 IN_PROGRESS |
| `1.9.0` | 2026-12-02 | main (Barter/`1.9.0`, Matrix n=391) in WP-P2-06 integriert; 17 SWF-Zuordnungen unverworfen; `special_broadcast` PO-DETAIL-OPEN; kein Apply/Merge ohne PO-GO |
| `1.9.0` | 2026-12-02 | main (PR #296 / Barter Closure) in Draft-PR #287 integriert; Masterplan/`1.9.0` und Matrix n=391 geschützt; Social-Implementierung unverworfen; kein Apply/Merge/ACCEPTED |
| `1.9.0` | 2026-12-02 | PR #294 MERGED; Barter Apply lokal PASS; Matrix PARTIAL 164 / UNKNOWN 0 / n=391; BAR-07 teilweise; Phase 2 IN_PROGRESS; nächster Schritt Social/SWF |
| `1.9.0` | 2026-12-02 | WP-P2-06: P2-PO-05 konkretisiert (17 SWF-Zuordnungen); Repairer/Bootstrap/Tests; Dry-Run `dispo_mat_core` PASS; kein Apply; `special_broadcast` PO-DETAIL-OPEN; Matrix-Ist unverändert bis Apply; Phase 2 IN_PROGRESS |
| `1.8.3` | 2026-12-02 | BAR-04 Variante A verbindlich; BAR-07 teilweise dokumentiert; Closure/Apply-Pfad #294; Phase 2 IN_PROGRESS |
| `1.8.2` | 2026-12-02 | WP-P2-05: BAR-01…07 dokumentiert; BAR-04 OPEN mit Varianten A/B/C (Empfehlung A); Dry-Run erneut PASS; isolierte Barter-Tests; kein Apply; Matrix-Ist unverändert; Phase 2 IN_PROGRESS |
| `1.8.0` | 2026-12-02 | PR #286 MERGED; Off-Air Apply lokal PASS; Matrix nach Contest+Off-Air PARTIAL 148 / BLOCKED 137 / n=383; Barter-Apply weiter OPEN; Social/SWF PO-Detail offen; Phase 2 IN_PROGRESS; Phase-4 Gates erhalten |
| `1.8.2` | 2026-12-02 | WP-P2-03 Draft-PR #287: CI `ci`/`mysql`/`e2e-spt008` grün @ `83222aa` (Run `46928209706`); Phase 2 `IN_PROGRESS`; kein Apply/Merge/ACCEPTED |
| `1.8.1` | 2026-12-02 | WP-P2-03 Draft-PR #287: Social Wizard/Persistenz/Dispo/MDT/E2E; Config-Dry-Run; Merge main (#286/#288); Phase 2 `IN_PROGRESS`; kein Apply/Merge/ACCEPTED |
| `1.7.0` | 2026-12-02 | P2-PO-01…05; Contest Apply lokal PASS; Spot-Festpreis = Settlement bestätigt; Events/Barter Repairer IMPLEMENTED (Dry-Run); Social/SWF Vorlagen; Matrix 52× NA; nächster Schritt = gebündelte PO-Fragen |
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
