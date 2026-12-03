# Buchbarkeitsmatrix – Reconciliation Social + SWF Apply

**Datum:** 2026-12-03  
**Basis-Ist vor Apply:** READY 0 / PARTIAL 164 / BLOCKED 137 / UNKNOWN 0 / NA 90 / **n=391**  
**Code-SHA:** `31b7bb2ea662bfe2b16911e23d456269ce9c7814`  
**Evidenz:** `local-backups/wp-p2-social-swf-activation-20261203-180905/`

## Scope (verbindlich)

- 4 Social + 8 Trailer + 4 Spot-Classic-SWF + 2 Single + 3 Online-FP = **21 Medien**
- **Nicht** 17 SWF zuzüglich weiterer 3 Online
- `special_broadcast` ausgeschlossen

## Zeilenweise Wirkung

### 1) On-Air-SWF (14 Medien, avg+cal)

Aus CSV-Ist: **90** Zeilen `BLOCKED(C)` (je aktive Regel × average + calendar).

Nach Apply: LiveBookability avg+cal bookable; Mode override; Soll-Profile gesetzt.

→ **90× BLOCKED(C) → PARTIAL(H)** (kein READY ohne Fachabnahme).

### 2) Online-SWF Free Position (3 Medien)

CSV-Ist: je Medium average+calendar = **24** Zeilen `BLOCKED(C)`.

Nach Apply: Methode `free_position` @ Profil `free_position`; Off-Air unverändert.

→ **24× avg/cal → NOT_APPLICABLE** (abgelöste Methodenzeilen)  
→ **+12× free_position PARTIAL(H)** (4 Inventare × 3 Medien; analog Off-Air-Muster)

### 3) Social (4 Medien)

CSV-Ist: **15** Zeilen `fixed_price` `BLOCKED(C)` (Facebook/Instagram/Influencer je 4, TikTok 3).

Nach Apply: Methode `social_media`; Medium-LiveBookability bookable; **0** Leistungsarten, **0** Preislisten.

→ **15× fixed_price → NOT_APPLICABLE** (abgelöste Methodenzeilen)  
→ **+15× social_media BLOCKED(B)** – fehlende Leistungsarten/Preisgrundlage; **kein** pauschales PARTIAL allein wegen Config

Verbleibende **15 historische fixed_price-BLOCKED**-Zeilen aus der Barter-Reconciliation sind genau diese Social-Zeilen und entfallen damit als C-Blocker.

## Aggregation

| Schritt | PARTIAL | BLOCKED | NA | n |
|---|---:|---:|---:|---:|
| Vorher | 164 | 137 | 90 | 391 |
| + On-Air-SWF | 254 | 47 | 90 | 391 |
| + Online-FP | 266 | 23 | 114 | 403 |
| + Social | 266 | 23 | 129 | 418 |

**Führender Ist-Stand:** READY **0** / PARTIAL **266** / BLOCKED **23** / UNKNOWN **0** / NA **129** / **n=418**.

### Verbleibende BLOCKED (23)

- **15×** Social × Inventar × `social_media` – Ursache **B** (Leistungsarten/Preise fehlen)
- **8×** übrige BLOCKED aus dem Vorbestand (nicht Teil dieses Applies; CSV-Nachzug separat)

### Fixed-Price

- 52× Method-Key weiter NA (P2-PO-01)
- 15× Social-fixed_price jetzt NA (abgelöst)
- Keine neuen fixed_price-Zeilen

## Hinweis CSV/JSON-Artefakt

Das Basisartefakt `artifacts/po-go-phase2-buchbarkeit-2026-12-02/` bleibt historische Quelle.  
Dieser Stand ist die verbindliche Rechenkette nach Social/SWF-Apply; vollständiger CSV-Rewrite ist Follow-up ohne Statusänderung der Aggregation.
