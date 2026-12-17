# PO-GO Phase-5 Final Closure – Abschlussbericht A–L

**Datum:** 2026-12-17  
**Staging-Release:** `e96ca6ab3e8c67a0ebf1b2975c41c7ec08fdf2fb`  
**DB:** `spn26jz7_dispo_staging`  
**Isolatkopie:** `dispo_p5_final_closure_20261217`  
**Frisches Backup:** `fresh-staging-20261217T130805Z-p5-final.sql` SHA256 `720ae704…`  
**Masterplan:** `1.9.19`  
**Formale PO-Abnahme / Phase 6:** **nicht** erteilt.

---

## A. Erklärung 86 / 87 Migrationen

| Quelle | Count | Inhalt Migration 87 |
|--------|------:|---------------------|
| GitHub `main` / Release-Tarball `e96ca6ab` | **86** | Datei **nicht** enthalten |
| Staging `migrations`-Tabelle | **87** | `2026_12_17_111500_backfill_inventory_logo_paths_mat_core` Batch 5 |
| Staging Document-Root `database/migrations/` | **87** Dateien | Datei am 17.12. 11:15 manuell nachgezogen |
| Release-Tree `/files/.../releases/e96ca6ab…/` | **ohne** Mig 87 | `MIG_IN_RELEASE_TREE=no` |
| Branch `chore/inventory-sender-logos` Commit `136af9c8` | enthält Mig 87 | noch nicht in `main` |
| Lokal `dispo_mat_core` | **87** | bereits angewandt (Batch 13) |

**Schemawirkung:** kein DDL – nur `UPDATE inventories.logo_path` für 14 Codes.  
**Bewertung:** dokumentierter Drift Release-SHA vs. Migrationscount; **kein Blocker** für Calculator; kein eigenmächtiges Löschen/Ergänzen von Migrationseinträgen.  
`DEPLOY_STATUS.txt` nennt noch `migrations=86` (veraltet gegenüber DB).

---

## B. Social-Standardpreis-Nachweis (Isolatkopie)

PO hat Listen auf Staging **bereits aktiviert** (44 active / 3 archived). Cursor aktivierte auf Staging nichts.

| Check | Ergebnis |
|-------|----------|
| Metadaten Influencer Finn Post/Story/Reel 200/200/400 | PASS |
| Christian Post 2500; Lilly nur auf ROCK; Melli auf CARAVAN | PASS |
| Allgemeiner FB-Post RH 500 | PASS |
| Booster-Standardlisten | 0 – MISSING_CONFIG |
| Unabhängige Aktivierung Finn/Christian Rev.2 auf Isolat | PASS (Preise stabil, Vorgänger archived) |
| Save admin_list Finn → K-2026-00028, Dispo DA-…-28-01 | PASS |
| Individuelles Überschreiben 275 bei list 200 | PASS |
| Unabhängige Christian-Liste 2500 | PASS |
| Hist. K-23 / K-27 nn unverändert | PASS |
| Unit Booster-Preserve + SocialMediaHttpRoundtrip 5/5 | PASS |

---

## C. Aktivierungsvorschau PO-Preislisten

Siehe `social/11-aktivierungsvorschau.md` (vollständige Tabelle).  
Konfigurationshinweise: Tippfehler „Reek“, Medium/Name-Mismatch Liste 46, Liste 49 Video vs. Reel, keine Booster-Standards.

---

## D. S7-PO-04 Soll/Ist + Entscheidungsvorlage

Siehe `s7/S7-PO-04-entscheidungsvorlage.md`.

- Je Liste 4 (2026) / 5 (2027): **6 Required + 35 Extra**, 0 Missing.  
- Extra = nicht buchbare Inventare (keine aktive OA-Rule), keine Calc-Pins auf list id.  
- `assertActivatable` fail-closed (35 Fehler) – erwartet.

---

## E. Isolierte OA-Lösungsprobe (Option 1)

| Schritt | Ergebnis |
|---------|----------|
| Draft 2027 Rev.2 nur 6 Required-Paare, Preise 1:1 | PASS |
| `assertActivatable` Draft | PASS |
| Activate → Liste 6 active, Liste 5 archived (41 Items erhalten) | PASS |
| Pre-Stream weiterhin 56 / Min 14 | PASS |
| Hist. Calc nn unverändert | PASS |
| 2026 Liste 4 weiter active / assert FAIL | analoge Bereinigung nötig |

**Empfehlung:** PO-GO Option 1 für **beide** Jahre; Staging unverändert bis GO.

---

## F. AT-01…21 Traceability

Siehe `at-matrix/AT-01-21-traceability.md`.  
Keine neuen Produktbugs. Ergänzungsbedarf nur optional (Festpreis-Settlement-Stichprobe, Multi-Medium-Rabatt).

---

## G. Verbleibende Produkt-/Prozessblocker

1. **S7-PO-04** – Entscheidung + operative bereinigte Revisionen (Staging STOP bis GO)  
2. **Phase-4 CRM** – PO-Import-Nachweis unvollständig (siehe I)  
3. **UI-STALE-01** – OPEN abgegrenzt  
4. **Booster-Standards** – fachliche Lücke (0 Listen), kein Produktbug  
5. **Phase 5 formale ACCEPTED / Phase 6** – ausstehend  

Kein neuer unbegründeter Produktfix in diesem Lauf.

---

## H. UI-STALE-01 und Booster-Regression

| Thema | Status |
|-------|--------|
| Booster-Clear im React-Workflow | **nicht reproduziert**; CDP ohne `onChange` erklärt Altbefund |
| Unit `bewahrt individuellen Line-Booster…` | PASS (9/9) – Review-PR |
| UI-STALE-01 | **OPEN** (Debounce erwartet; kein persistenter Stale; kein Fix) |

---

## I. CRM (schreibfrei)

| Feld | Wert |
|------|------|
| crm_accounts | 3486 |
| crm_imports | 3 |
| Import 1/2 | `validated`, 3745 rows (02.12.) |
| Import 3 | `applied`, 3485 rows (02.12.) |

Kein neuer PO-Import seit Cutover nachweisbar. Phase 4 bleibt offen. Cursor importiert/bereinigt nicht.

---

## J. Testdatenbereinigung und Bestandsschutz

| Schutz | Ist |
|--------|-----|
| Frisches Backup + Restore-Nachweis Isolat | PASS (87 Mig, 10 Inf, 47 Social, 3486 CRM) |
| K-23 / DA-23 | geschützt |
| K-27 / DA-27 (`campaign=aaaa`) | **PO/fremd** – nicht gelöscht |
| Cursor-Tests | nur Isolatkopie `PHASE5-FINAL-*`; Staging unverändert gelassen |
| CRM / Users / Logos / Policies / Nummernkreise | geschützt |
| mat_core | keine Auftragsschreiboperationen (Bestand hatte bereits Mig 87) |

Staging-Testdaten-Cleanup der Isolat-Markierungen: n/a (nur lokal). Vor UAT: K-27 Klärung durch PO.

---

## K. Review-PR, CI, Masterplan

- Review-PR: Docs Final Closure + Booster-Preserve-Test + Masterplan **1.9.19**  
- Kein Merge / Deploy ohne neues GO  
- Keine Dumps/CRM/Preise in GitHub  

---

## L. Phase-5-Abnahmevorlage → Phase 6

| Gate | Soll | Ist |
|------|------|-----|
| Social-V2 Kern + Standardpreis | PASS | PASS (Listen active + Isolat) |
| OA-TKP 56+25→81 | PASS | PASS (Vortag) |
| Positionsrabatt Referenz | PASS | PASS (Vortag) |
| AT-01…21 Traceability | PASS | PASS (keine neuen Bugs) |
| S7-PO-04 | Entscheidung/Fix | OPEN (Vorlage + Isolat PASS) |
| CRM Phase 4 | ACCEPTED | OPEN |
| UI-STALE-01 | geklärt oder akzeptiert | OPEN abgegrenzt |
| Bestandsschutz | PASS | PASS |

**Voraussetzungen Phase 6:** (1) PO-Abnahme Phase 5, (2) S7-Entscheidung umgesetzt oder bewusst akzeptiert, (3) CRM-Nachweis, (4) UAT-Testdatenbereinigung inkl. K-27-Klärung, (5) kein Deploy ohne GO.

**STOP:** Keine PO-Listen-Aktivierung durch Cursor, keine OA-Item-Löschung, kein CRM-Import, kein MDT-Apply, kein Merge/Deploy, keine Mitarbeiterkonten.
