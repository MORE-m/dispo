# CRM-Import-Nachprüfung – 2026-12-26

**Auftrag:** PO-GO CRM-Import-Nachprüfung und Phase-4-Abschluss  
**Methode:** Staging nur gelesen. Kein erneuter Import. Keine Datenkorrektur.  
**Release:** `abe1601774bf2749b9ca117a33c74b54849569b5` · Migrationen **90**  
**Phase 4:** technisch vollständig nachgewiesen · zur PO-Abnahme bereit · **nicht** ACCEPTED  
**Phase 5:** weiter `IN_PROGRESS` · **nicht** ACCEPTED  
**Phase 6:** **nicht** freigegeben  

Keine Kunden-, E-Mail- oder Salesforce-IDs in diesem Nachweis.

---

## 1. Importnachweis

Bisheriger Referenzstand vor dem PO-Import: **3486** Accounts · **3** Imports · letzter Apply **02.12.2026**.

| Feld | Ist 26.12.2026 nachmittags |
|---|---|
| Import-ID | **5** |
| Dateiname | `Acc Meridian_Dispotool-2026-12-26-08-00-04.csv` |
| SHA256 | `d8651907e10b8698e08be202148c402aefa03a37297847987fb2ff7789248800` |
| Dateigröße | 249800 Bytes |
| Gespeicherte Datei | SHA256 identisch zur Prüfsumme und zur lokalen PO-Datei gleichen Namens |
| Importzeitpunkt | Upload 13:30:04 UTC · Validierung 13:30:05 UTC · Apply **13:30:28 UTC** / 14:30:28 Europe/Berlin |
| Status | `applied` |
| Anwender | User 1 · Admin |
| Importierte Zeilen | **3499** gültig · 0 Fehler · 0 Warnungen |
| Neu angelegte Accounts | **14** · IDs 3507–3520 |
| Aktualisierte Accounts | **15** neue Stammdatenversionen |
| Unveränderte Accounts | **3470** |
| Fehler / Warnungen / Konflikte | 0 / 0 / 0 |
| Auto-Matches | 0 |
| Nachtrag Kalkulation / Dispo | 0 / 0 |
| CRM vorher | **3486** |
| CRM nachher | **3500** · 3486 + 14 |
| Provisional | **0** |
| Versionen gesamt | 3515 · davon 29 aus Import 5 (14 Neu + 15 neue Version) |
| Audit | `crm_import.applied` id 4080 · 14× `crm_account.imported` · 15× `crm_account.version_created` |

Kontrollrechnung Apply: 14 + 15 + 3470 = 3499.

Die CSV enthält 3760 Datensätze plus Kopf. 261 Leerzeilen überspringt der Parser. Übrig bleiben 3499 gültige Zeilen. Account-IDs der befüllten Zeilen: Länge 18, keine Duplikate. Datensatztypen der gültigen Zeilen: `Account KUNDE` 3109 · `Account AGENTUR` 361 · `Account SONSTIGE` 22 · `Account GESELLSCHAFTER` 7.

### Vorlauf ohne Apply

Import **4** um 13:28:04 UTC: dieselbe Dateibezeichnung, andere Prüfsumme `024ac718c10e8f9db03a00565054174041d72cef1c36ab21fdfbe98a662ae3a9`, 3760 Zeilen, 261 blockierende Fehler, Status `validated`, **nicht** angewandt. Entspricht dem bekannten Muster vom 02.12.2026.

Import **3** vom 02.12.2026 bleibt historisch `applied`. Imports 1 und 2 bleiben `validated`.

---

## 2. Bestandsschutz

Schreibfrei nach dem Apply. CRM-Änderungen sind auf den Import beschränkt.

| Bereich | Ist nach Import | Bewertung |
|---|---|---|
| Kalkulationen | 6 · keine `updated_at` nach 13:30:04 UTC | unverändert |
| Dispoaufträge | 10 · keine `updated_at` nach 13:30:04 UTC | unverändert |
| Snapshots | 53 · letzte Anlage 12:15:28 UTC | unverändert |
| Historische Kundenzuordnung | K-51 / DA-51-01 / DA-27-01 weiter Versionen 772, 1391, 1608, 3365 aus Import 3 | unverändert |
| Geschützte Vorgänge | K-23 / K-27 / K-28 `lock_version=1`, `updated_at` 17.12. | unverändert |
| Inventare / Logos | 14 / 14 · SHA256 lokal = Staging | unverändert |
| Werbemittel | 44 · `updated_at` max 18.12. | unverändert |
| Preislisten / Items | 17 / 1074 | unverändert |
| Produktionspreislisten | 17 | unverändert |
| Influencer | 10 · Zuordnungen 11 / 10 | unverändert |
| Social-Preislisten | 47 · 44 active / 3 archived | unverändert |
| Booster | 13 · 11 active / 2 draft | unverändert |
| Policies | 23 | unverändert |
| OA-Listen S7 | 4/5 archived 41 · 6/7 active 6 | unverändert |
| Benutzer / Rollen | 3 · zwei aktive Admins, ein inaktiver Admin | unverändert |
| Nummernkreis Kalkulation | `last_seq=51` · `updated_at` 12:15:24 UTC vor dem Import | unverändert |
| Merge-Konto | Account 1 → 3479 seit 12.12.2026 | nicht durch diesen Import |

Die 15 neuen Stammdatenversionen betreffen bestehende CRM-Accounts. Keiner dieser Accounts ist in den aktuellen Staging-Kalkulationen oder Dispoaufträgen referenziert.

---

## 3. Bewertung

Der reguläre PO-Import ist schreibfrei nachgewiesen. Phase 4 ist damit **vollständig technisch nachgewiesen** und **zur PO-Abnahme bereit**. Cursor setzt Phase 4 nicht ACCEPTED.

Phase 5 bleibt offen wegen AT-11-Reopen und der formalen PO-Abnahme. Phase 6 bleibt nicht freigegeben.

---

## 4. STOP

Kein erneuter CRM-Import. Keine Datenkorrektur. Keine Testdatenlöschung. Kein Deployment. Kein MDT-Apply. Phase 4 und Phase 5 nicht ACCEPTED. Phase 6 nicht freigegeben.
