# PO-PRE-UAT-UX-03 – Fachliche Korrekturen aus dem PO-Staging-Test

**Status:** Verbindliche PO-Entscheidungen; PR #332 gemergt `578d6bbc`; Staging 93 Migrationen; fachliche Phase-5-Abnahme offen  
**Stand:** 31.12.2026  
**Bezug:** PO-SPOT-INDEX-1, PO-BLP502-1, DISPO-UX-02 PERIOD, BL-P4-02d Festpreis, ergänzende Produktionsfreigabe, PRO-01 bis PRO-09  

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
- Fehlende Produktionspreislisten sperren die Media-Kalkulation nicht. Fehlt eine aktive Liste, darf Spotproduktion individuell vereinbart werden.
- Fehlende Produktionspreise werden nicht erfunden und nicht automatisch auf 0,00 gesetzt.
- Methoden- oder Settlementwechsel entfernen vorhandene Produktionszeilen nicht stillschweigend.
- Inventar-, Werbemittel- oder Preisjahrwechsel prüfen Produktionspreisbindungen neu; es gibt keinen stillen Preislisten-Fallback.

## UX03-06 – Finale verbindliche Produktionsentscheidungen PRO-01 bis PRO-09

Diese Entscheidungen ersetzen entgegenstehende frühere Einschränkungen, einschließlich der fail-closed-Regel für `spot_production` ohne Preisliste und der bisherigen Sperre für Produktionsleistungen in Standardangeboten.

- **PRO-01:** Verkäufer dürfen Produktionsleistungen auch ohne vorhandene Produktionspreisliste individuell bepreisen. Das gilt ausdrücklich auch für den Typ `spot_production`.
- **PRO-02:** Für Online Audio, Podcast und Events können optional eigene Produktionspreislisten im Admin angelegt werden. Produktionspreislisten bleiben optional. Operative Preise werden durch diesen Auftrag nicht angelegt oder geschätzt.
- **PRO-03:** Freie Positionen erhalten ein ausdrücklich ausgewähltes und dauerhaft gespeichertes Preisjahr. Das aktuelle Kalenderjahr darf für neue Positionen als sichtbare Vorauswahl angeboten werden, wird aber beim Wiederöffnen oder Jahreswechsel nicht neu bestimmt. Historische freie Positionen ohne eindeutiges Preisjahr werden nicht spekulativ zugeordnet.
- **PRO-04:** Standardangebote dürfen Produktionsleistungen enthalten. Bei Übernahme in eine neue Kalkulation werden Standardpreise anhand des Preisjahres neu aufgelöst; individuell vereinbarte Preise müssen bestätigt oder bearbeitet werden. Es gibt keine stillen Preisänderungen und keine stille Teilübernahme ohne Produktion.
- **PRO-05:** Die bestehenden Social-Media-Produktions- und Zusatzkostenarten bleiben erhalten: Social-Media-Produktion, Influencer-Produktion, Fremdkosten und Sonstiges.
- **PRO-06:** Individuelle Produktionsleistungen sind bei sämtlichen freigegebenen Werbemitteln möglich.
- **PRO-07:** Individuell vereinbarte Produktionskosten ohne Preisliste sind nicht rabattfähig.
- **PRO-08:** Individuell vereinbarte Produktionskosten ohne Preisliste sind nicht AE-fähig.
- **PRO-09:** Bei Abweichungen von vorhandenen Produktionslistenpreisen bleiben die bestehenden Sonderfreigaberegeln erhalten. Ein Wechsel der Preisquelle darf die Sonderfreigabe bei derselben Produktionsart nicht umgehen.

Preisquellen werden nachvollziehbar unterschieden:

- hinterlegter Standardpreis (`list`)
- Abweichung vom Standardpreis (`list_override`)
- individuell vereinbarte Produktionsleistung ohne Preisliste (`individual`)

Mehrdeutige oder fehlerhafte aktive Preislisten bleiben fail-closed. Individuelle Preise dürfen Stammdatenfehler nicht umgehen. Fehlende Listen erzeugen keine fiktive Preisliste und keine automatische Nullpreisberechnung.

Social-Zusatzkosten bleiben die Typen `social_media_production`, `influencer_production`, `external_costs` und `other`.

Eine eigene Duplizierfunktion für Kalkulationen existiert im Produkt nicht und ist nicht Bestandteil dieses Auftrags. Persistenz wird über Speichern, Wiederöffnen und Bearbeiten nachgewiesen.
