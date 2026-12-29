# PO-PRE-UAT-UX-03 – Fachliche Korrekturen aus dem PO-Staging-Test

**Status:** Verbindliche PO-Entscheidungen für diesen Korrekturauftrag; Umsetzung auf Feature-Branch; kein Merge ohne PO-GO  
**Stand:** 29.12.2026  
**Bezug:** PO-SPOT-INDEX-1, PO-BLP502-1, DISPO-UX-02 PERIOD, BL-P4-02d Festpreis  

Dieser Auftrag ändert keine vom PO gepflegte Spotlängenindexstaffel 2027 und erfindet keine Index- oder Produktionswerte.

## UX03-01 – Produktionskosten in der Live-Kalkulationsübersicht

Die rechte Live-Übersicht weist Media und Produktion getrennt aus. Einzelne Produktionsleistungen erscheinen mit Bezeichnung, Menge und serverseitigem Betrag. Das Gesamtinvestment verwendet den bereits aggregierten Serverwert `nn_invest`. Media-N/N und Produktions-N/N kommen aus `media_nn_invest` und `production_nn_invest`. Das Frontend addiert Produktion nicht erneut zum Gesamtinvestment.

## UX03-02 – Produktion bei Festpreis

Produktionskosten sind für bereits produktionsberechtigte Profile zulässig, wenn Festpreis gewählt ist. Der Scope bleibt Spot Classic × Durchschnitt. Kalender, Erst-/Letztplatzierung, Single-Spot und andere Werbemittel bleiben ohne pauschale Produktionsfreigabe.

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
