# D-08 – Staging-Indexierungsschutz (Vorbereitung)

Status: **vorbereitet, nicht operativ angewendet**  
PO-Entscheidung 08.12.2026: Robots-Disallow und Noindex auf Host-Ebene **vor dem späteren Cutover**.

## Ziel

- `robots.txt` für Staging: `Disallow: /`
- HTTP-Header `X-Robots-Tag: noindex, nofollow`
- Host-Zuordnung eindeutig Staging (nicht Produktion)
- Regulärer App-Login bleibt
- **Kein** Basic Auth
- Robots/Noindex sind **kein** Zugriffsschutz

## Vorbereitete Host-Konfiguration (Beispiel Apache)

Nur auf dem Staging-Host / Staging-VHost – nicht in diesem Auftrag anwenden:

```apache
# Staging-VHost only
Header set X-Robots-Tag "noindex, nofollow"

# DocumentRoot-Root oder Alias:
# robots.txt mit:
# User-agent: *
# Disallow: /
```

Nginx-Äquivalent:

```nginx
add_header X-Robots-Tag "noindex, nofollow";
location = /robots.txt {
    return 200 "User-agent: *\nDisallow: /\n";
}
```

## Gates

- Keine Änderung an Produktions-VHost
- Keine Änderung in diesem Pre-UAT-Auftrag am Live-Staging-Host
- Anwendung erst mit gesonderter Cutover-Freigabe
