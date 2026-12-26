# CRM-Import – Ist-Stand, PO-Anleitung, Nachprüfung

**Stand:** 2026-12-26 nachmittags · PO-Import schreibfrei nachgeprüft  
**Weg:** reguläre Staging-Oberfläche, PO-CRM-IMPORT-PATH-1  
**Kein Import durch Cursor. Kein eigener Transfermechanismus.**  
**Nachweis:** [`07-crm-import-nachpruefung.md`](07-crm-import-nachpruefung.md)

---

## 1. Aktueller Ist-Stand Staging

| Item | Wert |
|---|---|
| CRM-Accounts | **3500** |
| Provisional | **0** |
| Imports | **5** |
| Letzter angewandter Import | ID 5 · `applied` · 26.12.2026 13:30:28 UTC |
| Datei des letzten Applies | `Acc Meridian_Dispotool-2026-12-26-08-00-04.csv` |
| SHA256 des Applies | `d8651907e10b8698e08be202148c402aefa03a37297847987fb2ff7789248800` |
| Zeilen Apply | 3499 gültig · 0 Fehler · 0 Warnungen |
| Wirkung | 14 neu · 15 neue Version · 3470 unverändert |
| Vorheriger Apply | Import 3 · 02.12.2026 09:27:51 UTC · historisch erhalten |
| Import 4 | `validated`, nicht angewandt · 261 blockierende Fehler |
| Imports 1 und 2 | `validated`, nicht angewandt · historisch |
| Konflikte | **0** |

Vor dem PO-Import: 3486 Accounts · 3 Imports. Nachher: 3500 Accounts.

---

## 2. Kurzanleitung für den PO

Der Import vom 26.12.2026 ist erfolgt. Die Anleitung bleibt für spätere Läufe gültig.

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

Am 26.12.2026 erfüllt:

1. `crm_imports` hat Lauf 5 mit Status `applied` und `applied_at`.
2. Dateiname, SHA256, Zeilen-, Fehler- und Warnzahlen sind dokumentiert.
3. `crm_accounts` = 3500 = 3486 + 14 Neu.
4. `crm_conflicts` des neuen Laufs ist 0.
5. Provisional-Konten bleiben 0.
6. Users, Inventare, Logos, Preislisten, OA-Listen, Kalkulationen und Dispoaufträge sind unverändert.
7. Letzter vorheriger Apply vom 02.12.2026 bleibt historisch erhalten.
8. Kein MDT-Apply, kein zweiter Importmechanismus.

Phase 4 ist fachlich ACCEPTED. CRM-Import 5 und vollständige Staging-Stammdaten bleiben unverändert. Kein erneuter Import.
