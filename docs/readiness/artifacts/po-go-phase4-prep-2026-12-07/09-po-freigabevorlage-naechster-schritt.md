# PO-Freigabevorlage – nächster operativer Staging-Schritt

**Stand Vorbereitung:** 2026-12-08  
**Nicht** pauschal Deployment + Inhalts-Apply + Status-Apply + CRM gleichzeitig freigeben.

## Stand 08.12.2026

Erledigt:

- Staging-Testdatenbereinigung Calc/Dispo → 0/0
- P4-B Deploy `1192abe…` + Social-Migration + Frontend-Kongruenz
- Isolierte Medienkonfliktlösung (SWF+FP) → **0 Konflikte** auf Probe
- Isolierter MDT-Inhalts-Apply PASS · Receipt · LiveBookability 285/285 · Inhalts-Idempotenz
- Rollback A/B isoliert nachgewiesen
- G1/G3/G6 Entscheidungsvorlage vorbereitet (nicht ACCEPTED)

Blocker:

- Preisstatus-Apply isoliert **STOP** (OA-TKP / S7-PO-04; fail-closed bei `blocked_count > 0`)
- Gate G (operative Staging-Medienreparatur) **nicht** ausgeführt → Staging weiter **17** Konflikte
- P4-C / P4-D / CRM weiter STOP

Nachweis: `docs/readiness/artifacts/po-go-p4-media-repair-2026-12-08/`

> **Nachtrag 08.12.2026 (PO-08):** Die Frage „Gate-G-Ausnahme vs. OA-S7-PO-04“ bezieht sich auf den **MDT-Weg**. Für die **Erstbefüllung** hat der PO den bereinigten lokalen Clone gewählt ([`po-go-p4-initial-clone-2026-12-08`](../po-go-p4-initial-clone-2026-12-08/00-overview.md)); die Gate-G-Ausnahme ist dafür **gegenstandslos** und bleibt nur für spätere MDT-Deltas relevant. OA/S7-PO-04 ist **nicht behoben** (Clone umgeht den Guard; Entscheidung D-03). Die unten stehende Auswahl bleibt als Historie erhalten; neuer nächster Schritt: D-01/D-02/D-03 + GO Clone-Generalprobe (isoliert).

## Empfohlener nächster Schritt (genau einer)

**PO-Entscheidung:** Gate-G-Ausnahme (operative Medienreparatur trotz F2-STOP) **oder** zuerst OA-S7-PO-04 klären.

**Empfehlung:** Gate-G-Ausnahme für exakt geprüfte SWF+FP-Reparatur (+ dokumentierter TARGET-Bootstrap), danach separates GO für P4-C; P4-D erst nach OA-Entscheidung.

## Bewusst danach / separat

| Schritt | Warum separat |
|---|---|
| Operative Medienreparatur | Gate-G-Regel bzw. Ausnahme-GO |
| Inhalts-Apply (P4-C) | braucht 0 Medienkonflikte auf Staging + frische Proofs |
| Status-Apply (P4-D) | OA/S7-PO-04 + Backup B + Receipt |
| CRM-Import | eigene Datei-/Qualitätsgates |

## Entscheidung

☑ **GO Staging-Testdatenbereinigung + P4-B** (erteilt 07.12.2026; ausgeführt)  
☑ **GO isolierte Medienkonfliktlösung + MDT-Generalprobe** (erteilt 08.12.2026; ausgeführt bis STOP)  
☐ **GO Gate-G-Ausnahme – operative Medienreparatur** (Empfehlung)  
☐ **GO OA-S7-PO-04-Klärung vor Gate G**  
☐ **STOP** – Begründung: __________________  

Unterschrift PO / Datum: __________________
