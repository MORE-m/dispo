# CRM-Import – Ist-Stand, PO-Anleitung, Nachprüfung

**Stand:** 2026-12-26 · schreibfrei erneut bestätigt, kein neuer Import  
**Weg:** reguläre Staging-Oberfläche, PO-CRM-IMPORT-PATH-1  
**Kein Import durch Cursor. Kein eigener Transfermechanismus.**  
**Phase 4 bleibt offen, bis der PO den Import nachweist.**

---

## 1. Aktueller Ist-Stand Staging

| Item | Wert |
|---|---|
| CRM-Accounts | **3486** |
| Provisional | **0** |
| Imports | **3** |
| Letzter angewandter Import | ID 3 · `applied` · 02.12.2026 09:27:51 UTC |
| Datei des letzten Applies | `Acc Meridian_Dispotool-2026-12-02-08-00-17.csv` |
| SHA256 des Applies | `e6cece7b7c25a55c5e0c9c1dd6e19f45c468d3dd9006a85f9c44649805470da6` |
| Zeilen Apply | 3485 gültig · 0 Fehler · 0 Warnungen |
| Imports 1 und 2 | `validated`, nicht angewandt · dieselbe Quelldatei anderer Prüfsumme · je 260 Fehlerzeilen |
| Konflikte | **0** |

Accounts 3486 gegenüber 3485 Apply-Zeilen: ein zusätzlicher Bestandskonto-Unterschied aus der Staging-Historie, kein neuer Import.

Eine spätere Readiness-Datei vom 05.12.2026 ist **nicht** importiert.

---

## 2. Kurzanleitung für den PO

Voraussetzung: Admin-Login auf `https://staging.dispo.more-marketing.de`. Frisches Staging-Backup empfohlen, eigenes PO-GO.

1. Administration öffnen, dann **Salesforce-CSV importieren**  
   Direkt: `/administration/crm/import`
2. Geprüfte UTF-8-CSV mit Semikolon wählen. Pflichtspalten:  
   `Accountname`; `Meridian-ID`; `Account-ID`; `Rechnungs-E-Mail`; `Account-Datensatztyp`
3. **Hochladen und prüfen**. Es wird noch nichts angewandt.
4. Vorschau lesen:
   - gültige Zeilen, Fehlerzeilen, Warnungen
   - geplant: Neu / Unverändert / Neue Version / Konflikte / Auto-Zuordnung / Mehrdeutig
   - blockierende Fehler müssen **0** sein, sonst bleibt **Import anwenden** gesperrt
5. Nur wenn die Vorschau fachlich stimmt: **Import anwenden**. Bei HTTP 409 hat sich Bestand oder Vorschau geändert; erneut prüfen, nicht blind wiederholen.
6. Nach Erfolg Status `applied` und die Abschlusszahlen notieren.

Erlaubte Datensatztypen: `Account KUNDE`, `Account GESELLSCHAFTER`, `Account SONSTIGE`, `Account AGENTUR`. Unbekannte Typen blockieren. Adressen werden weder erfunden noch geleert.

Testdateien, Dubletten und ungeprüfte Echtdaten nicht anwenden.

---

## 3. Kriterien der schreibfreien Nachprüfung

Nach dem PO-Import, ohne Schreibzugriff:

1. `crm_imports` hat einen neuen Lauf mit Status `applied` und `applied_at`.
2. Dateiname, SHA256, Zeilen-, Fehler- und Warnzahlen stimmen mit der PO-Notiz überein.
3. `crm_accounts` entspricht dem erwarteten Bestand nach Neu/Unverändert/Neue Version.
4. `crm_conflicts` des neuen Laufs ist 0 oder jeder Konflikt ist fachlich erklärt.
5. Provisional-Konten sind nicht unerwartet angestiegen.
6. Users, Inventare, Logos, Preislisten, OA-Listen, Kalkulationen und Dispoaufträge sind unverändert, soweit der Import sie nicht betreffen darf.
7. Letzter vorheriger Apply vom 02.12.2026 bleibt historisch erhalten.
8. Kein MDT-Apply, kein zweiter Importmechanismus.

Erst nach dieser Nachprüfung kann der PO Phase 4 fachlich bewerten. Cursor setzt Phase 4 nicht ACCEPTED.
