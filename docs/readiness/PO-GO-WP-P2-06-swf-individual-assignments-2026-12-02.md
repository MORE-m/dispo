# WP-P2-06 – Individuelle SWF-Zuordnung (17 Werbemittel)

**Datum:** 2026-12-02  
**Branch:** `feat/wp-p2-06-swf-individual-assignments`  
**Base:** `origin/main` @ `12f0cce`  
**Status:** Code + isolierte Tests + schreibfreier Dry-Run – **kein** Config-Apply, **kein** Merge

## A. Repository

| | |
|---|---|
| main-SHA | `12f0cce4cf9362b990a9a4f1f34a83cc7a1987c3` |
| Worktree | `dispo-wt-wp-p2-06-swf-assignments` |
| Branch | `feat/wp-p2-06-swf-individual-assignments` |
| Feature-HEAD | `9a4f271` (siehe PR) |
| Draft-PR | [#292](https://github.com/MORE-m/dispo/pull/292) |

## B. Individuelle Zuordnung (18 inkl. Sondersendung)

| Medium | Key | PO | Kind | Profil | Methoden | Inventare | Matrix Ist | Impl. | Tests |
|---|---|---|---|---|---|---:|---|---|---|
| Abbinder | `abbinder` | Trailer | `swf_trailer` | `swf_trailer` | avg+cal | 4 | 8 BLOCKED | Repair/Bootstrap | PASS |
| Opener | `opener` | Trailer | `swf_trailer` | `swf_trailer` | avg+cal | 4 | 8 BLOCKED | Repair/Bootstrap | PASS |
| Bumper | `bumper` | Trailer | `swf_trailer` | `swf_trailer` | avg+cal | 4 | 8 BLOCKED | Repair/Bootstrap | PASS |
| Stinger | `stinger` | Trailer | `swf_trailer` | `swf_trailer` | avg+cal | 4 | 8 BLOCKED | Repair/Bootstrap | PASS |
| Closer | `closer` | Trailer | `swf_trailer` | `swf_trailer` | avg+cal | 1 | 2 BLOCKED | Repair/Bootstrap | PASS |
| Event-Tipp | `event_tip` | Trailer | `swf_trailer` | `swf_trailer` | avg+cal | 1 | 2 BLOCKED | Repair/Bootstrap | PASS |
| Veranstaltungstipp | `event_announcement` | Trailer | `swf_trailer` | `swf_trailer` | avg+cal | 4 | 8 BLOCKED | Repair/Bootstrap | PASS |
| Preseller | `preseller` | Trailer | `swf_trailer` | `swf_trailer` | avg+cal | 1 | 2 BLOCKED | Repair/Bootstrap | PASS |
| Influencer-Spot | `influencer_spot` | Spot Classic | `spot_classic` | `spot_classic` | avg+cal | 4 | 8 BLOCKED | Repair/Bootstrap | PASS |
| Infomercial | `infomercial_professional_tip` | Spot Classic | `spot_classic` | `spot_classic` | avg+cal | 4 | 8 BLOCKED | Repair/Bootstrap | PASS |
| Visual .de | `visual_dot_de_spot` | Spot Classic | `spot_classic` | `spot_classic` | avg+cal | 4 | 8 BLOCKED | Repair/Bootstrap | PASS |
| Presenting | `presenting_spot` | Spot Classic | `spot_classic` | `spot_classic` | avg+cal | 2 | 4 BLOCKED | Repair/Bootstrap | PASS |
| Influencer Single | `influencer_single_spot` | Single≡Spot-Pfad | `spot_classic` | `spot_classic` | avg+cal | 4 | 8 BLOCKED | Repair/Bootstrap | PASS |
| Visual Single | `visual_single_spot` | Single≡Spot-Pfad | `spot_classic` | `spot_classic` | avg+cal | 4 | 8 BLOCKED | Repair/Bootstrap | PASS |
| Online Anzeigencontainer | `online_ad_container` | Free Position | `free_position` | `free_position` | free_position | 4 | 8 BLOCKED (avg/cal) | Repair/Bootstrap | PASS |
| Online GWS | `online_gws` | Free Position | `free_position` | `free_position` | free_position | 4 | 8 BLOCKED (avg/cal) | Repair/Bootstrap | PASS |
| Online Sondersendung | `online_special_broadcast` | Free Position | `free_position` | `free_position` | free_position | 4 | 8 BLOCKED (avg/cal) | Repair/Bootstrap | PASS |
| Sondersendung 4×90 | `special_broadcast` | **Variante C** (04.12.) | `free_position` | `free_position` | free_position | 4 | 8 BLOCKED→NA + 4 FP PARTIAL | Repairer | siehe Abschluss 04.12. |

**Single-Vertrag:** kein neuer Engine-Key; Spot-Classic Average/Calendar; bestehende Aufschläge `0 %` bleiben (kein erzwungenes +50 % wie `spot_single`); SPT-010-Hinweis auf SWF-Singles erweitert.

## C. Berechnungsnachweise (isoliert)

| Gruppe | Engine | Sekundenindex | Aufschlag | Preisgrundlage |
|---|---|---|---|---|
| Trailer-Familie | `swf_trailer` | nein (Index 100) | Regelwert (0 % lokal) | Spotsekunden × Länge × Aufschlag |
| Spot Classic | `spot_classic` | ja (z. B. 20 s → 105) | Regelwert | Spotsekunden × Länge × Index × Aufschlag |
| Single | `spot_classic` | ja | bestehende Regel (0 %) | wie Spot Classic |
| Free Position Online | `free_position` | n/a | n/a | `free_price` |

## D. Calculator / Dispo

Isoliert: LiveBookability, Writer-Create für Abbinder (Trailer), Influencer-Spot (Index), Online-Container (Free Position).  
Medium-Code/Buchungskennzeichen bleiben eigenständig (kein Zwang zu Trailer Station Voice / Native Ad).  
Save/Reopen/Dispo-Übernahme analog bestehender Profile; historische Snapshots unverändert (kein Apply).

## E. Config-Repair

| CLI | Dry-Run lokal `dispo_mat_core` |
|---|---|
| `dispo:repair-swf-method-overrides` | PASS – 14 geplant, Allonge/Promo/Contest unchanged |
| `dispo:repair-free-position-media` | PASS – 3 Online geplant, Off-Air unchanged |

Artefakte: [`artifacts/wp-p2-06-swf-individual-2026-12-02/`](artifacts/wp-p2-06-swf-individual-2026-12-02/)

**Kein Apply** in diesem Auftrag.

Unverändert bleiben u. a. Namen, Keys, Kategorien, Inventarregeln, Aufschläge, Längen, Kennzeichen, Rabatt-/AE-Flags, Preise, Bewegungsdaten.

## F. Matrix

| Sicht | Stand |
|---|---|
| 1. Lokaler Ist | n=383; READY=0; PARTIAL=148; BLOCKED=137; UNKNOWN=8; NA=90 |
| 2. Isoliert verifiziert | 17 Medien buchbar nach Bootstrap/Repair in Testdb |
| 3. Erwartet nach lokalem Apply | bis zu **90** Trailer/Spot/Single-Zeilen tech. lösbar (avg/cal); Online: 24 avg/cal → NA + **12** neue `free_position`-Zeilen; `special_broadcast` 8 BLOCKED bleiben |
| 4. Fachlich abgenommen | weiterhin 0 READY |

**15 Fixed-Price BLOCKED:** ausschließlich Social (`online_facebook/instagram/tiktok…`) – durch WP-P2-06 **nicht** umklassifiziert; bleiben BLOCKED/C bis Social-PR.

## G. Sondersendung

Siehe [`PO-GO-WP-P2-06-special-broadcast-entscheidungsvorlage-2026-12-02.md`](PO-GO-WP-P2-06-special-broadcast-entscheidungsvorlage-2026-12-02.md).

## H. QS

- `tests/Feature/InventoryMediumRule/WpP206IndividualSwfAssignmentTest.php`
- Anpassungen: Swf-/Phase2-/Bootstrap-/FreePositionFoundation-/spot-length-hint-Tests
- Isolierte PHPUnit: 63 related PASS
- `dispo_mat_core`: nur Dry-Run, keine Schreib-Smokes
- CI-Gates `ci`/`mysql`/`e2e-spt008`: zum Abschlusszeitpunkt **noch nicht angestoßen** (0 Check-Suites auf dem Branch; Actions enabled; gleicher Effekt bei Barter-PR #291). Lokal Pint/Unit/Feature grün. CI-Nachzug nach Plattform-Trigger erforderlich.

## I. Nächster PO-Schritt

1. Review/Merge Draft-PR WP-P2-06  
2. Separates PO-GO für **lokalen Config-Apply** der 17 Medien  
3. Parallel: Social (#287), Barter-Abrechnung (#291), Sondersendung-Entscheidung
