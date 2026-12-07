# Rollen- und Berechtigungsprüfung (final)

Verträge: `User::canAccessCalculations`, `canAccessAdministration`, AUTH-007 / PO-BLP403A-1.

## Finaler Harness (Gate B korrigiert)

| Rolle | Erwartung | Ergebnis |
|---|---|---|
| sales | Calc/Dispo allow; Admin-Benutzer deny | PASS |
| disposition | Calc/Dispo allow; Admin deny | PASS |
| product_management | Standardangebote allow; **Calc deny 403** | PASS |
| management | Calc/Dispo/**Administration allow** | PASS |
| admin | Administration/Calc/Dispo allow | PASS |

## Finaler Browser

| Fall | Ergebnis |
|---|---|
| disposition / pm ohne Admin-Nav | PASS |
| management mit Administration | PASS (Vertrag) |
| admin mit Administration | PASS |

## Korrekturhistorie

- Früherer Harness-FAIL „PM allow /kalkulationen“: **Fehlklassifikation** – Vertrag verbietet Calc für PM.
- Früherer Browser-FAIL „Management sieht Administration“: **Fehlklassifikation** – `canAccessAdministration` erlaubt Management.
- Keine Produktberechtigung geändert; Tests korrigiert und erneut ausgeführt.
