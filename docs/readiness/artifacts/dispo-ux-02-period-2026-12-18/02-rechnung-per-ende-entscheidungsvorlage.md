# DISPO-UX-04 – Rechnung per Ende (Entscheidungsvorlage)

**Stand:** 2026-12-18 · Branch `feat/dispo-ux-02-period`  
**Keine neue automatische Abrechnungsregel aktiviert.**

## Ist-Funktion (verifiziert im Code)

| Aspekt | Ist |
|---|---|
| Speicherung | `dispo_order_positions.invoice_end_months` (Array Monatsnummern 1–12) |
| UI | `DispoOrderInvoiceEndMonths` je Position, sichtbar im Positionsblock |
| Rollen/Status | `canUpdateInvoiceEndMonths` + Statusvertrag CompletionReadiness |
| Pflicht | Abschlussvalidierung über `invoice_end_period_state` (`open`/`concrete`/`invalid`) |
| Auto-Ableitung | **keine** – nur manuelle Auswahl |
| Jahresübergreifend | Speicherung nur Monatsnummern **ohne Jahr** → Mehrdeutigkeit bei Flights über Jahreswechsel |

## Entscheidungsvarianten (ohne Aktivierung)

| Variante | Beschreibung | Mehr-Monats-Flight | Jahresübergreifend |
|---|---|---|---|
| **A** | Vorschlag letzter Monat des Flights | 1 Monat | Jahr fehlt in Speicherung |
| **B** | Vorschlag alle betroffenen Monate | mehrere Monate | Jahr fehlt; Jan–Dez unklar über Jahre |
| **C** | Nur manuell (Ist) | manuell | manuell; Speicherung unverändert mehrdeutig |
| **D** | Admin-Default je Inventar/WM + Abweichung | konfigurierbar | braucht ggf. Jahr-Monat-Struktur |

## Empfehlung

Kurzfristig **C beibehalten** (bestehende manuelle Funktion), UX sichtbar halten (bereits umgesetzt).  
Vor A/B/D: PO-Entscheidung, ob Speicherung um Jahr erweitert werden muss.

## Bewusst nicht gemacht

- Keine Auto-Vorschläge
- Keine Schema-Änderung der Monatsnummern
- Kein Staging-Deploy
