# 05 – Security-Gates (Vorbereitungsnotizen, nichts geändert)

**Bezug:** PO-03 (kein Basic Auth, App-Login), [`07-staging-security-checklist.md`](../po-go-phase4-prep-2026-12-07/07-staging-security-checklist.md) (Ist 07.12.), [`docs/betrieb/staging-mail-recipient-guard.md`](../../../betrieb/staging-mail-recipient-guard.md).  
Es wurden **keine** `.env`-/Server-/Code-Änderungen vorgenommen und Staging wurde nicht kontaktiert. Ist-Werte unten stammen aus dem Bericht 07./08.12.2026 und sind **vor** dem Cutover live neu zu bestätigen.

## 1. Vorab-Block (muss **vor** C1 erfüllt sein – Gate E6)

| ID | Gate | Soll | Letzter Ist (Bericht) | Prüfung (read-only) |
|---|---|---|---|---|
| SG-01 | `APP_ENV` | `staging` | `staging` | `ssh <SSH> "cd <APP> && php artisan env"` |
| SG-02 | `APP_DEBUG` | `false` | `false` | `php artisan tinker --execute='var_export(config("app.debug"));'` |
| SG-03 | `APP_URL` / HTTPS | `https://staging.dispo.more-marketing.de` | OK | `curl -sI https://staging.dispo.more-marketing.de/login` (200/302, TLS) |
| SG-04 | Session-Cookie | `SESSION_SECURE_COOKIE=true`, HttpOnly, SameSite lax | `true` | Response-Header `Set-Cookie` prüfen |
| SG-05 | Mail | `MAIL_MAILER=log` (kein SMTP-Livebetrieb) **und** `DISPO_MAIL_RECIPIENT_GUARD=allowlist` vor jeder späteren SMTP-Aktivierung | `log` | `.env`-Auszug (ohne Secrets) |
| SG-06 | Outbox/Scheduler | `notification_outbox` wird **nicht** übertragen (STRIP/PRESERVE); Scheduler `notification-outbox:dispatch-sales-inquiry` und `queue:work` laufen bei `MAIL_MAILER=log` ohne Zustellung | Host-Cron vorhanden | `php artisan schedule:list`; Outbox-Zähler vor/nach Cutover gleich |
| SG-07 | Basic Auth | **nicht** aktiv (PO-03) | nicht aktiv | – |
| SG-08 | Login-Rate-Limit | 5 Versuche/min (`FortifyServiceProvider`, in `e2e_server` höher – dort **nicht** aktiv) | Code vorhanden | `config('app.e2e_server')` = false auf Staging |
| SG-09 | Users | **nur** Staging-Accounts; lokale Testuser/Hashes nie übertragen (`users` = STRIP/PRESERVE) | 1 Admin | `SELECT id,role,is_active FROM users` (Spalten, keine Hashes) |
| SG-10 | CRM-PII | Staging enthält echte Kunden-/Rechnungs-E-Mails; Versand daher nur über Guard/`log` | – | Siehe `D-04` |

**STOP, wenn** SG-01/02/05/06/09 nicht erfüllt: kein Cutover.

## 2. Indexierungsschutz (robots/noindex) – **offene Lücke**

| Befund | Wert |
|---|---|
| `public/robots.txt` im Repo | `User-agent: *` / `Disallow:` (leer ⇒ alles erlaubt) |
| `noindex` im Code (`X-Robots-Tag`, `<meta name="robots">`) | **nicht vorhanden** (geprüft per Quelltextsuche in `app/`, `routes/`, `resources/views/`, `bootstrap/`, `config/`) |
| Konsequenz | Staging ist suchmaschinenindexierbar; dieselbe `robots.txt` würde auch auf Produktion deployt – **nicht** pauschal im Repo auf `Disallow: /` ändern |

Optionen (Entscheidung **D-08**, Umsetzung = WP-PRE-UAT-02, **nicht** Teil dieses Pakets):

| Option | Beschreibung | Vor-/Nachteil |
|---|---|---|
| **O1 (Empfehlung)** | Host-Ebene Staging: vhost/`.htaccess` setzt `Header set X-Robots-Tag "noindex, nofollow, noarchive"` und liefert für die Staging-Domain eine eigene `robots.txt` (`Disallow: /`) | kein Prod-Einfluss, kein Code-Deploy; Datei darf bei Deploy nicht überschrieben werden |
| O2 | kleines Laravel-Middleware/Route-Handling `app()->environment('staging')` ⇒ Header + dynamische `robots.txt` | versioniert, aber Codeänderung + Deploy (Gate ADR-003) |
| O3 | Basic Auth | durch PO-03 ausgeschlossen |

Prüfung nach Umsetzung (read-only):

```bash
curl -s https://staging.dispo.more-marketing.de/robots.txt          # Soll: Disallow: /
curl -sI https://staging.dispo.more-marketing.de/login | grep -i x-robots-tag   # Soll: noindex
```

Hinweis: Bereits indexierte URLs benötigen ggf. Search-Console-Entfernung (außerhalb des Repos).

## 3. Datenschutz und Dump-Handhabung

| Thema | Regel |
|---|---|
| Dumps (Backup A, Clone-Transfersatz) | enthalten Fachdaten und – bei `include` – CRM-Namen/Rechnungs-E-Mails. Nur unter `~/dispo-local-backups/…` (außerhalb Repo, Rechte 600), nie committen; `local-backups/` ist bereits untracked und darf nicht gestaged werden |
| Temp-Dateien auf dem Host | `/tmp/transfer.sql` nach Ausführung `shred`/löschen (Runbook C4) |
| Evidenz im Repo | nur Zählungen, Hashes, PASS/FAIL – keine Kundennamen/E-Mails |
| Lokale Testdaten | 7 provisorische CRM-Testkunden (z. B. „Smoke“/„PILOT-OPS-SMOKE“), 8 lokale Testuser, lokale Kalkulationen/Dispo/Audit/Outbox → STRIP, **nicht** auf Staging |
| Lokale Clone-DBs | nach Abschluss nur mit separatem Okay entfernen; bis dahin als PII-haltig behandeln |

## 4. Nach dem Cutover (Pre-UAT-Security, WP-PRE-UAT-02)

| ID | Prüfung |
|---|---|
| SG-20 | Rollen/Rechte: Staging-Admin kann Nutzer anlegen; Rollenmatrix (sales/disposition/management/admin) gemäß `workflows-und-berechtigungen.md` |
| SG-21 | Passwort-Reset über Mail-Guard (Allowlist) getestet, kein Versand an echte Kunden |
| SG-22 | Session-/Cookie-Header (SG-04) nach Cutover erneut |
| SG-23 | `X-Robots-Tag`/`robots.txt` (O1/O2) aktiv |
| SG-24 | Keine Debug-Routen/E2E-Server (`app.e2e_server=false`) |
| SG-25 | Zugriff auf `storage`/`.env`/`vendor` per HTTP verwehrt (Statuscodes) |
| SG-26 | Log-Hygiene: keine Dump-/SQL-Inhalte in `storage/logs` nach Cutover |

## 5. Was bewusst nicht angefasst wurde

`.env` (lokal und Staging), `APP_KEY`, Mail-Konfiguration, `public/robots.txt`, Webserver-Konfiguration, Code, Deployment.
