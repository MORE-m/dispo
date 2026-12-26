# Restbewegungen Staging – Bereinigungsliste für Phase 6

**Stand:** 2026-12-26 · schreibfrei inventarisiert  
**Keine Löschung. Kein Zurücksetzen von Nummernkreisen.**  
**Calc-Sequenz `last_seq=50` bleibt.**

Nach dem Hotfix-Cleanup waren 4 Kalkulationen / 7 Dispos dokumentiert. Danach entstanden `K-2026-00050` und zwei Dispos. Aktuell: Calc **5** · Dispo **9** · Snapshots **49**.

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

PO-02: Testdaten. Behandlung erst nach Backup, Dry-Run und eigenem Phase-6-GO.

| Kalkulation | Dispo | Status | N/N | Testdaten / Abhängigkeiten | Vorschlag |
|---|---|---|---|---|---|
| `K-2026-00048` | `DA-2026-00048-01` | beide draft | 2.655,00 | ROCK ANTENNE Hamburg / Werbespot · Liste 21 · Snapshots 187–189 · Audit 4032/4033 · 26.12. 10:14 UTC · ohne FINALPROD-Marker | vor UAT löschen oder bewusst als PO-Bewegung behalten |
| `K-2026-00050` | `DA-2026-00050-01` · `DA-2026-00050-02` | alle draft | 6.270,00 | MORE Hamburg-Kombi / Werbespot · Liste 18 · Snapshots 199–204 · Audit 4037–4040 · nach Hotfix-Cleanup 26.12. 11:59–12:00 UTC · `lock_version=2` nach Bearbeitung · zweiter Dispo Zeitraum 26.–30.12.2026 | vor UAT löschen oder bewusst behalten |

Zugehörige Uploads: 0. Provisional CRM: 0.

Abhängigkeiten bei späterer Löschung nur dieser Vorgänge: Positionen, Dispo-Positionen, zugehörige Snapshots, Feldwerte. Audit-Historie nicht löschen. Stammdaten, CRM, Users, Preise unangetastet lassen.

---

## 3. Bereits entfernte Phase-5-Testdaten

Nicht mehr im Live-Bestand, nur Nachweis:

- FINALPROD-Läufe inkl. gemischter Hotfix-Vorgang `K-2026-00049` / `DA-2026-00049-01`
- PRO-005-Läufe `K-2026-00044`…`00047` und zugehörige Dispos
- 7 provisional CRM-Konten `FINALPROD-20261225*`

Nummernkreis wurde nicht zurückgesetzt. Deshalb folgen 48 und 50 nach den gelöschten 42–47 und 49.

---

## 4. STOP

Keine Löschung in diesem Auftrag. Keine Nummernkreis-Korrektur. Phase-6-Bereinigung nur mit eigenem GO.
