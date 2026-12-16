#!/usr/bin/env bash
# WP-P4-INITIAL-CLONE – Tabellenklassifikation (maschinenlesbar).
# Pflege synchron mit:
#   docs/readiness/artifacts/po-go-p4-initial-clone-2026-12-08/01-tabellenklassifikation.md
# Stand: 2026-12-09 · nach Pre-UAT-PRs (Social-Policies, Booster-Preislisten, SWF-Zeitschienen).
# Wird nur gesourced; enthält keine Ausführungslogik.
#
# Unklassifizierte Tabellen im Zielschema → fail-closed (03/04/05).
# Keine hartcodierte Migrationsanzahl als Soll.

# TRANSFER – Stammdaten/Konfiguration (immer Teil des Transfersatzes)
INITIAL_CLONE_T_CONFIG=(
  organizations
  calculation_methods
  advertising_categories
  advertising_media
  advertising_category_calculation_methods
  advertising_medium_calculation_methods
  inventories
  inventory_medium_rules
  price_lists
  price_list_items
  production_price_lists
  oa_platforms
  oa_platform_medium_rules
  oa_targeting_definitions
  oa_tkp_price_lists
  oa_tkp_price_list_items
  oa_adserver_surcharges
  field_definitions
  field_definition_revisions
  field_definition_revision_options
  field_sets
  field_set_versions
  field_set_version_fields
  field_rules
  field_set_assignments
  social_service_types
  # D-06 / PO 08.12.: fachliche Social-Standardpreise gehören zum Transfer;
  # Testzeile 1.234 EUR wird in 03-cleanup entfernt, kein Strip der Tabelle.
  social_price_lists
  # Pre-UAT-02 Social (erscheinen nach Feature-Migration auf dem Clone)
  social_addon_policies
  social_booster_price_lists
  # SOCIAL-V2: Influencer-Stammdaten und Zuordnungen (fachliche Konfiguration)
  influencers
  influencer_inventory
  influencer_advertising_medium
  # Pre-UAT-02 SWF
  swf_schedules
)

# TRANSFER nur bei --crm=include (PO-Entscheidung D-02); sonst STRIP im Clone / PRESERVE auf Staging
INITIAL_CLONE_T_CRM=(
  crm_accounts
  crm_account_versions
  crm_shared_email_domains
)

# KEEP – wird weder im Clone gestrippt noch übertragen (Schema-Historie; Gate: Identitäten vergleichen)
INITIAL_CLONE_KEEP=(
  migrations
)

# STRIP – im isolierten Clone leeren; NIE übertragen; auf Staging unangetastet (PRESERVE)
INITIAL_CLONE_STRIP=(
  users
  password_reset_tokens
  sessions
  cache
  cache_locks
  jobs
  job_batches
  failed_jobs
  audit_events
  notification_outbox
  crm_imports
  crm_conflicts
  price_list_imports
  calculations
  calculation_field_values
  calculation_order_discounts
  calculation_positions
  calculation_position_components
  calculation_position_discounts
  calculation_position_field_values
  calculation_position_oa_platform_allocations
  calculation_position_oa_targeting_selections
  calculation_position_planner_entries
  calculation_position_production_lines
  calculation_position_social_boosters
  calculation_position_social_groups
  calculation_position_social_lines
  calculation_position_time_ranges
  calculation_number_sequences
  spot_classic_plan_rows
  budget_proposals
  dispo_orders
  dispo_order_positions
  dispo_order_position_field_values
  dispo_order_position_social_boosters
  dispo_order_position_social_groups
  dispo_order_position_social_lines
  dispo_order_field_values
  dispo_order_comments
  dispo_order_uploads
  dispo_order_status_events
  dispo_order_approval_requests
  dispo_order_number_sequences
  configuration_snapshots
  configuration_snapshot_sources
  configuration_snapshot_source_fields
  configuration_snapshot_source_rules
  snapshot_field_definitions
  snapshot_field_rules
  # Standardangebote: aktuell 0 Zeilen und user-gebunden → STRIP (C6).
  # 04-verify --mode=source FAIL bei COUNT>0 (sonst würden fachliche Vorlagen verworfen).
  standard_offers
  standard_offer_versions
  standard_offer_number_sequences
)

# Reihenfolge für DELETE auf dem Ziel (Kinder zuerst, soweit zyklenfrei).
# Bei Zyklen: temporär FK aus, aber Orphan-Prüfung VOR Commit verpflichtend.
INITIAL_CLONE_T_CONFIG_DELETE_ORDER=(
  advertising_category_calculation_methods
  advertising_medium_calculation_methods
  field_definition_revision_options
  field_rules
  field_set_assignments
  field_set_version_fields
  inventory_medium_rules
  oa_adserver_surcharges
  oa_platform_medium_rules
  oa_targeting_definitions
  oa_tkp_price_list_items
  price_list_items
  production_price_lists
  social_addon_policies
  social_booster_price_lists
  social_price_lists
  social_service_types
  swf_schedules
  advertising_media
  oa_platforms
  oa_tkp_price_lists
  price_lists
  advertising_categories
  inventories
  calculation_methods
  organizations
  field_set_versions
  field_sets
  field_definition_revisions
  field_definitions
)

initial_clone_transfer_tables() { # $1 = include|exclude
  local t
  for t in "${INITIAL_CLONE_T_CONFIG[@]}"; do echo "$t"; done
  if [ "${1:-exclude}" = "include" ]; then
    for t in "${INITIAL_CLONE_T_CRM[@]}"; do echo "$t"; done
  fi
}

initial_clone_strip_tables() { # $1 = include|exclude  (exclude => CRM zusätzlich strippen)
  local t
  for t in "${INITIAL_CLONE_STRIP[@]}"; do echo "$t"; done
  if [ "${1:-exclude}" != "include" ]; then
    for t in "${INITIAL_CLONE_T_CRM[@]}"; do echo "$t"; done
  fi
}

initial_clone_all_known_tables() {
  local t
  for t in "${INITIAL_CLONE_T_CONFIG[@]}" "${INITIAL_CLONE_T_CRM[@]}" "${INITIAL_CLONE_KEEP[@]}" "${INITIAL_CLONE_STRIP[@]}"; do echo "$t"; done
}
