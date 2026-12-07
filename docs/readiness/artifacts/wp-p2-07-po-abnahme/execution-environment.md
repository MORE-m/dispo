# Execution Environment – WP-P2-07 PO-Abnahme (final)

## Isolierte Abnahmeinstanz

| Merkmal | Wert |
|---|---|
| Code-SHA | `bbaae887fd0a7b61b5570612abd638d916dc3ec9` |
| URL | `http://127.0.0.1:8091/login` |
| DB | `dispo_mat_core_po_wp_p2_07_abnahme` |
| MAIL_MAILER | `log` |
| QUEUE_CONNECTION | `sync` |
| Branding | „Dispo PO-Abnahme WP-P2-07“ |
| Haupt-DB `dispo_mat_core` | keine Schreibzugriffe |

## Gate A – Frontend-Build

| Zeitpunkt | `public/build/manifest.json` | Auswirkung |
|---|---|---|
| Vor Rebuild | 2026-11-25 | BAR-07-Panel und aktuelle Social-UI fehlten im Bundle → Fehlklassifikationen AT-13/AT-14 |
| Nach Rebuild (maßgeblich) | **2026-12-06 15:17** | BAR-07 sichtbar; Social-Oberfläche geladen; finaler Browserlauf 10/10 |

Maßgeblicher Browserlauf: `browser-final-run.log` / `browser-results.json` (pass 10/fail 0).

Historische Fehlschläge (`browser-run-after-rebuild.log` mit Management-FAIL vor Korrektur; Läufe vor Asset-Rebuild): **überholte Evidenz**, nicht maßgeblich.

## Staging-Deployment (bestehender Vertrag, kein Deploy hier)

Laut [`ADR-003`](../../../entscheidungen/ADR-003-speedit-betrieb-und-deployment.md):

1. CI inkl. **Produktionsbuild** muss grün sein.
2. Frontend-Assets werden **in CI gebaut und mit ausgeliefert**.
3. Kein separates manuelles Asset-Auslassen auf dem Host.

Damit ist das Abnahme-Risiko „veraltetes Bundle“ für Staging über den vorhandenen Deploy-Vertrag abgesichert – kein Architektur-Neuentwurf.

## Testkennzeichnung

Kampagnenpräfix `PO-ABNAHME-P2-07`. Keine echten E-Mails, kein Staging, kein Deploy.
