# PO-GO – Verbindliche lokale Abnahme Phase 2/3 (06.12.2026)

**Dokument-ID:** `PO-GO-P2-P3-LOCAL-ACCEPTANCE-2026-12-06`  
**PO-Freigabedatum:** 2026-12-06  
**Dokumentationsstand:** 2026-12-07  
**Abnahmeevidenz:** [`artifacts/wp-p2-07-po-abnahme/`](artifacts/wp-p2-07-po-abnahme/summary.md)  
**Führende Matrix:** [`artifacts/po-go-phase2-buchbarkeit-2026-12-07-po-accepted/`](artifacts/po-go-phase2-buchbarkeit-2026-12-07-po-accepted/README.md)

## 1. Verbindliche PO-Freigabe

Der Product Owner hat auf Grundlage der finalen WP-P2-07-Abnahmeevidenz freigegeben:

| # | Fachbereich | Lokaler Status |
|---:|---|---|
| 1 | Spot-Kalkulation | `ACCEPTED` |
| 2 | Sonderwerbeformen | `ACCEPTED` |
| 3 | Online Audio / Podcast | `ACCEPTED` |
| 4 | Native Advertising / Off-Air | `ACCEPTED` |
| 5 | Barter und BAR-07 | `ACCEPTED` |
| 6 | Social Media (inkl. S4) | `ACCEPTED` |
| 7 | Dispo-Workflow | `ACCEPTED` |
| 8 | Rollen und Berechtigungen | `ACCEPTED` |
| 9 | Historische Preisstabilität | `ACCEPTED` |
| 10 | Lokale Stammdaten und Preise | `ACCEPTED` |

Social S4 war bereits separat kaufmännisch verbindlich freigegeben und wird hier im lokalen Scope nachgezogen.

### Zusätzliche Freigaben

- Merge PR #305 nach finaler grüner CI: **GO**
- Phase-4-**Vorbereitung**: **GO**

### Nicht freigegeben (verbindliche Abgrenzung)

- Operativer Staging-Apply
- Deployment
- CRM-Import
- Testdatenbereinigung
- Produktionsänderungen

## 2. Social S4 – verbindliche kaufmännische Festlegung

Keine Änderung der Berechnungslogik.

| Bestandteil | EUR |
|---|---:|
| Medienleistungen | 800 |
| Booster | 150 |
| Produktion | 200 |
| Fremdkosten | 100 |
| Influencer-Kosten | 250 |
| **Kundeninvestment N/N** | **1.500** |

- `media_gross` = **800 EUR** (nur Medienleistungen)
- Rabatt und AE deaktiviert
- Individualpreise zulässig
- Steuer und Fakturierung außerhalb des Dispo-Tools

## 3. Buchbarkeitsmatrix

| Status | Anzahl |
|---|---:|
| READY | 285 |
| PARTIAL | 0 |
| BLOCKED | 0 |
| UNKNOWN | 0 |
| NOT_APPLICABLE | 137 |
| Gesamt | 422 |

READY = lokale fachliche Abnahme auf dokumentierter Abnahmeevidenz. Nicht Staging-/Prod-Verfügbarkeit.

## 4. Phasenstatus (lokal)

| Phase | Status | Bedeutung |
|---|---|---|
| Phase 1 | `VERIFIED` (technisch) | Operative Transfer-Gates unverändert STOP |
| Phase 2 | `ACCEPTED` | Lokale fachliche Vollständigkeit |
| Phase 3 | `ACCEPTED` | Lokaler fachlicher Stammdaten- und Preisumfang |
| Phase 4 | `IN_PROGRESS` | Ausschließlich Vorbereitung; operativer Transfer STOP |

### Phase-3-Umfang (lokal bestätigt, schreibfrei 2026-12-07)

- 14 Inventare
- 42 Werbemittel
- Inventarregeln und Aufschläge (`inventory_medium_rules` = 202)
- Berechnungsmethoden und Profile
- Spotpreislisten 2026/2027 (je 8 active)
- Acht aktive Produktionspreise 2027
- OA-TKP-Preisgrundlagen (2 active)
- 17 aktive Social-Leistungsarten
- Keine Social-Standardpreise (PO)
- Bewusst nicht buchbare Sparse-Spotpreiszellen (75 je Preisjahr)

CRM-Importdatei und Datenqualität vor dem regulären Staging-Import bleiben operative Gates.  
Die lokale Phase-3-Freigabe ist **kein** erfolgter CRM-Import und **kein** Staging-Transfer.

## 5. Findings-Abschluss

Geschlossen: F-UI-03, F-UI-PROD, F-ENV-01 (lokal), Rollen-Fehlklassifikationen, Social S4.  
Offen dokumentiert (P3): Login-i18n, technische Validierungstexte, kontextabhängige Statusaktionen (UX).  
Status-/Mail-/Rückfrage-/Revisions-/Upload-Workflows → gezielte Staging-Abnahmepunkte (Phase 5).
