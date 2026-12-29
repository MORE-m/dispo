# PO-PRE-UAT-UX-03 – Fachliche Korrekturen aus dem PO-Staging-Test

**Status:** Verbindliche PO-Entscheidungen für diesen Korrekturauftrag; Umsetzung auf Feature-Branch; kein Merge ohne PO-GO  
**Stand:** 29.12.2026  
**Bezug:** PO-SPOT-INDEX-1, PO-BLP502-1, DISPO-UX-02 PERIOD, BL-P4-02d Festpreis, ergänzende Produktionsfreigabe  

Dieser Auftrag ändert keine vom PO gepflegte Spotlängenindexstaffel 2027 und erfindet keine Index- oder Produktionswerte.

## UX03-01 – Produktionskosten in der Live-Kalkulationsübersicht

Die rechte Live-Übersicht weist Media und Produktion getrennt aus. Einzelne Produktionsleistungen erscheinen mit Bezeichnung, Menge und serverseitigem Betrag. Das Gesamtinvestment verwendet den bereits aggregierten Serverwert `nn_invest`. Media-N/N und Produktions-N/N kommen aus `media_nn_invest` und `production_nn_invest`. Das Frontend addiert Produktion nicht erneut zum Gesamtinvestment.

## UX03-02 – Produktion bei Festpreis

Produktionskosten sind zulässig, wenn Festpreis gewählt ist. Die ergänzende Entscheidung UX03-05 hebt die frühere Beschränkung auf Spot Classic × Durchschnitt auf.

Kaufmännisch gilt:

- Der vereinbarte Media-Festpreis bleibt unverändert.
- Produktionskosten werden nach den bestehenden Preislisten-, Preisjahres-, Rabatt-, AE- und Sonderfreigaberegeln separat kalkuliert.
- Gesamtinvestment N/N = Media-Festpreis N/N + Produktionskosten N/N.
- Der effektive Media-Rabatt bzw. Payfaktor bleibt aus Mediabrutto und Media-Festpreis abgeleitet und wird durch Produktion nicht verfälscht.
- Wechsel Normal ↔ Festpreis behält bereits gewählte Produktionszeilen.
- Die Dispoübernahme schreibt den Media-Festpreis auf die Trägerzeile und die Produktion auf S-Zeilen, ohne Doppelberechnung.

Beispiel ohne Rabatt und AE auf Produktion: Media-Festpreis 5.000,00 EUR + Produktion 600,00 EUR = Gesamtinvestment 5.600,00 EUR.

## UX03-03 – Flugzeitraum und Zeitraum-Ausnahme

Die Checkbox „Zeitraum steht ausnahmsweise noch nicht fest“ steht unmittelbar beim Flugzeitraum.

- Checkbox aus: Beginn und Ende sichtbar, reguläre Pflichtvalidierung, kein Begründungsfeld.
- Checkbox an: Beginn und Ende ausgeblendet, bestehendes Begründungsfeld sichtbar, Begründung vor Einreichung weiter Pflicht.
- Ausgeblendete Datumswerte gelten nicht als festgelegter Flugzeitraum und werden nicht persistiert.
- Erneutes Deaktivieren stellt die zuvor lokal gehaltenen Datumswerte und die reguläre Validierung wieder her.
- Kampagnenlaufzeit und Kalenderplanungsdaten bleiben unberührt.
- Einreichungs- und Freigaberegeln bleiben unverändert: ohne Ausnahme konkreter Zeitraum, mit Ausnahme Begründungspflicht.

## UX03-04 – Operative Staffel 2027

Die vom PO auf Staging angelegte Staffel 2027 wird nur gelesen und dokumentiert. Aktivierung, Änderung oder Überschreibung durch diesen Auftrag sind unzulässig. GLB-14 schließt erst nach erfolgreicher operativer Prüfung **und** fachlicher PO-Abnahme.

## UX03-05 – Ergänzende verbindliche Produktionsfreigabe

Produktionskosten müssen grundsätzlich bei sämtlichen freigegebenen Werbemitteln und Kalkulationsprofilen optional hinzufügbar sein. Die Produktionsfreigabe hängt nicht ab von Sender, Inventar, Kombi, Werbemittel, Berechnungsprofil, Kalkulationsmethode oder regulärer Kalkulation bzw. Festpreis.

Das gilt insbesondere für Spot Classic, Erst-/Letztplatzierung, Single, Tandem, Tridem, SWF, Online Audio, Podcast, Social Media, Events, Free Position und Barter. Noch nicht freigegebene Werbemittel werden dadurch nicht automatisch buchbar.

Umsetzung nutzt den bestehenden Produktionsmechanismus `production_lines`. Social Media behält den vorhandenen Zusatzkostenpfad. Es entsteht kein paralleler Produktionsmechanismus.

Kaufmännisch gilt:

- Produktionskosten sind ein eigener Kostenbestandteil zusätzlich zu Media- oder Leistungskosten.
- Bei Festpreis: Gesamtinvestment N/N = Media-Festpreis N/N + Produktionskosten N/N.
- Media-Festpreis und effektiver Media-Rabatt bleiben unverändert.
- Produktionskosten beeinflussen TKP, Sekundenpreis, Spotlängenindex und andere rein mediabezogene Kennzahlen nicht.
- Bestehende Preis-, Rabatt-, AE-, Barter- und Sonderfreigaberegeln bleiben erhalten.
- Fehlende Produktionspreislisten sperren die Media-Kalkulation nicht, solange keine Spotproduktionszeile vorhanden ist.
- Fehlende Produktionspreise werden nicht erfunden und nicht automatisch auf 0,00 gesetzt.
- Methoden- oder Settlementwechsel entfernen vorhandene Produktionszeilen nicht stillschweigend.
- Inventar-, Werbemittel- oder Preisjahrwechsel prüfen Produktionspreisbindungen neu; es gibt keinen stillen Preislisten-Fallback.

Bestehende Preislistenlogik bleibt:

- `spot_production` braucht eine aktive inventar- und jahresbezogene Produktionspreisliste. Fehlt sie und ist eine Spotproduktionszeile vorhanden, bleibt die Auflösung fail-closed.
- `other` / Sonstiges ist der bestehende individuelle Preispfad ohne Produktionspreisliste.
- Social-Zusatzkosten bleiben die Typen `social_media_production`, `influencer_production`, `external_costs` und `other`.

Offene PO-Entscheidungsbedarfe, die dieser Auftrag nicht still festlegt:

- Ob Spotproduktion ohne vorhandene Produktionspreisliste individuell bepreist werden darf.
- Ob für Online-Audio-, Podcast- und Event-Inventare eigene Produktionspreislisten angelegt werden.
- Ob Freie Preispositionen ohne eigenes `price_year` dauerhaft das aktuelle Kalenderjahr für die Produktionsliste verwenden.
- Ob Standardangebote künftig Produktionszeilen übernehmen dürfen. Bis zu einer neuen Entscheidung bleibt die bestehende Sperre ohne stille Teilübernahme.

Eine eigene Duplizierfunktion für Kalkulationen existiert im Produkt nicht. Persistenz wird über Speichern, Wiederöffnen und Bearbeiten nachgewiesen.
