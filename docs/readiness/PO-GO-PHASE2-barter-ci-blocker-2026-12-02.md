# WP-P2-05 – CI-Blocker (STOP vor Merge/Apply)

**Datum:** 2026-12-02  
**PR:** [#294](https://github.com/MORE-m/dispo/pull/294) (`feat/wp-p2-05-barter-closure`)  
**Vorgänger:** #291 / #293 (geschlossen; gleicher Inhalt, 0 Runs)

## Ursache

**GitHub Actions Major Outage** (offiziell: [githubstatus.com](https://www.githubstatus.com/), Incident Webhooks/Actions ab ca. 16:26 UTC).

| Komponente | Status (Stand ~17:44 UTC) |
|---|---|
| Actions | `major_outage` |
| Webhooks | `degraded_performance` |
| Pull Requests | `degraded_performance` |
| API Requests | operational |

Repo-weit: seit letztem erfolgreichen Run `46928209706` (Social #287, `2026-12-02T16:44:05Z`) **keine** neuen Workflow-Runs mehr – unabhängig von Branch/PR.

## Ausgeschlossen (geprüft)

- Workflow `tests` ist `active`; Permissions `enabled` / `allowed_actions=all`.
- Token-Scopes inkl. `workflow` / `repo`.
- Kein Fork; Head = `MORE-m/dispo`.
- Pfadfilter: PR enthält `.php`- und `.json`-Dateien (nicht nur `**/*.md`).
- Draft vs. Ready: auch nach `ready for review` und frischem Non-Draft-PR (#293/#294) 0 Check-Suites.
- Neuer Branch-Name (`feat/wp-p2-05-barter-closure`) ändert nichts.
- Probe-PR #295 (minimaler PHP-Touch von `main`) angelegt und sofort geschlossen – Diagnose Outage.

## Retrigger versucht (regulär)

- Push/Synchronize mit Non-MD-Änderungen
- Ready-for-review / Close-Reopen
- Frischer PR (#293)
- Neuer Branch + PR (#294)
- Kein Abschwächen von Gates; kein `workflow_dispatch`-Umbau der CI-Architektur

## Konsequenz (STOP)

Laut PO-GO: Merge nur bei erfolgreichen Gates `ci` / `mysql` / `e2e-spt008`.  
**Lokaler Apply nur nach Merge + verifiziertem Code.**

→ **STOP vor Merge und vor lokalem Barter-Apply**, bis Actions wieder Runs startet und Gates für den Feature-HEAD grün sind.

## Nächster Schritt nach Recovery

1. Leeren Synchronize-Push oder „Re-run jobs“ sobald Suites erscheinen.
2. Gates abwarten.
3. Review PASS → Merge #294.
4. Danach Pre-Apply-Backup + Dry-Run + Apply auf `dispo_mat_core`.
