# Workflows und Berechtigungen

## Rollen

| Fähigkeit | Admin | Vertrieb | Disposition | Geschäftsführung | Produktmanagement |
|---|:---:|:---:|:---:|:---:|:---:|
| Alle Kundenkalkulationen und Aufträge sehen | ✓ | ✓ | ✓ | ✓ | nur mit Extra-Recht |
| Kalkulationen anlegen/bearbeiten | ✓ | ✓ | – | ✓ | nur mit Extra-Recht |
| Standardangebote sehen (veröffentlicht) | ✓ | ✓ | – | ✓ | ✓ |
| Standardangebote anlegen/bearbeiten/versionieren | ✓ | – | – | ✓ | ✓ |
| Standardangebote veröffentlichen/archivieren | ✓ | – | – | ✓ | ✓ |
| Aus Calc Vorschlags-Draft erzeugen (BL-P4-03b) | ✓ | ✓ | – | ✓ | – |
| Standardangebot in Kundenkalkulation übernehmen | ✓ | ✓ | – | ✓ | nur mit Extra-Recht |
| Dispoentwurf anlegen/bearbeiten | ✓ | ✓ | nein (operativ nach Freigabe) | ✓ | nein |
| Vier-Augen-Freigabe | ✓ | berechtigt, nie eigener Auftrag | – | ✓ | nein (Extra-Recht = nur Ansicht) |
| Kaufmännische Sonderfreigabe | ✓ | nur mit `can_special_approve` | – | ✓ | nein |
| Operative Disposition | optional | – | ✓ | ✓ | – |
| Stammdaten und Regeln administrieren | ✓ | – | – | ✓ | Preis-/Produkt-Snapshots für Standardangebote |
| Abschluss erzwingen (Force-Complete) | ✓ | – | – | – | – |
| Auswerten/exportieren | ✓ | ✓ | rollenbezogen | ✓ | rollenbezogen |

Berechtigungen werden serverseitig über Rollen und zusätzliche Nutzerrechte
geprüft. Geschäftsführung darf alle Vorgänge bearbeiten (`AUTH-003`). Admin und
Geschäftsführung behalten umfassende Rechte. Produktmanagement erhält die
Standardangebotsrechte aus `AUTH-006`, aber nicht automatisch Zugriff auf
Kundenkalkulationen oder Dispoaufträge (`AUTH-007`).

## Standardangebote

Status: Entwurf → veröffentlicht → archiviert. Nur veröffentlichte Versionen
sind für Vertrieb zur Übernahme sichtbar (`STD-002`, `STD-004`).

```mermaid
flowchart TD
    A[Entwurf Standardangebot] --> B[Veröffentlicht]
    B --> C[Vertrieb übernimmt]
    C --> D[Eigenständige Kundenkalkulation]
    D --> E[Dispoauftrag]
    B --> F[Archiviert]
    A --> F
    B -. nicht erlaubt .-> E
```

Übernahme erzeugt einen Snapshot. Änderungen fließen nicht zurück (`STD-005`).
Ein Dispoauftrag entsteht nur aus der Kundenkalkulation (`DSP-007`).

### Calc ↔ Dispo nach Create (`PO-CALC-DISPO-LIFECYCLE-1`, Option A)

- Die Kalkulation bleibt nach Dispo-Create bearbeitbar.
- Jeder Dispoauftrag behält den bei seiner Erstellung übernommenen Stand;
  spätere Calc-Änderungen synchronisieren ihn nicht (`DSP-003`).
- Ein neuer Dispoauftrag übernimmt den zuletzt gespeicherten Stand der
  ausgewählten Positionen (`DSP-002`; keine ungespeicherten Wizard-Drafts)
  und ersetzt oder storniert bestehende Aufträge nicht automatisch.
- Nach Ablehnung: bestehender Nachbesserungs-/Revisionspfad.
- UI-Hinweise: Create-Dialog, Dispo-Detail und Kalkulations-Wizard
  (`PO-CALC-DISPO-HINT-1`, inkl. Folgeslice Banner).

### Implementierter Slice BL-P4-03a / PO-BLP403A-1 (+ 03c / PO-BLP403C-1)

- Spot Classic Average; optional Hauptspot+Allonge (03c, Semantik 02c);
  optional N/N-Festpreis (03e, Semantik 02d).
  Calendar×normal (BL-P4-03g / A1; optional Hauptspot+Allonge in **03h**) wählbar;
  Calendar×Festpreis/Tandem weiter abgewiesen;
  sowie Budget-auf-Vorlage serverseitig abgewiesen.
- Published immutable; paralleler Draft erlaubt; Publish archiviert vorherige
  Published atomar (Lock + Konkurrenz über `lock_version`).
- Übernahme: Vertrieb/Admin/GF; Kunde Freitext Pflicht, Agentur optional
  (CRM-001 später). PM verwaltet Vorlagen ohne Calc-/Dispo-/Übernahme-Recht.
- Isolation: Frozen Materialization bei Publish (inkl. Komponenten); Adopt ohne
  `CalculationWriter::create()`-Live-Bindung; danach normale Calc-Änderung.

### Slice BL-P4-03b / PO-BLP403B-1 (`main`, PR #93)

- Aus zugänglicher Kundenkalkulation: Aktion „Als Standardangebot speichern“
  erzeugt **immer** einen neuen kundenlosen `SA-`-Draft (kein Auto-Publish, keine Sync).
- Vertrieb: nur Vorschlags-Draft; **kein** STD-009 (kein Edit/Publish/Listen-Manage).
  Propose folgt Calc-`view` (AUTH-002: Vertrieb sieht alle Calc).
- PM prüft/bearbeitet Draft ohne Zugang zur Quellkalkulation (`AUTH-007`).
- Prüfstufe zeigt nur betroffene Feldnamen; Quell-Freitexte werden nicht gespeichert.
- Bestätigung der Prüfung ist eigene Aktion vor Publish.
- Nur Average + optionale Komponenten; sonst Ablehnung mit Positionsangabe.
- Freeze zentral (`StandardOfferMaterializer`); Adopt-Hydrate über
  `FrozenCalculationPersistenceContract` (**BL-P4-03d**).

### Slice BL-P4-03d – Frozen Persistenzvertrag (`main`, PR #95)

- Technischer Folgeslice ohne neue Fachoberfläche; Post-Merge-CI `36398695877` grün.
- Freeze (`StandardOfferMaterializer`) und Hydrate (`FrozenCalculationPersistenceContract`)
  sind **zwei ausdrücklich gepflegte Seiten** desselben versionierten Vertrags –
  nicht eine automatisch synchrone Abbildung. Neue Methoden (Calendar/Tandem/…)
  werden **nicht** automatisch übernommen; sie brauchen Version oder
  Contract-Erweiterung plus Freeze-, Hydrate- und Testpflege (Festpreis Average
  in **BL-P4-03e**/v2; Tandem in **03f**/v3; Calendar×normal in **03g**/v4;
  Calendar×Hauptspot+Allonge als **v4-Vertragserweiterung** in **03h**).
- Adopt ohne Live-`CalculationWriter::create()`.
- Legacy ohne `materialization_version` bleibt übernehmbar; unbekannte Versionen
  und unvollständige Frozen-Daten scheitern ohne Teilanlage.
- ADR: `docs/entscheidungen/BL-P4-03d-frozen-persistenzvertrag.md`.

### Slice BL-P4-03g – Calendar in Vorlagen (PO-BLP403G-1)

- Calendar × Spot Classic × `normal` (A1); konkrete Termine (B1); Adopt Frozen-Parity (C1).
- Materialisierung **v4**; Legacy v1–v3 + Average-v4 lesbar.
- Adopt-Hinweis: gespeicherte Termine/Preise; neuer Zeitraum per Calc-Edit.
- Calendar×Festpreis/Tandem/Komponenten damals abgewiesen (Komponenten nachgezogen in 03h).
- Auf `main`: **PR #123** (`ff42723…`), Post-Merge-CI `37338293392` SUCCESS; **kein** Deploy.
- Dok: `docs/entscheidungen/PO-BLP403G-1-calendar-standardangebote.md`.

### Slice BL-P4-03h – Calendar × Hauptspot+Allonge (PO-BLP403H-1)

- Calendar × `normal` × optional Hauptspot+Allonge; Strategien laut Inventarregel.
- B1+C1 übernommen; explizite v4-Vertragserweiterung (kein v5).
- From-Calc Calendar+Komponenten; Mix Average+Calendar weiter abgewiesen.
- Calendar×Festpreis/Tandem, Budget, Abbinder weiter abgewiesen.
- Auf `main`: **PR #124** (`5f13499…`); historischer Post-Merge-Run `37421402438` FAILURE (`npm audit --omit=dev`); Dependency-Fix **PR #125** (`1a4e72c…`), Post-Merge-CI `37446149806` SUCCESS; **kein** Deploy.
- Dok: `docs/entscheidungen/PO-BLP403H-1-calendar-hauptspot-allonge.md`.

### Slice BL-P4-03i – Calendar × Festpreis (PO-BLP403I-1)

- A1 akzeptiert: Calendar × Festpreis, nur Einzelspot; 03h Calendar×`normal`×Allonge bleibt.
- B1+C1 übernommen; explizite v4-Vertragserweiterung (kein v5).
- From-Calc reine Calendar-Festpreis-Einzelspot-Quellen; Mix und Festpreis×Komponenten abgewiesen.
- Auf `main`: **PR #126** (`4a9dd4e…`), Post-Merge-CI `37483249060` SUCCESS; **kein** Deploy.
- Dok: `docs/entscheidungen/PO-BLP403I-1-calendar-festpreis.md`.

### Slice BL-P4-03j – Calendar × Festpreis × Hauptspot+Allonge (PO-BLP403J-1)

- A1 akzeptiert: Calendar × Festpreis × optional Hauptspot+Allonge; Strategien laut Inventarregel.
- B1+C1 übernommen; explizite v4-Vertragserweiterung (kein v5).
- From-Calc reine Calendar-Festpreis-Quellen inkl. Komponenten; Mix abgewiesen.
- Auf `main`: **PR #127** (`e44c1cf…`), Post-Merge-CI `37527679296` SUCCESS; **kein** Deploy.
- Dok: `docs/entscheidungen/PO-BLP403J-1-calendar-festpreis-hauptspot-allonge.md`.

### Slice BL-P4-03k – Calendar × Tandem/Tridem (PO-BLP403K-1)

- A1 akzeptiert: Calendar × Tandem und Tridem × normal und Festpreis; verbindlich `shared_total_length`.
- B1+C1 übernommen; explizite v4-Vertragserweiterung (kein v5).
- From-Calc reine Calendar-Profil-Quellen; Mix abgewiesen.
- Draft-PR; **kein** Merge/Deploy.
- Dok: `docs/entscheidungen/PO-BLP403K-1-calendar-tandem-tridem.md`.

### PO-PRE-UAT-UX-03 / PRO-04 – Produktion in Standardangeboten

Standardangebote dürfen Produktionsleistungen enthalten. Beim Anlegen aus einer Kalkulation, beim Speichern, Wiederöffnen und Übernehmen bleiben Produktionszeilen erhalten. Bei der Übernahme in eine neue Kalkulation werden vorhandene Listenpreise anhand des Preisjahres neu aufgelöst. Geänderte oder fehlende Preise werden angezeigt. Individuell vereinbarte Übernahmepreise müssen bestätigt oder bearbeitet werden. Es gibt keine stille Preisänderung, keine stille Teilübernahme ohne Produktion und keine unbemerkte Übernahme veralteter Sonderfreigaben. Freeze-Version 5 schreibt Produktionszeilen mit; ältere Freeze-Versionen bleiben hydratisierbar.

Verkäufer dürfen Produktionsleistungen auch ohne vorhandene Preisliste individuell bepreisen. Individuelle Preise ohne Liste sind serverseitig nicht rabatt- und nicht AE-fähig. Listenabweichungen behalten Begründung und Sonderfreigabe. Admin darf optionale Produktionspreislisten für geeignete Inventare einschließlich Online Audio, Podcast und Events anlegen. Bestehende operative Preise werden dadurch nicht automatisch erzeugt.

### Slice BL-P4-03e – Festpreis in Average-Vorlagen

- N/N-Festpreis (02d-Semantik) in Spot-Classic-Average-Standardangeboten.
- Materialisierung **v2**; Legacy v1 weiter übernehmbar.
- Calc→Draft, Vorlagen-Wizard, Preview, Publish-Freeze, Adopt-Hydrate, Weiterbearbeitung.
- Calendar/Tandem/Budget/Abbinder damals abgewiesen (Calendar nachgezogen in 03g).
- ADR: `docs/entscheidungen/BL-P4-03e-standardangebot-festpreis.md`.

## Vier-Augen-Prinzip

Der Ersteller eines Dispoauftrags darf den eigenen Auftrag niemals genehmigen
oder ablehnen (`AUTH-004`) – auch nicht als Admin oder Geschäftsführung.

### Implementierter Slice (September 2026)

Jeder Dispoauftrag benötigt vor Disposition eine Freigabe. Es gibt keinen
Übergang `Entwurf → Liegt bei Disposition`.

| Art | Genehmigen / Ablehnen |
|---|---|
| Regulär | anderer Vertrieb, Admin, Geschäftsführung |
| Sonderfreigabe | Admin, Geschäftsführung; Vertrieb nur mit `can_special_approve` (PO-AUTH-SPECIAL-APPROVE-1) |

Disposition und Produktmanagement entscheiden nicht (auch nicht mit
`can_view_dispo_orders` oder gesetztem Sonderflag). Der abgelehnte Dispoauftrag
bleibt als unveränderbarer, terminaler Snapshot erhalten. Der Ersteller kann die
zugrunde liegende Kalkulation nachbessern und daraus einen neuen, verknüpften
Dispoauftrag im Status Entwurf erzeugen.

Vergabe/Entzug von `can_special_approve`: ausschließlich Admin unter
`/administration/sonderfreigaben` (kein Self-Service; Zielrolle nur Vertrieb).

Freigabeart und Gründe werden beim Anlegen des Dispoauftrags aus der kanonischen
Sonderfreigabelogik als Snapshot gespeichert; spätere Änderungen an
Benutzergrenzen ändern sie nicht. Teilübernahmen bewerten nur den ausgewählten
Umfang; nicht zuordenbare Gründe führen sicherheitshalber zur Sonderfreigabe.

`AUTH-005` (zwei getrennte Freigabeereignisse in einem Bedienvorgang) ist in
diesem Slice **nicht** umgesetzt: Es gibt eine Entscheidung, deren
Rollenanforderung von `regular` vs. `special` abhängt.

## Auslöser einer Sonderfreigabe

Mindestens folgende Fälle lösen eine kaufmännische Sonderfreigabe aus:

- Positionsrabatt überschreitet persönliche Rabattgrenze,
- Auftragsrabatt überschreitet persönliche Rabattgrenze,
- effektiver (kombinierter) Rabatt überschreitet persönliche Rabattgrenze,
- OA-TKP: finaler TKP liegt unter effektivem Mindest-TKP
  (`basis + Σ Listenaufschläge` &lt; `Preislisten-Min + Σ Mindestaufschläge`;
  Gleichheit zulässig; FD-D4c-4b / Reason `oa_tkp_basis_below_minimum`),
- Online-Audio-Festpreis (noch nicht implementiert),
- überschreibender regulärer Produktionspreis: Listenpreis und vereinbarter Preis
  werden getrennt gespeichert; die Abweichung erfordert Begründung und
  kaufmännische Sonderfreigabe. Individuelle Preise ohne vorhandene
  Produktionspreisliste lösen allein wegen der fehlenden Liste keine
  Sonderfreigabe aus,
- weitere administrativ definierte Freigaberegel.

## Freigabereihenfolge (Slice)

```mermaid
flowchart TD
    A[Entwurf] --> B[Wartet auf Vertriebsfreigabe]
    B --> C[Liegt bei Disposition]
    B --> D[Freigabe abgelehnt]
    D --> E[Kalkulation nachbessern]
    E --> F[Neuer Entwurf verknüpft]
    F --> B
```

Während einer laufenden Freigabe ist der Auftrag schreibgeschützt. Rückzug einer
offenen Freigabe sowie Überschreiben desselben abgelehnten Snapshots sind in
diesem Slice nicht umgesetzt. Nachbesserung erzeugt immer einen neuen Auftrag.

## Freigabeinvalidierung

Folgende Änderungen setzen bereits erteilte betroffene Freigaben zurück:

- Preise, Rabatte, AE oder Festpreis,
- Kunde, Agentur oder Rechnungsempfänger,
- Positionen, Komponenten, Plattformen, Mengen oder Zusatzzeilen,
- Zeitraum und Rechnungseigenschaften,
- Pflichtfelder oder freigaberelevante dynamische Werte,
- Ersetzen oder Archivieren der Kundenbestätigung.

**Umgesetzt (PO-AT13-CC-1 / PR #106):** Archivieren der aktiven Kundenbestätigung
bei Status `at_disposition` setzt den Auftrag auf `draft` und erfordert den vollen
Freigabezyklus erneut. Replace nach Approve und andere Quellstatus sind
ausgeschlossen. Weitere Invalidierungsauslöser (Preis etc.) bleiben separater
offener Scope.

Kommentare sowie zusätzliche, nicht ersetzende Uploads invalidieren keine
Freigabe. Ursache, alte Freigaben und auslösende Person werden protokolliert.

## Statusmodell des Dispoauftrags

| Status | Verantwortlicher Übergang | Bedingungen / Wirkung |
|---|---|---|
| Entwurf | Vertrieb | frei bearbeitbar; noch nicht eingereicht |
| Wartet auf Vertriebsfreigabe | Vertrieb | Pflichtfelder und Kundenbestätigung vorhanden: Upload **oder** Ausnahme (UPL-001 A∨B; BL-P9-01a / BL-P8-02c) |
| Freigabe abgelehnt | Freigeber | Begründung Pflicht; Ersteller darf überarbeiten |
| Liegt bei Disposition | System nach Freigabe | vollständige erforderliche Freigaben |
| In Bearbeitung | Disposition / Admin / GF (BL-P8-02a) | bewusste Aktion; keine Automatik |
| Rückfrage Vertrieb | Disposition | Pflichtnotiz; adressiert relevante Vertriebsnutzer (**noch nicht in BL-P8-02a**) |
| Material fehlt | Disposition / Admin / GF (BL-P8-02a) | aktiv gesetzt, nicht automatisch |
| Material erhalten | Disposition / Admin / GF (BL-P8-02a) | aktiv gesetzt, nicht automatisch |
| Disponiert | Disposition / Admin / GF (BL-P8-02a) | fachliche/kaufmännische Daten gesperrt; Wiederöffnung mit Pflichtbegründung |
| Abgeschlossen | Disposition/Admin/GF (Abschluss); Reopen nur Admin/GF (BL-P8-02e) | Abschlussprüfungen oder Admin-Override; Wiederöffnung mit Pflichtbegründung |
| Storniert | Disposition / Admin / GF (PO-BLP802E-1) | Begründung Pflicht; auch nach Disponiert/Abgeschlossen; terminal |

V1 führt nur diesen Gesamtstatus und keine Positionsstatus (`STA-001`).

## Rückfrageprozess

1. Disposition setzt `Rückfrage Vertrieb` mit Pflichtnotiz.
2. Mediaberater, Ersteller, zweiter Freigeber und optional ein weiterer Vertriebsnutzer werden benachrichtigt.
3. Vertrieb antwortet mit Pflichtnotiz.
4. Vertrieb setzt aktiv auf `Liegt bei Disposition` zurück.
5. Frage, Antwort und Übergänge bleiben in Kommentar- und Statushistorie sichtbar.

## Sperren und Wiederöffnen

- Ab `Disponiert` sind fachliche und kaufmännische Daten gesperrt.
- Disposition, Admin oder Geschäftsführung dürfen mit Pflichtbegründung wieder öffnen
  (`disposed` → `in_progress`, BL-P8-02a).
- Kaufmännische Änderungen würden laut STA-003 die erforderlichen Freigaben erneut
  auslösen (**allgemeine Freigabeinvalidierung bleibt separater offener Scope**).
- Nach `Abgeschlossen` dürfen nur Admin oder Geschäftsführung / Management mit
  Pflichtbegründung wieder öffnen (`completed` → `in_progress`, BL-P8-02e /
  PO-BLP802E-1 / STA-004). Disposition/Sales/PM: nein.
- Completed-Reopen invalidiert oder löscht **keine** Freigaben und keine
  Completion-/Approval-/Confirmation-Historie.
- Storno (`→ cancelled`) ist für Disposition/Admin/Management mit Pflichtbegründung
  aus den erlaubten Quellstatusen möglich (inkl. nach Disponiert/Abgeschlossen;
  BL-P8-02e / STA-005 / AT-19). Sales und ProductManagement: nein.
- `cancelled` ist terminal: kein Reopen, kein erneutes Storno.

## Ist-Stand BL-P8-02e (PO-BLP802E-1)

Umgesetzt + manuell abgenommen (PR **#77**, Merge `5a8543dc…`; AT-19 / STA-004 /
STA-005 erfüllt): Completed-Reopen und Storno/Cancelled.

- Completed-Reopen: nur Admin/Management, `completed → in_progress`, Pflichtgrund,
  Audit `dispo_order.status_reopened`, `is_reopen=true`
- Storno: Disposition/Admin/Management; Quellen: `at_disposition`, `in_progress`,
  `sales_inquiry`, `material_missing`, `material_received`, `disposed`, `completed`
- Nicht aus: `draft`, `awaiting_sales_approval`, `approval_rejected`, `cancelled`
- Dedizierte Services/Endpoints: `DispoOrderCompletedReopenService` /
  `POST …/wieder-oeffnen`, `DispoOrderCancellationService` / `POST …/stornieren`
- Generischer Operational-Endpoint führt diese Kanten **nicht** aus
- AT-19 automatisiert testbar (Feature + Playwright Port **8039**)

Bewusst **nicht** in 02e: File-Upload (folgt BL-P9-01a), allgemeine Kommentare,
Notifications, Freigabeinvalidierung, Storno rückgängig.

## Ist-Stand BL-P9-01a (PO-BLP901A-1)

**ERLEDIGT** (PR **#80** MERGED `3ba505735…`; manuelle Abnahme SUCCESS;
Post-Merge CI `36152091905` SUCCESS): Upload-Fundament + Kundenbestätigung.

- Submit Draft → `awaiting_sales_approval`: **A∨B** – aktiver
  `customer_confirmation`-Upload **oder** Ausnahmeweg (Checkbox + Pflichtgrund)
- Upload-Rollen: Draft Sales/Admin/Management (wie Ausnahme); Disposition/PM NEIN
- Archiv: nur Admin (UPL-005 Kundenbestätigungs-Pfad); Download: Dispo-Leserecht (`view`)
- Zentrale Liste am Dispoauftrag (nur implementierte Kategorie produktiv)
- Approval-Snapshot friert Upload-Metadaten bzw. Ausnahme ein
- UPL-001 **ERFÜLLT**; UPL-005 CC-Pfad **ERFÜLLT**; UPL-006 **ERFÜLLT**;
  UPL-004 teilweise; UPL-007 folgt **BL-P9-01b**; `BL-P9-01` weiter teilweise

## Ist-Stand BL-P9-01b (PO-BLP901B-1)

**umgesetzt + manuell abgenommen** (PR **#82**, Feature-HEAD `0adacb3…`;
Port **8041** Smoke + echte MP3): feste Materialuploads + Audio.

- Generischer Endpoint `POST …/uploads` für Materialkategorien; `customer_confirmation`
  dort abgewiesen (Sonderpfad bleibt)
- Upload-Rollen: Sales, Disposition, Admin, Management; ProductManagement NEIN
- Status erlaubt: draft, at_disposition, in_progress, sales_inquiry,
  material_missing, material_received
- Status gesperrt: awaiting_sales_approval, approval_rejected, disposed,
  completed, cancelled
- Audio: MP3/WAV, mehrere Dateien, autorisierter Stream inkl. Range, kein
  Playback-Audit; Länge manuell; kein Motivname/Materialstatus/Positionsbezug
- Uploads ändern weder Freigabe noch Status
- Archiv: nur Admin; Download/Stream: Dispo-Leserecht
- UPL-007 **ERFÜLLT**; UPL-005 feste Kategorien **ERFÜLLT**; UPL-006 weiter;
  UPL-004 teilweise (Dyn-Feld-Dateien → BL-P9-01c); `BL-P9-01` weiter teilweise

## Ist-Stand BL-P9-01c (PO-BLP901C-1)

**ERLEDIGT** (PR **#86** MERGED `68cc875…`; manuell abgenommen; Post-Merge-CI
Run `36249359170` SUCCESS; Smoke Port **8042** bestanden). UPL-004 **ERFÜLLT**;
`BL-P9-01` **ERLEDIGT**. Historische Feature-/Smoke-HEADs: Merge-Quelle
`1afe904…`, Abnahme-CI `525faab…`, Smoke `114a233…`.

- Endpoint `POST …/uploads/dynamisches-feld`; Kategorie `dynamic_field`
- Nur optionale Datei-Felder `applies_to=dispo_order` (Header/Position im Snapshot)
- Upload-Rollen/-Status wie **BL-P9-01b**; ProductManagement NEIN
- Nutzer-Ersetzen historisiert Vorgänger (`reason=replace`); Admin-Archiv löscht
  aktive Feldreferenz (`value_json` leer)
- Kein `require_field` / keine Pflicht-UI für `file`; kein Kalkulations-Datei-Upload;
  keine Freigabeinvalidierung; Blockliste gilt auch mit Feld-Allowlist (inkl. PE-MIME)

## Ist-Stand BL-P8-02a (PO-BLP802A-1)

Umgesetzt + manuell abgenommen: bewusste operative Statusübergänge bis Disponiert
inkl. Wiederöffnung, Statushistorie, Rollen Disposition/Admin/GF.

## Ist-Stand BL-P8-02c (PO-BLP802C-1)

Vor Einreichen Draft → `awaiting_sales_approval` muss die Kundenbestätigung
über Ausnahmeweg **oder** Upload (BL-P9-01a) erfüllt sein. Ausnahme: Checkbox +
Pflichtgrund; kein Fake-Upload. Beim Submit wird der Zustand in
`dispo_order_approval_requests` eingefroren. Genehmigen (regular/special) erfordert
bei Ausnahme-Snapshot die explizite Mitfreigabe; Ablehnen nicht. Revision nach
Ablehnung erbt die Ausnahme nicht. UPL-001 über 9-01a **vollständig** (A∨B).
UPL-003 über SalesInquiry (BL-P8-02b).

## Ist-Stand BL-P8-02b (PO-BLP802B-1)

Umgesetzt: strukturierter Rückfrage-/Antwortprozess.

- Ask: Disposition/Admin/GF aus erlaubten operativen Status → `sales_inquiry`
  mit Pflichtnotiz `question`
- Answer: Sales/Admin/GF → aktiv `at_disposition` mit Pflichtnotiz `answer`
- Append-only `dispo_order_comments` (Typen `sales_inquiry` /
  `sales_inquiry_response`); Statuswechsel weiter über `dispo_order_status_events`
- Keine automatische Wiederherstellung des vorherigen Status
- Kein Empfänger-Picker

Bewusst **nicht** in 02b: allgemeine Kommentare (`CMT-001`), Notifications
(`NOT-001`/`NOT-002`), Uploads, Completed/Cancelled, Rechnung-per-Ende.

## Ist-Stand BL-P9-02a (PO-BLP902A-1)

Umgesetzt: allgemeine Kommentare auf dem bestehenden Kommunikationsfundament.

- Typ `general` in `dispo_order_comments`; Create `POST …/kommentare`
- Schreiben/Lesen: alle mit Dispo-View; Produktmanagement nur mit Extra-Recht
  `users.can_view_dispo_orders` (kein Kalkulationszugang)
- Erlaubt in allen 11 Statusen; kein Status-/Lock-Effekt; keine Freigabeinvalidierung
- Textlimit 2000 Zeichen; append-only (CMT-002); Audit `dispo_order.comment.created`
- Historie zeigt `general` zusammen mit Rückfrage/Antwort (CMT-003 unverändert)

Bewusst **nicht** in 02a: Notifications/Mail/Outbox (`NOT-001`/`NOT-002`),
Empfängerwahl, In-App-Fundament (BL-P1-05).

## Ist-Stand BL-P9-02b (PO-BLP902B-1)

**ERLEDIGT** (PR **#101** MERGED `889c93197…`; Post-Merge-CI Run `36547798359`
SUCCESS `ci`/`mysql`/`e2e-spt008`). Ask/Answer → persistierte Outbox (ohne SMTP-Worker).

- Ask-Empfänger: Mediaberater `dispo_orders.advisor_id` (Snapshot); Answer:
  Fragesteller `created_by_id` der Rückfrage; 1:1, kein Gruppen-Fallback;
  keine Selbstbenachrichtigung
- Suppress: fehlender/ungültiger Empfänger → Fachvorgang speichern, Audit
  `dispo_order.sales_inquiry.notification_suppressed` in `audit_events`
  (**ohne** Nutzer-UI)
- Outbox-DB-Write in Fach-TX; Write-Fail → Rollback; Versandfehler nach Commit
  rollen Fachstatus nicht (NOT-002 Versand folgt später)
- Payload NOT-001 ohne Frage-/Antworttexte; `source_id` = Comment-ID

Bewusst **nicht** in 02b: SMTP-Worker (→ **BL-P9-02c**), weitere Status-Mails, In-App,
Admin-Outbox-UI, Empfängerwahl, Freigabeinvalidierung, Audit-Anzeigefläche.

## Ist-Stand BL-P9-02c (PO-BLP902C-1)

**ERLEDIGT** (PR **#103** MERGED `5dabeefed9a2fb84b6aa373499ff64cc43f9edaf`;
Feature-HEAD `2f5be48e9a96c881ddcc79df43cbd598f32f15ee`; Feature-CI Run
`36602377339` SUCCESS; Post-Merge-CI Run `36609997929` SUCCESS
`ci`/`mysql`/`e2e-spt008`). SMTP-Zustellung nur für Ask/Answer-Outbox-Zeilen.

- Scheduler: `notification-outbox:dispatch-sales-inquiry` (Stuck-Recovery + Claim/Dispatch)
- Job: `DeliverSalesInquiryOutboxJob` (tries=3, backoff=30, timeout=45, unique)
- Nach 3 Fehlversuchen → `failed`; Stuck queued/sending nach 90s → pending
- Mail (`SalesInquiryOutboxMail`) nur NOT-001-Felder; keine Frage-/Antworttexte
- At-least-once akzeptiert; SMTP-Credentials nur Server-Env

Bewusst **nicht** in 02c: weitere Status-Mails, In-App, Admin-/Audit-UI,
Empfängerwahl, Freigabeinvalidierung.

## Ist-Stand BL-P9-02d (PO-APPROVAL-NOTIFY-1)

**ERLEDIGT auf `main` (PR #121).** Freigabe erteilt/abgelehnt → Outbox + SMTP über die
bestehende Delivery. Submit und Invalidierung senden **keine** Mail.

- Empfänger ausschließlich `submitted_by_id` des entschiedenen Zyklus; kein Fallback
- Regular und Special; Freigabeart nur im `event_label`
- Suppress: Self / nicht ladbarer Empfänger / ungültige Mail → Audit
  `dispo_order.approval.notification_suppressed` (ohne Nutzer-UI)
- Outbox-Write in Fach-TX; Write-Fail → Rollback der Entscheidung
- SMTP-Fail nach Commit: Entscheidung bleibt; Retry/Failed wie 02c
- Mail nur NOT-001; keine Ablehnungsbegründung, keine Sondergründe
- `source_id` = ApprovalRequest-ID; neuer Zyklus = eigene Ereignisidentität
- Ask/Answer unverändert; Job/Command-Signaturen unverändert
- At-least-once inkl. möglicher Doppelsendung wie 02c

Bewusst **nicht** in 02d: Submit-Mails, Invalidierungsmails, In-App, Admin-Outbox-UI,
Empfängerwahl, Permission-Änderung.

## Ist-Stand BL-P9-02e (PO-NOT002-ADMIN-1)

**IMPLEMENTIERT AUF DRAFT-PR** (`feat/po-not002-admin-1`); **nicht** auf `main`.
Lesende Admin-Sicht auf Outbox und unterdrückte Benachrichtigungen.

- Zugriff ausschließlich Rolle **Admin** (Gate `view-notification-outbox`);
  Management allein **nein**
- Outbox: Pagination 25, Sortierung `id` DESC, Default-Filter Status `failed`
- Sichtbare Events: Ask, Answer, Approved, Rejected; Kanal `email`
- Suppress-Tab aus beiden `notification_suppressed`-Audits; getrennt von SMTP-`failed`
- Fehlertexte serverseitig maskieren/kürzen vor Inertia; gespeicherte Daten unverändert
- Auftragslinks nur aus aufgelösten Comment-/ApprovalRequest-Quellen
- Rein lesend: keine Retry-/Resend-/Dispatch-/Mutationsaktionen

Bewusst **nicht** in 02e: Submit-/Invalidierungsmails, In-App, Empfängerwahl,
allgemeine Audit-Explorer-UI, Worker/Dispatch. `NOT-002` erst nach Merge auf `main`
als abgeschlossen führen.

## Online-Audio-TKP-Stammdaten (PO-CALC-TKP-1D4c-4d)

Administrations-Hub → **Online Audio** (nur Rolle Admin, Gate
`manage-oa-tkp-master-data`; Management/Vertrieb/Dispo/PM: kein Menüzugriff,
direkte Routes 403).

Unterbereiche:

1. **TKP-Preislisten** – Jahr/Revision wählen; Draft-Matrix (Werbeform × Inventar)
   mit Listen-/Mindest-TKP; Speichern; Vollständigkeit prüfen; Aktivieren mit
   Dry-Run und Bestätigung der Vorgänger-Archivierung; Historie/Audit.
   Active/Archived schreibgeschützt.
2. **Targetings** – Code/Name/Kategorie/Aufschläge revisionssicher anlegen;
   Preisanpassungen als neue Revision; Geo unter Kategorie `technisch`.
3. **Plattformen** – Anlegen/Bearbeiten/Aktivieren/Deaktivieren; keine Preise;
   kein Auto-Anlegen von Spotify/YouTube/Deezer.
4. **Plattform × Medium** (4j-2/3) – volle Matrix je Plattform und fünf
   OA-Kernmedien; Speichern ersetzt den gewünschten Aktivstatus (Soft-Deactivate,
   kein Hard-Delete); `revision_token` mit 409 bei paralleler Änderung.
   Wirkt nicht auf Kalkulation, Wizard oder Preise.

Schreiben von Preislisten, Targetings und Plattformen läuft über den
D4c-4c-Backend-Vertrag. Die Medienmatrix hat einen eigenen Admin-PUT und ändert
weder Preise noch die Registry. Registry `oa_tkp`/`tkp` bleibt `planned`.

## Abschlussbedingungen

Ein Abschluss ist nur zulässig, wenn:

- alle aktuell sichtbaren Pflichtfelder erfüllt sind,
- keine Rückfrage offen ist,
- Rechnung-per-Ende bei konkretem Zeitraum gepflegt ist,
- bei OA-TKP-Media-Positionen ein gültiger operativer Kampagnenzeitraum vorliegt
  (hart, nicht per Admin-`forceComplete` übersteuerbar; PO-CALC-TKP-1D3d-2b),
- Kundenbestätigung oder freigegebene Ausnahme vorliegt,
- alle erforderlichen Freigaben gültig sind.

**BL-P8-02d / PO-BLP802D-1 (+ D3d-2b):** Serverseitige Completion-Readiness prüft
genau diese **sechs** Punkte: `required_fields`, `open_sales_inquiry`,
`invoice_end_months`, `oa_operational_flight`, `customer_confirmation`,
`approvals`. Es gibt **kein** Material-/Upload-Completion-Gate
(PO-CALC-TKP-1D3d-3a). Übergang nur bewusst `disposed → completed`
(Disposition/Admin/GF). Admin darf die übrigen fehlgeschlagenen Checks mit
Pflichtbegründung übersteuern; der OA-Ops-Flight bleibt hart. Verletzte Prüfungen,
Benutzer und Zeitpunkt werden im Audit gespeichert (`STA-006`). Completed war in
02d terminal; Reopen/Storno folgen in **BL-P8-02e**.

## Dispositionsrechte

Disposition darf operative Felder, Materialstatus, Rechnung-per-Ende,
verbindlichen OA-Kampagnenzeitraum (operativ, PO-CALC-TKP-1D3d-2b) und Kommentare
bearbeiten. OA nutzt denselben auftragsbezogenen Materialworkflow wie Spot/SWF
(Uploads ändern den Status nicht automatisch; OA-Produktion ist optional und
nutzt denselben Zusatzzeilenpfad, PO-PRE-UAT-UX-03 Ergänzung). Kaufmännische Werte werden nicht durch die Disposition
korrigiert; hierfür ist eine Rückfrage an Vertrieb erforderlich.

## Benachrichtigungen

E-Mail und In-App werden mindestens ausgelöst bei:

- Freigabe angefordert, erteilt oder abgelehnt,
- Rückfrage und Antwort,
- Material fehlt oder erhalten,
- disponiert, abgeschlossen oder storniert.

**Ist BL-P9-02b/02c/02d:** Für Rückfrage, Antwort sowie Freigabe erteilt/abgelehnt
wird eine Outbox-Zeile (Kanal `email`, NOT-001-Payload) persistiert bzw. bei
fehlendem Empfänger unterdrückt und in `audit_events` protokolliert. SMTP-Versand
läuft über die DB-Queue. Submit, Invalidierung und übrige Status-Ereignisse folgen
späteren Slices. Ein E-Mail-Fehler nach Commit darf den fachlichen Statusübergang
nicht zurückrollen (`NOT-002` Versand); ein Outbox-DB-Write-Fehler in der Fach-TX
rollt mit. Die Admin-Fehleransicht ist in **BL-P9-02e / PO-NOT002-ADMIN-1** auf
Draft-PR umgesetzt und erst nach Merge auf `main` als abgeschlossen zu führen.
