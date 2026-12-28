# PO-SPOT-INDEX-1 – Bestandsanalyse und Impact-Matrix

Stand: 28.12.2026  
Basis: `main` @ `2d956b20`

## Bestand vor der Umstellung

Der Spotlängenindex war in `app/Services/Calculation/SpotLengthIndex.php` fest hinterlegt:

| Spotlänge | Index |
|---|---:|
| 1–15 | 110 |
| 16–24 | 105 |
| 25–34 | 100 |
| ab 35 | 95 |

Direkte Nutzer: `CalculationEngine`, `BudgetSpotProposalService`, einzelne Tests und Abnahme-Harness. Snapshots speicherten bereits `length_index` an Position und Komponente, aber keine Staffelversion.

## Impact-Matrix

| Pfad | Indexpflichtig | Auswirkung |
|---|---|---|
| Spot Classic Average/Calendar | ja | Resolver + Snapshot |
| Erst-/Letztplatzierung, Single-Spot | ja | unveränderte Aufschlagsformel, Index aus Staffel |
| Tandem/Tridem/Hauptspot+Allonge | ja | bestehende Komponentenstrategie, Index je Strategie |
| Durchschnitt, Kalender, Festpreis | ja | gleiche Engine |
| Budgetvorschlag und Übernahme | ja | Resolver, keine Hartcodierung |
| Barter mit Spotpositionen | ja, soweit Spot | Writer/Engine |
| Dispoübernahme / Wiederöffnen | Snapshot | Staffelpin wird mitkopiert |
| Standardangebot Freeze | Snapshot | gespeicherter Index bleibt |
| SWF Trailer/Allonge/Promo/Contest | nein | Index 100, fehlende Staffel sperrt nicht |
| Online Audio TKP | nein | unverändert |
| Social Media / Events / Free Position | nein | unverändert |
| Produktion | nein | unverändert |
| OA-/Free-Budget | nein | weiter fail-closed aus anderem Vertrag |

## Historische Zuordnung

2026-Positionen werden nur gepinnt, wenn Preisjahr 2026 und gespeicherter Index zur Initialstaffel und Länge passen. Alle anderen Fälle bleiben ohne Staffelreferenz und behalten den gespeicherten Index.

Lokaler Stand nach Migration auf `dispo_mat_core`:

- Kalkulation: alle 4 `spot_classic`-Positionen gepinnt; OA/Social/Free-Position ungepinnt.
- Dispo: 4 aktuelle `spot_classic`-Positionen gepinnt; 12 ältere `spot_classic`-Zeilen ungepinnt, weil die verknüpfte Preisliste kein Jahr trägt oder Länge/Index nicht zur Staffel passen. Diese Fälle bleiben kompatibel über den gespeicherten Index. Eine Längen-Neuindexierung ohne Pin ist gesperrt.
