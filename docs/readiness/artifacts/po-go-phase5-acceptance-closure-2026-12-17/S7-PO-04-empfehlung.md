# S7-PO-04 – OA-TKP-Aktivierungswiderspruch (schreibfrei, 2026-12-17)

## Betroffene Preislisten

| ID | Jahr | Version | Status Staging | Items |
|----|------|---------|----------------|------:|
| 4 | 2026 | 2026.1 | **active** | 41 |
| 5 | 2027 | 2027.1 | **active** | 41 |

## SoT der Aktivierungsprüfung

`OaTkpActiveMediumInventoryPairs` = aktive `inventory_medium_rules` der OA-Kernmedien.
Aktuell **6** erforderliche Paare (alle vorhanden in beiden Listen):

- `inv_more_kombi_online_audio` × pre_stream / in_stream / pre_stream_influencer / in_stream_influencer / midroll_music_environment
- `inv_more_kombi_podcast` × in_stream

## Paare außerhalb der aktiven Kombinationen

Pro aktiver Liste **~35 Extra-Items** auf Inventaren ohne aktive OA-`inventory_medium_rule`
(u. a. Radio Hamburg, ROCK ANTENNE, CARAVAN, ffn, Bollerwagen, Hamburg-Kombi/+).

Diese Extra-Paare lösen bei `assertActivatable` den Fehler
„Medium×Inventar … ist keine aktive OA-Zuordnung“ aus → MDT-Preisstatus-Apply **fail-closed**.

## Auswirkungen

| Bereich | Wirkung |
|---------|---------|
| Bestehende Kalkulationen | Unberührt; Listen sind bereits `active` (Clone/D-03). Calculator nutzt Listen-TKP. |
| Zukünftige Aktivierungen / MDT-Status-Apply | Blockiert, solange Extra-Items oder fehlende Required-Paare existieren. |
| Operativer OA-Browserfluss | Funktionsfähig auf MORE-Kombi Online Audio (Referenz 56+25→81 nachgewiesen). |
| D-03 | Bleibt gültig: Status 1:1 ohne Guard-Behebung; keine neue Entscheidung nötig. |

## Lösungsempfehlung (ohne operative Änderung in diesem Auftrag)

1. **Bevorzugt:** OA-TKP-Items auf die **6 aktiven Medium×Inventar-Paare** beschneiden (Extra-Items archivieren/entfernen in eigener Revision), dann MDT-Activate erneut.
2. **Nur wenn fachlich gewollt:** Fehlende `inventory_medium_rules` für weitere Inventare aktivieren und Required-Set bewusst erweitern – dann Items behalten.
3. **Nicht:** Guards abschwächen, Items löschen ohne GO, zusätzliche OA-Kombinationen eigenmächtig aktivieren.

Empfehlung: Option 1 als kleinster MDT-tauglicher Fix-PR nach PO-GO; bis dahin S7-PO-04 **OPEN**, Calculator-Nutzung der bestehenden active-Listen erlaubt.
