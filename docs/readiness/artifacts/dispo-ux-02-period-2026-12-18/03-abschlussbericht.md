# DISPO-UX-02 – Abschlussbericht (Review)

## Merge-Kontext Repository

| Item | SHA / Stand |
|---|---|
| #319 Logos + Migration-87 Preserve | `214c45b2` |
| #320 Final Closure Doku + Booster | `0cb07324` |
| UX-02 Basis | `0cb07324` |
| Worktree | `dispo-wt-dispo-ux-02-period` / `feat/dispo-ux-02-period` |

## Architektur Zeitraum

- Positionsbezogen: Flight / Planner / Ausnahme (`period_unknown_*`)
- Gesamt: Min/Max über beitragende Positionen (`DispoOrderCampaignPeriodDeriver`)
- Create: operativer Kopfzeitraum aus Ableitung gesät
- Submit: konkreter Zeitraum **oder** Ausnahme+Begründung (legacy `period_open` übergangsweise)

## UX

- Kampagne / Produkt/Titel bearbeitbar
- Zeitstempel im Kopf
- Rechnung per Ende sichtbar; Entscheidungsvorlage ohne Auto-Regel
- Positions-Summary + Ausnahme-UI
- CALC-UX-01: Ausnahme nicht vorausgewählt

## Offen bewusst

- Browser-/Screenshot-Nachweise nach CI im Review
- Inventarlogo am Dispo-Positions-Snapshot
- Phase-5 Openings (S7, UI-STALE, CRM, AT-09/11/20) unangetastet

## Schutz

Kein Staging, kein mat_core, kein CRM-Import, keine OA-Preisliste, K-23/K-27 geschützt.
