# Lokale Gates – Produktkorrekturen 2026-12-25

Worktree `dispo-wt-final-prod-corrections`, Branch `feat/final-prod-corrections-20261225`, Basis `8d23ef54`.  
Isolierte SQLite-Suiten. Kein Schreiben auf `dispo_mat_core`.

| Lauf | Ergebnis |
|---|---|
| `php artisan test` | 2856 passed, 135 skipped, 2 risky, 0 failed, 22897 Assertions |
| Vitest | 84 Dateien, 510/510 |
| Pint `--test` | PASS |
| PHPStan | 0 Fehler |
| `npm run check` | PASS |
| `tsc --noEmit` | PASS |
| Playwright BL-P8-02d | 4 passed |
| Playwright BL-P5-02a inkl. PRO-005 Sonstiges/Override | 6 passed |
| Playwright DISPO-UX-02 Period | 10 passed |
| Playwright DISPO-UX-02 OA | 2 passed |
| Playwright DISPO-UX-02 Social | 1 passed, Flight-Felder sichtbar |
| Playwright OA-TKP-1D4d | 7 passed, Flight-Felder sichtbar |
| Playwright Free-Position NATIVE-5 | 6 passed, Flight-Felder sichtbar |
| GitHub-CI PR #324 `51795779843` | `ci` SUCCESS · `mysql` SUCCESS · `e2e-spt008` SUCCESS |
| GitHub-CI PR #324 HEAD `51804838668` | `ci` SUCCESS · `mysql` SUCCESS · `e2e-spt008` SUCCESS |

Die historischen UX-02-Screenshots unter `docs/readiness/artifacts/dispo-ux-02-period-2026-12-18/screenshots/` wurden durch die Regressionsläufe nicht in den Review-PR übernommen.
