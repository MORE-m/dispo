# Buchbarkeitsmatrix – Reconciliation Social-Leistungsarten + Produktionspreise 2027

**Datum:** 2026-12-04  
**Basis-Ist vor diesem Slice:** READY 0 / PARTIAL 270 / BLOCKED 15 / UNKNOWN 0 / NA 137 / **n=422**  
([Sondersendung-Reconciliation](PO-GO-PHASE2-matrix-reconciliation-special-broadcast-2026-12-04.md))  
**Code-Stand:** `main` `c8b217937e0b16615196af02aca19361c11bfda6` (nach PR #302/#303)  
**Backup:** `local-backups/wp-p2-p3-final-stammdaten-20261204-145100/`  
**Artefakt:** [`artifacts/po-go-phase2-buchbarkeit-2026-12-04-post-social-prod-stammdaten/`](artifacts/po-go-phase2-buchbarkeit-2026-12-04-post-social-prod-stammdaten/)

## Scope

- 15 Social-Zeilen `× social_media` von **BLOCKED(B)** → **PARTIAL(H)** nach Anlage von 17 aktiven Leistungsarten.
- Keine READY-Vergabe.
- Historische Matrix-Artefakte bleiben erhalten.
- Bewusst nicht buchbare Spotstunden sind **nicht** als zusätzliche Matrixzeilen gezählt (separat Preis-/Stundenmatrix).

## Zeilenweise Wirkung

15× Inventar × Social-Medium × `social_media`:

| Inventar | Medien |
|---|---|
| Radio Hamburg | Facebook, Instagram, Instagram Influencer, TikTok |
| ROCK ANTENNE Hamburg | Facebook, Instagram, Instagram Influencer |
| 80er 90er OLDIE ANTENNE Hamburg | Facebook, Instagram, Instagram Influencer, TikTok |
| CARAVAN.fm | Facebook, Instagram, Instagram Influencer, TikTok |

Ursache zuvor: `missing_leistung_or_price`.  
Danach: aktive Leistungsarten vorhanden; **keine** Social-Standardpreise; Individualpreis (S05) zulässig; Status **PARTIAL** bis Fachabnahme / S4.

## Aggregation

| Schritt | READY | PARTIAL | BLOCKED | NA | n |
|---|---:|---:|---:|---:|---:|
| Vorher (SB-Apply) | 0 | 270 | 15 | 137 | 422 |
| 15× Social BLOCKED→PARTIAL | **0** | **285** | **0** | **137** | **422** |

**Führender Iststand:** READY **0** / PARTIAL **285** / BLOCKED **0** / UNKNOWN **0** / NA **137** / **n=422**.

Verbleibende BLOCKED-Zeilen: **keine**.
