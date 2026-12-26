# Restore-Freigeber – ursprünglicher Fehler `email_verified_at`

**Stand:** 2026-12-26  
**Umgebung:** isolierte Restore-Kopie, nicht Live-Staging  
**Live-Users danach:** weiter 3  

---

## 1. Zweck

Für Vier-Augen- und Restnachweise auf der Restore-Kopie braucht es einen zweiten Freigeber. Live-Staging hat nur Admin-Konten. Der Zweitfreigeber darf nur auf der Kopie entstehen.

---

## 2. Ursprünglicher Fehler

Die Tabelle `users` hat lokal und auf Staging **keine** Spalte `email_verified_at`:

`id, name, email, role, discount_limit_percent, can_special_approve, can_view_dispo_orders, is_active, password, remember_token, created_at, updated_at`

Der erste Restore-Freigeber-Lauf hat das Konto mit `email_verified_at` angelegt, analog zu einem Laravel-Default. Die Datenbank hat den Insert abgelehnt. Es entstand kein brauchbares Zweitkonto. Die Restore-Abnahme war damit unterbrochen, nicht fachlich gescheitert.

Das ist ein Lauf-/Skriptfehler der Nachweisführung, kein Staging-Produktfehler und keine fehlende Login-Spalte im laufenden System.

---

## 3. Korrektur

Das Konto wurde danach **ohne** `email_verified_at` auf der Restore-Kopie angelegt. Die Restore-Abnahme ist anschließend durchgelaufen:

- Rechnung per Ende Variante B inkl. manueller Abweichung, Persistenz nach Flight-Änderung, Jahreswechsel
- Revision inkl. Produktionsposition
- AT-11 Menge 0 und Pin nach Preisänderung

Nachweis: Restore-Kopie `dispo_staging_accept_hotfix_20261226` hat Users **4**. Live-Staging hat weiter Users **3**.

---

## 4. Abgrenzung

- Live-Staging wurde für den Freigeber nicht beschrieben.
- Kein Mitarbeiterkonto.
- Der Fehler wird nicht als offener Produktblocker geführt.
