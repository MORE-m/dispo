# Restbewegungen Staging – Bereinigungsliste für Phase 6

**Stand:** 2026-12-26 · nach AT-11-Nachweis und markierter Bereinigung  
**Keine Löschung bestehender Restbewegungen. Kein Zurücksetzen von Nummernkreisen.**  
**Calc-Sequenz `last_seq=52` bleibt.**

> **Historische Kennzeichnung 31.12.2026:** Diese Liste beschreibt den Staging-Bestand vom 26.12.2026. Am 29.12.2026 wurden die damaligen Kalkulationen und Dispoaufträge nach PO-SPOT-INDEX-1 als Testdaten bereinigt. Der aktuelle Bewegungsbestand nach UX-03 steht in [`../po-phase5-final-2026-12-31/01-golive-readiness.md`](../po-phase5-final-2026-12-31/01-golive-readiness.md) und in der einzigen Phase-5-Freigabevorlage. Keine Löschung in diesem Dokumentationsschritt.

Aktuell: Calc **6** · Dispo **10** · Konfigurationssnapshots **53**.

---

## 1. Geschützte Vorgänge

Nicht in die Bereinigung aufnehmen, bis der PO etwas anderes entscheidet.

| Kalkulation | Status | N/N | Dispos | Inhalt | Snapshots |
|---|---|---|---|---|---|
| `K-2026-00023` | draft | 5.000,00 | `DA-2026-00023-01` draft | MORE-Kombi Events Radio Hamburg / Off-Air | Calc 85/86 · Dispo 87 |
| `K-2026-00027` | draft | 14.400,00 | `DA-2026-00027-01` · `DA-2026-00027-02` draft | Radio Hamburg / Werbespot, Liste 20 | Calc 101/102 · Dispos 103 / 105 |
| `K-2026-00028` | draft | 400,00 | `DA-2026-00028-01` · `DA-2026-00028-02` · **`DA-2026-00028-03`** draft | Radio Hamburg / Online Instagram (Influencer) | Calc 107/108 · Dispos 109 / 111 · Rest-Dispo `-03` Snapshot 163 vom 22.12. |

`DA-2026-00028-03` bleibt gesondert: Rest-Dispo aus geschütztem K-28. PO entscheidet behalten oder später gezielt bereinigen. K-28 selbst bleibt geschützt.

Historische Snapshots dieser Vorgänge erhalten.

---

## 2. Vorgeschlagene Bereinigung vor Mitarbeiter-UAT

Behandlung erst nach Backup, Dry-Run und eigenem Phase-6-GO.

| Kalkulation | Dispo | Status | N/N | Testdaten / Abhängigkeiten | Vorschlag |
|---|---|---|---|---|---|
| `K-2026-00048` | `DA-2026-00048-01` | beide draft | 2.655,00 | ROCK ANTENNE Hamburg / Werbespot · ohne FINALPROD-Marker | vor UAT löschen oder bewusst als PO-Bewegung behalten |
| `K-2026-00050` | `DA-2026-00050-01` · `DA-2026-00050-02` | alle draft | 6.270,00 | MORE Hamburg-Kombi / Werbespot · zweiter Dispo eigener Zeitraum | vor UAT löschen oder bewusst behalten |
| `K-2026-00051` | `DA-2026-00051-01` | Calc draft · Dispo `at_disposition` | 19.943,28 | MORE Hamburg-Kombi / Werbespot · reguläre Freigabe · Rechnungsempfänger Agentur · Zeitraum 08.–19.02.2027 · ohne AT11-Marker | nicht automatisch als Testdatum führen; PO bestätigt PO-Bewegung oder Testdatum |

Zugehörige Uploads der älteren Restvorgänge: 0. Provisional CRM: 0.

Abhängigkeiten bei späterer Löschung: Positionen, Dispo-Positionen, Produktionszeilen, Freigabeanträge, Statusereignisse, zugehörige Snapshots, Feldwerte. Audit-Historie nicht löschen. Stammdaten, CRM, Users, Preise unangetastet lassen.

---

## 3. Variante vollständig saubere Mitarbeiter-UAT

Nur wenn der PO **sämtliche** vorhandenen Kalkulationen und Dispoaufträge einschließlich K-23/27/28 und K-51 als Testdaten bestätigt.

Dann, und erst nach eigenem Phase-6-GO:

1. Frisches Staging-Backup und Restore-Probe.
2. Dry-Run der vollständigen Bewegungsbereinigung.
3. Löschen aller Kalkulationen und Dispoaufträge samt Positionen, Produktionszeilen, Freigaben, Statusereignissen, Uploads, Feldwerten und bewegungsbezogenen Snapshots.
4. CRM, Inventare, Preislisten, Produktionspreise, Logos, Influencer, Social, Booster, Policies und Benutzer erhalten.
5. Nummernkreise **nicht** zurücksetzen. Nächste Nummer folgt `last_seq`.
6. Audit-Historie erhalten, soweit sie den Bestandsschutz belegt.
7. Nachher-Inventar: Calc 0 / Dispo 0 / CRM 3500 / Users unverändert.

Ohne diese ausdrückliche PO-Bestätigung bleibt Abschnitt 1 geschützt. Keine Löschung in diesem Auftrag.

---

## 4. Bereits entfernte Phase-5-Testdaten

Nicht mehr im Live-Bestand, nur Nachweis:

- FINALPROD-Läufe inkl. gemischter Hotfix-Vorgang `K-2026-00049` / `DA-2026-00049-01`
- PRO-005-Läufe `K-2026-00044`…`00047` und zugehörige Dispos
- 7 provisional CRM-Konten `FINALPROD-20261225*`

AT-11-Zusatznachweis `K-2026-00052` / `DA-2026-00052-01` lag nur auf der lokalen Restore-Kopie. Der finale Live-Nachweis mit demselben Nummernpaar und Marker `AT11-REOPEN-20261226` wurde nach dem Nachweis gezielt entfernt, einschließlich provisional CRM 3521.

Nummernkreis wurde nicht zurückgesetzt. Deshalb folgen 48, 50, 51 und 52 nach den gelöschten Vorgängen.

---

## 5. STOP

Keine Löschung bestehender Restbewegungen. Keine Nummernkreis-Korrektur. Phase-6-Bereinigung nur mit eigenem GO.
