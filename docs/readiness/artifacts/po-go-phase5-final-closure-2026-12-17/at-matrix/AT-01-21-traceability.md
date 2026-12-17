# Traceability AT-01…AT-21 (Phase-5 Closure)

**Stand:** 2026-12-17  
**Release:** `e96ca6ab3e8c67a0ebf1b2975c41c7ec08fdf2fb`  
**DB:** `[STAGING_DB]` (Migrationen 87)  
**Katalog:** `docs/test-und-abnahmekatalog.md` (Mindestabnahme AT-01…AT-21)  
**Kein Code-, kein Staging-Schreibzugriff.** Keine erneute 285er-Browserabnahme.

## Bewertungsregel

| Status | Bedeutung |
|---|---|
| `FULLY_EVIDENCED` | Die **Katalogerwartung** ist durch einen dazu passenden Nachweis belegt (Test im Release-Stand, frühere PO-Abnahme und/oder Staging-Browser 17.12.). Ein nicht wiederholtes Staging-Replay allein ist keine Lücke. |
| `NEEDS_SUPPLEMENT` | Es gibt Belege, die Erwartung ist aber nur teilweise getroffen oder Phase 5 hat genau diesen Workflow offen gelassen. |
| `ACTUAL_BUG` | Auf `e96ca6ab` reproduzierter Produktfehler. |
| `MISSING_CONFIG` | Fachlich blockiert, weil Staging-Konfiguration fehlt, draft oder fail-closed ist. |

Phase 5 bleibt `IN_PROGRESS` (Masterplan 1.9.19). „AT-Rest OPEN“ heißt: nicht erneut auf Staging gespielt, nicht „Test rot“.

**Nummern:** WP-P2-07 `at-coverage.md` verwendet **andere** AT-IDs als der Katalog. Unten gilt nur der Katalog. Querbezug im Abschnitt Schwerpunkte.

## Wiederverwendete Nachweise

- Staging-Closure: `docs/readiness/artifacts/po-go-phase5-acceptance-closure-2026-12-17/00-abschlussbericht-A-O.md`
- Staging-Deploy: `docs/readiness/artifacts/po-go-staging-phase5-2026-12-17/00-abschlussbericht-A-O.md` (Post-Merge-CI `49897362986` SUCCESS)
- WP-P2-07: Harness **80/80**, Browser **15/15**, SHA `bbaae887`, PO-Freigabe 06.12.2026, Phase 2/3 lokal `ACCEPTED`
- Pre-UAT #306–#311 MERGED (`6a62e17e`); PO-09 Closure 10.12.2026
- Social-V2 lokal 16.12.; Staging-Kern 17.12. PASS (N/N [REDACTED])

## Matrix

| AT | Katalogerwartung | Status | Kurzbeleg | Staging 17.12. | Was fehlt |
|---|---|---|---|---|---|
| AT-01 | Mo–Fr, zwei Zeiträume, Summe der Zeitraumssummen, Index/Rundung unverändert | `FULLY_EVIDENCED` | `SpotClassicAverageAcceptanceHardeningTest::test_at_01_two_mo_fr_ranges_with_surcharge_and_index_persist` (462,00 + 346,50 = 808,50, Index 105). Zusatzbeleg ein Zeitraum: WP Harness/Browser 33.600 / Media-N/N 22.848 / Gesamt 23.448 | nicht erneut | nichts an der Katalogformel. Kein Zwei-Zeitraum-Browser auf Staging |
| AT-02 | Planer Mo–Fr/Sa/So; Datum = Tagesgruppe; Zellenpreis; ein Preisjahr | `FULLY_EVIDENCED` | `SpotClassicCalendarCalculationTest` (`test_sa_and_so_day_group_prices`, Jahresvertrag fail-closed, Dispo-Snapshot stabil). WP-Zelle 6.048. PR #58, Katalog BL-P4-02b | nicht erneut | kein vollständiger Wochenmatrix-Browser auf Staging. WP-Persistenz lief über Spot-Repräsentant |
| AT-03 | Single 46 s nur Hinweis, 46 s und 100 s mit Index 95 berechenbar | `FULLY_EVIDENCED` | `test_at_03_long_single_spots_remain_calculable_with_index_95`. Hinweis: `resources/js/lib/spot-length-hint.test.tsx` (46 s → `SPT_010` nur bei Single-Profilen) | nicht erneut | nichts an der Katalogerwartung |
| AT-04 | Hauptspot + Allonge sichtbar; je Regel einzeln oder über Gesamtlänge. SPT-012 Tandem/Tridem | `FULLY_EVIDENCED` | `SpotClassicComponentsTest` (Allonge, `shared_total_length`). `TandemTridemCalculationTest` Tandem **600,00** / Tridem **760,00**, kein ×2/×3. PR #59, #61. WP-Preview PASS | nicht erneut | Abbinder SPT-013 laut Katalog bewusst offen, kein Phase-5-Befund |
| AT-05 | Trailer 20 s, +30 %, Zeitfenster; Sekundenpreis × 20 × 1,30; kein Spotlängenindex | `FULLY_EVIDENCED` | `SwfTrailerCalculationTest`: 10 × 2,00 × 20 × 1,30 = **520,00**, Index bleibt 100; gesetzter Index 105 wird verworfen (`546,00` nur Spot Classic). Pre-UAT UAT-12 Backend 780. PO-09 Admin-Screenshot Zeitschienen | Wizard nicht voll | Admin-Zeitenschienen-Workflow auf Staging nicht erneut durchgespielt (Formel ist belegt) |
| AT-06 | 10 % dann 5 % = 14,5 % effektiv; plus 10 % Auftrag = 23,05 %; nicht addiert | `FULLY_EVIDENCED` | `LayeredDiscountTest`: 1.000 → 855,00 / **14,5000 %**; mit 10 % Auftrag **769,50** (= 23,05 % Nachlass). Staging gleicher Pipeline: 10.000 × 0,80 × 0,90 = **7.200** (K-2026-00026 / DA-2026-00026-01), danach bereinigt | PASS (Referenz 7.200, 1 Position) | ≥3 rabattfähige Medien / 2 Medien gleiches Inventar laut Phase-5-Bericht offen; nicht die Katalogformel |
| AT-07 | 15 % AE nur auf AE-fähiger Basis, nach Rabatt | `FULLY_EVIDENCED` | `LayeredDiscountTest::test_ae_applies_after_all_discounts_with_existing_rounding` (N/N 654,08, AE 115,43) und `test_non_ae_eligible_amounts_skip_ae`. Social-Fall Staging: AE 0 | nicht als Mischfall | kein Staging-Browser mit gemischten AE-fähigen und nicht AE-fähigen Zeilen |
| AT-08 | Targeting additiv, Mengen stimmen. V1: ohne Plattformauswahl (OA-005/006 = Future) | `FULLY_EVIDENCED` | Staging MORE-Kombi Online Audio / Pre-Stream: Basis-TKP 56 + DMP 25 → Final **81** / Media **8.100**, Entfernen → 56 / 5.600, Save/Reopen/Dispo DA-2026-00025-01. WP früher 100.000 × 56 = 5.600. CI TKP-E2E | PASS | Plattformteil bewusst Future. S7-PO-04 blockiert MDT-Activate (~35 Extra-Paare), nicht diesen Rechenfall |
| AT-09 | Unter effektivem Mindest-TKP speicherbar; Sonderfreigabe vor Disposition. OA-003 Festpreis immer Sonderfreigabe | `NEEDS_SUPPLEMENT` | Feature `PoCalcTkp1c1UnderMinApprovalTest`, `PoCalcTkpOa0031ApprovalTest`. Katalog: OA-003 abgeschlossen 12.11.2026, NATIVE-5 15.11.2026. Staging 17.12. war **über** Mindest-TKP (Mindest 14, Final 81) | nur Normal-TKP | Unter-Mindest-TKP und OA-Festpreis-Sonderfreigabe nicht im Staging-Browser |
| AT-10 | Story/Reel/Booster: Unterpositionen, Medien- und Boostertrennung, initial kein Rabatt/AE | `FULLY_EVIDENCED` | Staging: Post [REDACTED] + Booster [REDACTED], zweite Zeile Story, Booster bleibt [REDACTED], N/N **[REDACTED]**, Save/Reopen K-2026-00024, Dispo DA-2026-00024-01, AE/Rabatt 0. Engine S4 Unit 6/6. Booster-Clear nicht reproduziert (CDP, kein Produktbug). **Final Closure:** PO aktivierte Listen (44 active); Isolat Standardpreis INF-B / INF-A [REDACTED] + Dispo PASS | PASS Kern + Isolat Standardpreis | SOC-V2-T01…20 nicht komplett. Booster-Standardlisten weiterhin 0 |
| AT-11 | Produktion Menge 0, regulär und Sonstiges; Preislistenpin; reguläre Überschreibung nur mit Begründung/Freigabe | `NEEDS_SUPPLEMENT` | `SpotProductionBlP502aTest`: Menge 0 speicherbar, Pin überlebt Admin-Preisänderung, Dispo-Zeile S. WP-Browser Produktion 600 in 23.448. Phase-3 lokal: 8 Produktionspreise 2027 | nicht erneut | PRO-005 (Überschreibung regulär nur mit Begründung/Sonderfreigabe, Typ Sonstiges) in den gelesenen Artefakten kein eigener Abnahmefall |
| AT-12 | Ersteller kann eigene Freigabe nicht erteilen; andere berechtigte Person kann | `FULLY_EVIDENCED` | `DispoOrderApprovalTest::test_creator_cannot_decide_even_as_admin`, `test_other_sales_can_approve_regular_order`. WP-Rollen 5/5 lokal | nicht erneut | keine Mitarbeiter-Rollenläufe auf Staging (nur Staging-Admin-Login) |
| AT-13 | Aktive Kundenbestätigung bei `at_disposition` archivieren → `draft`, Zyklus neu, Historie und Audit bleiben | `FULLY_EVIDENCED` | `DispoOrderCustomerConfirmationApprovalInvalidationTest::test_archive_active_cc_at_disposition_invalidates_to_draft_with_history_and_audit` | nicht erneut | kein Staging-Browser dieses Übergangs |
| AT-14 | Admin ändert Feldname und Preis; alter Vorgang unverändert; neuer Vorgang neue Version | `FULLY_EVIDENCED` | `DynamicFieldCalculationTest::test_ve_r_007_existing_calculation_keeps_old_snapshot_label_after_new_revision`. Preis: `test_admin_price_change_after_save_does_not_move_the_pin`. Dispo: `test_dispo_order_is_unchanged_after_master_data_update` | nicht erneut | kein Staging-Admin-Rename |
| AT-15 | Dieselbe Position in zwei getrennte Dispoaufträge; Kennzeichnung, erneute Auswahl, unabhängige Snapshots | `FULLY_EVIDENCED` | `CreateDispoOrderFromCalculationTest::test_multiple_orders_from_same_calculation_are_allowed`, `test_adopted_positions_are_reported`, `test_dispo_order_is_unchanged_after_calculation_update` | nicht erneut | kein Staging-Doppelübernahme-Browser |
| AT-16 | Ohne Upload nur mit Pflicht-Ausnahmegrund, ausdrücklich mitfreigegeben | `FULLY_EVIDENCED` | `DispoOrderCustomerConfirmationExceptionTest::test_exception_only_editable_in_draft_and_validates_reason`. `test_submit_blocked_without_upload_or_exception`. Katalog: BL-P8-02c / BL-P9-01a, PR #80 | nicht erneut | kein Staging-Upload-/Ausnahme-Lauf |
| AT-17 | Dispo-Rückfrage, Vertrieb antwortet; Pflichtnotizen, Historie, zurück zu „Liegt bei Disposition“ | `FULLY_EVIDENCED` | `DispoOrderSalesInquiryTest` (Ask/Answer, Audit, Status, keine Löschung). E2E-Zuordnung WP: `bl-p8-02b-sales-inquiry.spec.ts` | nicht erneut | kein Staging-Dialog. Mail = `log`, kein SMTP-Nachweis (bewusst) |
| AT-18 | Abschluss ohne Rechnungsmonat blockiert; Admin-Override nur mit Begründung und Audit | `FULLY_EVIDENCED` | `DispoOrderCompletionTest::test_invoice_end_missing_blocks_at18`, `test_admin_override_requires_reason_and_audits`. PR #76 | nicht erneut | kein Staging-Abschluss/Override |
| AT-19 | Storno nach Abschluss nur berechtigt, mit Begründung, Historie vollständig | `FULLY_EVIDENCED` | `DispoOrderCompletedReopenCancellationTest::test_at19_cancel_after_completed` plus Rollen-/Quellen-Negativtests. PR #77 | nicht erneut | kein Staging-Storno |
| AT-20 | Änderung, Download, Export, Kommentar protokolliert; reine Ansicht nicht | `NEEDS_SUPPLEMENT` | Teile: `dispo_order.comment.created` (`DispoOrderGeneralCommentTest`), Upload-Audit, SPT-008 Export-Audit, `AuditEventTest` Unveränderbarkeit, Header-Audit Kunde/Advisor | nicht erneut | kein Beleg, dass reine Ansicht **kein** Audit schreibt; Download/Export/Kommentar nicht als ein AT-20-Lauf |
| AT-21 | Fehlerhafte Preisimportdatei: Vorschau und Fehlerbericht, keine Teilaktivierung | `FULLY_EVIDENCED` | `PriceListImportFeatureTest`: invalid rows blockieren Confirm; Formel-Workbook erzeugt nichts; Happy-Path nur Draft, keine Auto-Aktivierung. BL-P4-01b | nicht ausgeführt | bewusst kein Staging-Import (wäre Schreibzugriff) |

**Zählung Katalog:** `FULLY_EVIDENCED` 18 · `NEEDS_SUPPLEMENT` 3 (AT-09, AT-11, AT-20) · `ACTUAL_BUG` 0 · `MISSING_CONFIG` 0 als AT-Status.

## Schwerpunkte (Phase-5-Checkliste)

WP-ID in Klammern, wo die Abnahme andere Nummern benutzt.

| Thema | Status | Kurzbeleg | Was fehlt |
|---|---|---|---|
| Spot Classic Average (WP-01) | `FULLY_EVIDENCED` | siehe AT-01 | Staging-Replay |
| Spot Classic Calendar (WP-02) | `FULLY_EVIDENCED` | siehe AT-02 | Staging-Wochenmatrix |
| Festpreis / N/N (WP-03) | `NEEDS_SUPPLEMENT` | PR #60; `SpotClassicFixedPriceSettlementTest`; WP Harness `fixed_price_nn` 10.000 bei Brutto 33.600 | Phase-5-Bericht: Festpreis **nicht** separat auf Staging. Kein Bug |
| Tandem/Tridem (WP-04) | `FULLY_EVIDENCED` | 600 / 760, siehe AT-04 | Staging-Browser; Abbinder offen |
| Single-Spot (WP-05) | `FULLY_EVIDENCED` | siehe AT-03 | Staging-Browser |
| SWF / Zeitschienen (WP-06) | `NEEDS_SUPPLEMENT` | Formel AT-05; UAT-11/12 PASS; PO-09 `browser/admin-swf-zeitschienen.png`; Staging-Route vorhanden | Voller Wizard-Zeitenschienen-Lauf auf Staging offen (Deploy-Bericht) |
| Native / Off-Air (WP-09/10) | `FULLY_EVIDENCED` | WP `free_price` ohne ×4/Index; Phase 2/3 lokal ACCEPTED. Nicht Katalog-AT-01…21 | Staging 17.12. nicht erneut. Kein Widerspruch |
| Sondersendung Variante C (WP-11) | `FULLY_EVIDENCED` | WP 4 Inventare; PR #302 MERGED. Nicht Katalog-AT | Staging nicht erneut |
| Barter / BAR-07 (WP-12/13) | `FULLY_EVIDENCED` | `BarterSpotAcceptanceTest`; WP Browser Filter Alle/B/Ohne; PO 06.12. FREIGEGEBEN. REP weiter aus | Staging nicht erneut |
| Produktion (WP-15) | `NEEDS_SUPPLEMENT` | siehe AT-11 | PRO-005 |
| Automatischer Kampagnenzeitraum | `NEEDS_SUPPLEMENT` | PO-09 Vitest 4/4; UAT-17 nach Korrektur unit PASS (`calculation-campaign-period.test.ts`); `DerivedCampaignPeriodFeatureTest` | Staging: nur Hinweistext VERIFIED, voller Workflow OPEN (Phase-5 I) |
| Kunde im Dispo | `NEEDS_SUPPLEMENT` | PR #308; `DispoOrderHeaderUpdateTest` Freitext→CRM; UAT-15/16 PASS | Staging: UI/Teilstück, nicht alle Workflows PASS |
| Mediaberater | `NEEDS_SUPPLEMENT` | `test_advisor_defaults_to_dispo_creator_not_calculation_advisor`; UAT-19 Feature | Browser laut Calc-Discount-Bericht ausstehend; Staging nicht voll |
| Statuskette (WP-18) | `NEEDS_SUPPLEMENT` | AT-12/18/19 Feature; WP E2E-Zuordnung `bl-p8-02a/d/e`. Stichprobe WP: Aktionen statusabhängig, im Probeauftrag 0 sichtbar (F-AT18, P3) | Kein Staging-Statuslauf. Kein nachgewiesener Übergangsbug |
| Sonderfreigaben | `NEEDS_SUPPLEMENT` | `test_sales_cannot_decide_special_but_admin_and_management_can`; E2E `po-auth-special-approve-smoke`. AT-09 Unter-TKP siehe oben | Staging-Sonderfreigabe nicht gespielt |
| Rückfragen (WP-19) | `FULLY_EVIDENCED` | siehe AT-17 | Staging-Dialog |
| Kundenbestätigung | `FULLY_EVIDENCED` | AT-13 + AT-16 | Staging-Dialog |
| Kommentare / Uploads (WP-20) | `NEEDS_SUPPLEMENT` | Kommentar-Audit und Material-/Bestätigungs-Upload-Tests; WP ordnet `bl-p9-01b` zu | AT-20 Sicht-Negativ offen; Staging nicht gespielt |
| Revisionen | `FULLY_EVIDENCED` | `DispoOrderRevisionTest`; E2E `dispo-order-revision.spec.ts`. Ausnahme/Upload werden nicht vererbt | Staging nicht erneut |
| Historische Snapshots (WP-21) | `FULLY_EVIDENCED` | siehe AT-14 und AT-15. WP: Reload stabil | Staging-Admin-Änderung gegen Altbestand nicht erneut |
| Rollen / Rechte | `NEEDS_SUPPLEMENT` | WP Harness+Browser: sales, disposition, product_management (Calc 403), management, admin PASS. Phase 2/3 ACCEPTED | Staging 17.12.: nur Admin-Login; keine Mitarbeitertests (Deploy-Bericht K) |
| Social-Standardpreis | `FULLY_EVIDENCED` (Isolat) | PO aktivierte 44 Listen; Isolat Metadaten + Save/Dispo admin_list PASS (`po-go-phase5-final-closure-2026-12-17/social/`) | Booster-Standards weiterhin 0 (`MISSING_CONFIG` nur dafür) |
| Booster-Clear | kein Bug | Nicht reproduziert bei React-Eingabe; Unit 9/9. Früher CDP ohne `onChange` | — |
| UI-STALE-01 | kein `ACTUAL_BUG` | Debounce abgegrenzt; persistenter Stale ohne Reload nicht reproduziert. Status im Bericht weiter OPEN | Ursache nicht dauerhaft nachgewiesen, kein Fix |
| S7-PO-04 | `MISSING_CONFIG` (MDT Staging) | Listen 4/5 active, 41 Items; ~35 Extra-Items, Activate fail-closed. Isolat Option-1 2027 PASS; Staging unverändert. Calculator AT-08 PASS | PO-GO Option 1 für 2026+2027. Kein AT-01…21-Rechenfehler |

## Bewusst nicht bewertet

- AT-22…AT-31 (Rabatt durch Disposition, Budget, Standardangebote V2)
- 285 LiveBookability-Kombinationen (READY lokal 06.12., nicht Staging-Replay)
- CRM-Import Phase 4 (3486 Accounts, `crm_imports=3`, nicht ACCEPTED)
- SMTP, PDF-Vollreports Stufe 4, operative Blockplanung

## Nächster sinnvoller Schritt

Staging-Stichprobe nur für die drei Kataloglücken **AT-09** (Unter-Mindest-TKP / OA-Festpreis-Sonderfreigabe), **AT-11** (PRO-005) und **AT-20** (Ansicht ohne Audit). S7 Option-1 erst nach PO-GO; Mitarbeitertests erst in Phase 6.
