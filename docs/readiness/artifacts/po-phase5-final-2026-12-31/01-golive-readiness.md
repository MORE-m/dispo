# Go-live-Readiness – Stand 31.12.2026

**Auftrag:** PO-PHASE5-FINAL · WP-03  
**Methode:** vorhandene Nachweise; keine Wiederholung bestandener Tests; kein Staging-Zugriff in diesem Schritt  
**Phase 5:** `IN_PROGRESS` · **nicht** ACCEPTED  
**Phase 6:** **nicht** freigegeben  
**Release:** `578d6bbc` · Migrationen **93**

Führende Freigabevorlage: [`../po-go-dispo-ux-02-final-2026-12-22/01-phase5-freigabevorlage.md`](../po-go-dispo-ux-02-final-2026-12-22/01-phase5-freigabevorlage.md)

---

## 1. Welche Punkte sind tatsächlich noch offen?

### Phase 5 / unmittelbare PO-Gates

| Punkt | Stand |
|---|---|
| Formale PO-Abnahme Phase 5 | offen |
| GLB-14 fachliche Abnahme Staffel 2027 | Staffel aktiv, Abnahme offen |
| Live-Login mit Verkäuferkonto | offen; Staging ohne Sales-Konto |
| Dokumentations-PR dieses Abschlusses | Merge erst nach gesondertem PO-GO |

### Vor Mitarbeiter-UAT, nach Phase-5-Entscheidung

| Punkt | Stand |
|---|---|
| Testdatenbereinigung | Phase-5-Bewegungen belassen |
| PO-04 Preisbestätigung 2027 | Spot/OA-Werbung und 8 Spotproduktionslisten vorhanden; optionale OA-/Podcast-/Event-Listen fehlen |
| Phase-6-Vorbereitung | Checkliste 26.12. konzeptionell; Benutzer, Mail, Katalog, Feedbackprozess offen |
| Mitarbeiterkonten und Rollen | nicht angelegt |

### Später, nicht Phase-5-schließend

| Punkt | Stand |
|---|---|
| Mitarbeiter-UAT Phase 7 | nicht gestartet |
| Produktionsvorbereitung Phase 8 | GLB-09 offen |
| Expliziter Go-live Phase 9 | kein PO-GO |
| Produktion-CRM | eigener Schritt nach Staging-Import 5 |
| Inkrementeller MDT-Apply | weiter STOP, für die Erstbefüllung durch Clone ersetzt |
| UI-STALE-01 | OPEN, nicht UAT-blockierend |
| MariaDB-Bestandstests | Testdialekt, kein UX-03-Fehler |

Im Masterplan noch als „Staging-Transfer offen“ geführte Punkte GLB-03, GLB-05 und GLB-06 sind nach Phase-4-Cutover und Phase-4-ACCEPTED historisch. GLB-11 und GLB-12 betreffen den Initial-Clone vom 12.12.2026 und sind für die aktuelle Staging-Befüllung nicht mehr operativ offen.

---

## 2. Welche Entscheidungen muss der PO treffen?

1. Phase 5 ACCEPTED oder weiter `IN_PROGRESS`.
2. Staffel 2027 `112 / 108 / 100 / 95` fachlich abnehmen oder korrigieren. GLB-14 schließt nicht durch Dokumentation.
3. Ob fehlende optionale Produktionslisten 2027 für OA, Podcast und Event-Kombis vor UAT geliefert werden oder Individualpreis genügt.
4. Welche Staging-Bewegungen vor UAT gelöscht und welche als Nachweis behalten werden.
5. UI-STALE-01 als nicht UAT-blockierend belassen.
6. Ob und wann Phase 6 vorbereitet wird, einschließlich Sales-Konto für die Verkäufer-Rollenprüfung.
7. Merge des Docs-only-PR erst nach gesondertem PO-GO.

---

## 3. Was ist vor Mitarbeiter-UAT zwingend?

Technisch bzw. operativ zwingend, jeweils mit eigenem GO:

- Phase 5 durch den PO ACCEPTED
- GLB-14 durch fachliche PO-Abnahme der Staffel 2027 geschlossen oder bewusst neu bewertet
- PO-04-Bestätigung der Preise 2027 für den vorgesehenen Buchungsumfang
- Kontrollierte Testdatenbereinigung oder ausdrückliches Behalten einzelner Nachweise
- Phase-6-GO
- Benutzerkonten und Rollen, einschließlich Live-Login mit Verkäuferkonto
- Mail-Sicherheit: weiter `MAIL_MAILER=log` oder Guard `allowlist`
- UAT-Testkatalog und Feedbackprozess

Nicht zwingend vor UAT:

- Produktionsdeployment
- MDT-Apply
- Schließen von UI-STALE-01
- Beheben der MariaDB-Bestandstests
- lokale Anlage der Staffel 2027 auf `dispo_mat_core`

---

## 4. Was kann erst während oder nach der Mitarbeiter-UAT erfolgen?

- Durchführung der Mitarbeiter-UAT selbst
- Fehlerbehebung aus UAT-Befunden
- Beobachtung von UI-STALE-01 im Mitarbeiteralltag
- Vier-Augen- und Rollenläufe mit echten Mitarbeiterkonten über den einmaligen Verkäufer-Login-Nachweis hinaus
- Übernahme keiner UAT-Bewegungsdaten nach Produktion
- Produktionsvorbereitung Phase 8
- Go-live Phase 9

---

## 5. Welche Produktions- und Werbepreise 2027 fehlen noch?

Keine Preise wurden in diesem Auftrag ergänzt oder geschätzt.

### Vorhanden laut Nachweis

| Familie | Stand 2027 |
|---|---|
| Spot-Werbepreislisten Inventare 1, 2, 3, 4, 5, 6, 9, 10 | aktiv |
| Sparse-Spotzellen | bewusst nicht buchbar, 75 Stunden je Jahr |
| Spotproduktion Inventare 1–6, 9, 10 | 8/8 aktiv: Kombi/Kombi+/Radio Hamburg 600; übrige 400; nicht rabatt-/AE-fähig |
| OA-TKP 2027 | nach S7-PO-04 Option 1 Liste 7 active, 6 Paare |
| Social | keine Standardlisten; Individualpreise fachlich vorgesehen |
| Events / Free Position | individueller Positionspreis |
| Barter | reguläre Spotkalkulation der jeweiligen Inventare |

### Fehlend oder optional

| Medium / Inventar | Preisjahr | Preisposition | Einordnung |
|---|---|---|---|
| MORE-Kombi Online Audio | 2027 | Produktionsliste `spot_production` | fehlt; PRO-02 optional; Individualpreis auf Staging nachgewiesen |
| MORE-Kombi Podcast | 2027 | Produktionsliste `spot_production` | fehlt; PRO-02 optional; Individualpreis auf Staging nachgewiesen |
| MORE-Kombi Events Radio Hamburg | 2027 | Produktionsliste | fehlt; PRO-02 optional; Individualpreis auf Staging nachgewiesen |
| MORE-Kombi Events 80er 90er OLDIE ANTENNE Hamburg | 2027 | Produktionsliste | fehlt; PRO-02 optional |
| MORE-Kombi Events CARAVAN.fm | 2027 | Produktionsliste | fehlt; PRO-02 optional |
| MORE-Kombi Events ROCK ANTENNE Hamburg | 2027 | Produktionsliste | fehlt; PRO-02 optional |
| Social-Standardpreislisten | 2027 | Leistungspreise | bewusst keine Standardlisten |
| Podcast Native-Ad / Events | 2027 | eigener Werbelistenpreis | Free Position, kein Listenpreis |

PO-04 verlangt vollständige Preise für den vorgesehenen Buchungsumfang. Der PO muss bestätigen, ob die optionalen Produktionslisten vor UAT geliefert werden.

---

## 6. Welche Testdaten müssen vor Mitarbeiter-UAT bereinigt werden?

Keine Löschung in diesem Auftrag.

Aktueller Bestand laut 31.12.-Nachweisen:

| Vorgang | Hinweis |
|---|---|
| `K-2026-00054` | Staffel-2027-WP-01-Nachweis, N/N 15.792,00 |
| `K-2026-00055` | N/N 15.964,75 |
| Restore-Dispos **4** | vor UX-03-Deploy vorhanden; Einzelnummern im 31.12.-Bericht nicht wiederholt |
| `K-2026-00056` | UX-03-Abnahme 2027, N/N 14.032,00 |
| `K-2026-00057` | Standardangebot-Übernahme |
| `K-2026-00058` | OA 2027, N/N 5.850,00 |
| `SA-2026-00001` | veröffentlichtes Standardangebot mit Produktion |
| `DA-2026-00056-01` | Dispoübernahme inkl. S-Zeilen `price_year=2027` |
| `UX-03-ACC-SA-Kunde` | vorläufiger CRM-Datensatz; CRM 3502 |

Zusätzlich Users **4**. Kein Sales-Konto.

Empfehlung: vor Mitarbeiter-UAT den gesamten Bewegungsbestand als Testdaten behandeln, sofern der PO einzelne Nachweise nicht ausdrücklich behält. CRM-Import-5-Bestand, Stammdaten, Preise, Staffeln und Benutzer bleiben geschützt. Nummernkreis nicht zurücksetzen. Vorläufigen CRM-Satz `UX-03-ACC-SA-Kunde` gesondert entscheiden, weil er Stammdaten berührt.

Die Liste vom 26.12.2026 ist historisch. K-23/27/28/48/50/51 und `DA-2026-00028-03` sind nicht mehr der aktuelle Bestand.

---

## 7. STOP

Kein Staging-Redeploy. Keine Datenbankänderung. Keine Testdatenlöschung. Keine Staffeländerung. GLB-14 bleibt offen. Phase 5 bleibt ohne PO-Entscheidung `IN_PROGRESS`. Phase 6 bleibt gesperrt.
