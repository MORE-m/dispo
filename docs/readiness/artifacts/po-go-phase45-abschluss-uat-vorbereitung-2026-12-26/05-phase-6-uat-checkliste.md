# Phase 6 – Checkliste Mitarbeiter-UAT

**Stand:** 2026-12-26 · ausschließlich konzeptionell  
**Phase 4 ist ACCEPTED. Phase 5 ist nicht ACCEPTED. Phase 6 ist nicht freigegeben.**  
Noch keine Benutzer anlegen, keine Einladungen, keine Mitarbeitertests.

> **Historische Kennzeichnung 31.12.2026:** Abschnitt 1 und die Restpunkte K-23/27/28/48/50/51 beschreiben den Bestand vom 26.12.2026. Nach der Bereinigung vom 29.12.2026 und der UX-03-Abnahme gilt der aktuelle Testdatenstand in [`../po-phase5-final-2026-12-31/01-golive-readiness.md`](../po-phase5-final-2026-12-31/01-golive-readiness.md). Phase 6 bleibt nicht freigegeben.

Ausführung erst nach: Phase 5 ACCEPTED, Phase-6-GO, CRM-Stand bewertet, Testdatenentscheidung.

Rollenquelle: [`../../../workflows-und-berechtigungen.md`](../../../workflows-und-berechtigungen.md)

---

## 0. Eingangsvoraussetzungen

- [ ] Phase 5 durch den PO ACCEPTED
- [ ] Eigenes Phase-6-GO
- [x] Phase 4 ACCEPTED · CRM-Import 5 `VERIFIED` 26.12.2026 · 3500 Accounts
- [ ] Restbewegungen gemäß Bereinigungsliste entschieden
- [ ] Produktionspreise 2027 vollständig (PO-04)
- [ ] Staging weiter `APP_DEBUG=false`, robots/noindex, Mail zunächst `log`

---

## 1. Testdatenbereinigung

- [ ] Frisches Staging-Backup + Restore-Nachweis
- [ ] Dry-Run gegen [`04-restbewegungen-bereinigungsliste.md`](04-restbewegungen-bereinigungsliste.md)
- [ ] Geschützte Vorgänge K-23 / K-27 / K-28 bestätigt
- [ ] PO entscheidet K-48, K-50, K-51, `DA-2026-00028-03`
- [ ] Variante vollständig saubere UAT nur nach PO-Bestätigung, dass sämtliche Restvorgänge Testdaten sind
- [ ] Nummernkreise nicht zurücksetzen
- [ ] Stammdaten, CRM, Users, Preise unangetastet lassen
- [ ] Nachher-Inventar Calc/Dispo/Snapshots dokumentieren

---

## 2. Mail-Konfiguration

- [ ] Solange `MAIL_MAILER=log`: kein Live-Versand, UAT ohne echte Mitarbeiter-Mails möglich
- [ ] Falls später SMTP: zuerst Guard `allowlist` gemäß [`../../../betrieb/staging-mail-recipient-guard.md`](../../../betrieb/staging-mail-recipient-guard.md)
- [ ] Staging + Live-Mailer ohne gültige Allowlist bleibt fail-closed
- [ ] Rückfall: zuerst `MAIL_MAILER=log`

---

## 3. Benutzeranlage

- [ ] Namentliche Mitarbeiterliste mit Rolle und Extra-Rechten
- [ ] Je Person eigenes Konto, keine geteilten Admin-Logins
- [ ] Passwort-Erstvergabe / Reset-Weg festlegen
- [ ] Inaktive Konten nicht für UAT verwenden
- [ ] Admin-Bestand dokumentieren: derzeit 2 aktiv, 1 inaktiv
- [ ] Anlage erst nach Phase-6-GO

Mindestens vorsehen:

- [ ] Vertrieb
- [ ] Disposition
- [ ] Produktmanagement
- [ ] Geschäftsführung
- [ ] Administration

---

## 4. Rollen und Berechtigungen

- [ ] Vertrieb: Calc anlegen/bearbeiten, Dispoentwurf, keine operative Disposition
- [ ] Disposition: operativ nach Freigabe, keine Calc-Pflege
- [ ] Produktmanagement: Standardangebote; Kunden-Calc nur mit Extra-Recht
- [ ] Geschäftsführung: umfassend inkl. Freigabe
- [ ] Administration: Stammdaten, Benutzer, CRM-Import, Force-Complete
- [ ] Server blockiert unerlaubte Aktionen, nicht nur die UI

---

## 5. Vier-Augen-Freigaben

- [ ] Ersteller kann den eigenen Auftrag nicht freigeben
- [ ] Andere berechtigte Person kann regulär freigeben
- [ ] Sonderfreigabe nur Admin/GF bzw. `can_special_approve`
- [ ] Vertrieb ohne Extra-Recht kann Sonderfälle nicht selbst freigeben
- [ ] Ablehnung und Revision bleiben historisch

---

## 6. Testkunden und Testszenarien

- [ ] PO benennt UAT-Testkunden, keine ungeprüften CRM-Massenänderungen während der UAT
- [ ] Szenario Spot Classic Average inkl. Produktion regulär
- [ ] Szenario Produktion Menge 0, Sonstiges, Override mit Begründung/Sonderfreigabe
- [ ] Szenario OA-TKP inkl. Targeting und Unter-Mindest-TKP
- [ ] Szenario Social inkl. Booster
- [ ] Szenario gemischte Kalkulation Radio/OA/Social, Save/Reopen, Calc→Dispo, Teilübernahme
- [ ] Szenario positionsbezogene Zeiträume, Auto-Gesamtzeitraum, begründete Ausnahme
- [ ] Szenario Rechnungsempfänger-Pflicht und Rechnung per Ende inkl. manueller Anpassung
- [ ] Szenario Revision und historischer Snapshot nach Stammdatenänderung
- [ ] Szenario Rückfrage, Kundenbestätigung, Abschluss, Storno

Keine erfundenen Preise. Fehlende Preise bleiben fail-closed.

---

## 7. Testleitfaden für Mitarbeiter

- [ ] Kurzer Leitfaden je Rolle: Login, eigener Startpunkt, erlaubte Aktionen
- [ ] Testdaten nur mit UAT-Marker in Kampagne oder Kundenfreitext
- [ ] Keine Stammdatenänderung durch Fachrollen
- [ ] Abweichung sofort als Finding, nicht stiller Workaround
- [ ] Nach Speichern ohne Reload weiterarbeiten und Anzeige prüfen

### UI-STALE-01 – Beobachtungspunkt

Bekanntes, nicht reproduziertes Finding. Kein künstlicher Fix.

Mitarbeiter notieren, jeweils ohne Reload:

- [ ] Anzeige nach Positionsänderung
- [ ] Anzeige nach Speicherung
- [ ] Positionswechsel
- [ ] Preview-Aktualisierung
- [ ] Ob Beträge, Zeitraum und Zusammenfassung zum gespeicherten Stand passen

Wenn Reload den Stand korrigiert und kein Rechenfehler bleibt: Finding bleibt OPEN, nicht automatisch UAT-Fail.

---

## 8. Zentraler Fehler- und Feedbackprozess

- [ ] Ein Kanal für Findings, z. B. Ticketliste mit ID, Rolle, Vorgang, Schritt, Ist/Soll, Screenshot
- [ ] Schwere: Blocker / Fachfehler / UI / Frage
- [ ] Tägliche Sichtung durch PO oder benannte Stelle
- [ ] Keine Parallel-Fixes ohne Einordnung
- [ ] Testdaten-IDs im Finding nennen

---

## 9. Abnahmekriterien Phase 7 / UAT

- [ ] Alle vorgesehenen Rollen haben die Pflicht-Szenarien ausgeführt
- [ ] Vier-Augen und Sonderfreigabe mit echten Mitarbeiterkonten belegt
- [ ] Keine offenen Blocker oder jeder Blocker ist vom PO akzeptiert
- [ ] UI-STALE-01-Beobachtungen ausgewertet
- [ ] Keine Übernahme der UAT-Bewegungsdaten nach Produktion

---

## 10. Rückfall und Eskalation

- [ ] Staging-Backup vor Benutzeranlage und vor UAT-Start
- [ ] Bei Datenfehler: Stopp, Backup-Zeitpunkt, Restore nur mit GO
- [ ] Bei Mailfehler: `MAIL_MAILER=log`
- [ ] Bei Rechtefehler: Konto deaktivieren, Finding, keine Rechteaufweichung
- [ ] Eskalation: Tester → UAT-Leitung → PO
- [ ] Produktion bleibt unberührt

---

## 11. STOP bis Phase-6-GO

Keine Benutzeranlage. Keine Einladungen. Keine Mitarbeitertests. Keine Testdatenlöschung. Phase 6 nicht freigeben.
