# Führende Buchbarkeitsmatrix – PO-ACCEPTED (lokal)

**Dokument-ID:** `PO-GO-PHASE2-BUCHBARKEIT-PO-ACCEPTED`  
**Datum der Matrix-Fortschreibung:** 2026-12-07  
**PO-Freigabedatum:** 2026-12-06  
**Statusaggregation:** READY **285** · PARTIAL **0** · BLOCKED **0** · UNKNOWN **0** · NOT_APPLICABLE **137** · Gesamt **422**

## Artefakte

- [`buchbarkeitsmatrix-inventar-x-werbemittel-x-methode.csv`](buchbarkeitsmatrix-inventar-x-werbemittel-x-methode.csv)
- [`buchbarkeitsmatrix-inventar-x-werbemittel-x-methode.json`](buchbarkeitsmatrix-inventar-x-werbemittel-x-methode.json)
- [`aggregation.json`](aggregation.json)

## Herkunft

Fortgeschrieben aus dem unveränderten historischen Artefakt  
`docs/readiness/artifacts/po-go-phase2-buchbarkeit-2026-12-04-post-social-prod-stammdaten/`  
auf Grundlage der WP-P2-07-Abnahmeevidenz und der verbindlichen PO-Freigabe vom 06.12.2026.

Historische Matrixartefakte bleiben unverändert erhalten.

## Bedeutung von READY

READY kennzeichnet die **lokale fachliche Abnahme**. Die PO-Freigabe akzeptiert ausdrücklich die vorhandenen repräsentativen Berechnungs-, Persistenz-, LiveBookability- und Browsernachweise.

READY bedeutet **nicht**:

- dass jede der 285 Kombinationen einzeln vollständig im Browser getestet wurde
- dass die Kombinationen bereits auf Staging oder Produktion verfügbar sind

## Zeilenschlüssel / Evidenz

- Stabile Zeilenschlüssel: `inventory_code|medium_code|method_key` (`row_key`)
- Zugeordnete Testevidenz aus dem PARTIAL-Stand und WP-P2-07 bleibt erhalten
- `po_acceptance_date=2026-12-06` für alle READY-Zeilen
