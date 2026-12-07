# Staging-Sicherheit (schreibfrei geprüft)

**Datum:** 2026-12-07 · keine Konfigurations- oder Benutzeränderungen

| Check | Ist | Bewertung |
|---|---|---|
| App-URL | `https://staging.dispo.more-marketing.de` | OK |
| APP_ENV | `staging` | OK |
| APP_DEBUG | `false` | OK |
| DB | `spn26jz7_dispo_staging` | getrennt von Prod |
| Session secure cookie | `true` | OK |
| Basic Auth | nicht aktiv (PO-03) | OK / erwartet |
| MAIL_MAILER | `log` | kein SMTP-Liveversand |
| Login | App-Login vorhanden | OK |
| Benutzer | 1 aktiver Admin-Account | lokal Testuser **nicht** übernehmen |
| `robots.txt` | `User-agent: *` / `Disallow:` (leer) | **Nachziehen:** Indexierungsschutz prüfen/setzen |
| Storage | private App-Storage | Trennung zu Prod einhalten |
| Queue/Scheduler | Host-Cron vorhanden (Historie) | vor Deploy verifizieren |
| Prod-Domain | `dispo.more-marketing.de` | außerhalb Scope |

## Operative Hinweise

- Lokale Testpasswörter/Testbenutzer nicht nach Staging übernehmen.
- Mitarbeiter-UAT-Benutzerpflege = Phase 6.
- Keine echten Mails in der Vorbereitung.
