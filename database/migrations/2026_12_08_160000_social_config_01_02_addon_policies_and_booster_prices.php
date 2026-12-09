<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * SOCIAL-CONFIG-01 / SOCIAL-CONFIG-02 (Pre-UAT-02).
 *
 * 1. social_addon_policies: admin-konfigurierbarer Zustand (hidden|optional|required)
 *    der Social-Zusatzbereiche (Booster, Influencer-Unterpositionen, Zusatzkostenarten)
 *    je Social-Medium, optional je Inventar, optional je Leistungsart.
 *    Keine Zeile = kompatibler Default "optional" (Verhalten wie bisher).
 * 2. social_booster_price_lists: versionierte Booster-Standardbeträge
 *    (inventory × medium × optional Leistungsart × Jahr × Revision), Lebenszyklus wie social_price_lists.
 *    Es werden KEINE Beträge angelegt.
 * 3. Booster-Zeilen (Kalkulation + Dispo-Spiegel): nullable Preisquellen-Snapshot.
 *    Bestehende Zeilen bleiben unverändert (NULL = historisch / kein Standard).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('social_addon_policies', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('advertising_medium_id')->constrained('advertising_media')->restrictOnDelete();
            $table->foreignId('inventory_id')->nullable()->constrained('inventories')->restrictOnDelete();
            $table->foreignId('social_service_type_id')->nullable()->constrained('social_service_types')->restrictOnDelete();
            $table->string('addon_key', 48);
            $table->string('state', 16);
            // Eindeutigkeit über NULL-Scopes hinweg (m<medium>:i<inventar|0>:t<leistungsart|0>:<addon>).
            $table->string('scope_key', 96);
            $table->unsignedInteger('lock_version')->default(1);
            $table->timestamps();

            $table->unique('scope_key', 'social_addon_policies_scope_unique');
            $table->index(['advertising_medium_id', 'addon_key'], 'social_addon_policies_medium_addon_idx');
        });

        Schema::create('social_booster_price_lists', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('inventory_id')->constrained('inventories')->restrictOnDelete();
            $table->foreignId('advertising_medium_id')->constrained('advertising_media')->restrictOnDelete();
            $table->foreignId('social_service_type_id')->nullable()->constrained('social_service_types')->restrictOnDelete();
            $table->unsignedSmallInteger('year');
            $table->string('name');
            $table->string('version', 32);
            $table->unsignedInteger('revision_number');
            $table->unsignedInteger('lock_version')->default(1);
            $table->string('status', 16)->default('draft');
            // Einmaliger Booster-Gesamtbetrag je Position (nicht je Tag/Einheit).
            $table->decimal('amount', 14, 2);
            $table->string('scope_key', 96);
            $table->timestamp('published_at')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();

            $table->unique(['scope_key', 'revision_number'], 'social_booster_price_lists_identity_unique');
            $table->index(
                ['inventory_id', 'advertising_medium_id', 'year', 'status'],
                'social_booster_price_lists_lookup_idx',
            );
        });

        Schema::table('calculation_position_social_boosters', function (Blueprint $table): void {
            $table->string('price_source', 32)->nullable()->after('planning_notes');
            $table->decimal('list_amount', 14, 2)->nullable()->after('price_source');
            $table->unsignedBigInteger('social_booster_price_list_id')->nullable()->after('list_amount');
            $table->string('price_list_version', 32)->nullable()->after('social_booster_price_list_id');
            $table->unsignedSmallInteger('price_list_year')->nullable()->after('price_list_version');
            $table->unsignedInteger('price_list_revision')->nullable()->after('price_list_year');
            // Bewusst ohne FK-Constraint: Booster-Preislisten werden nur archiviert, nie gelöscht
            // (Rollback auf SQLite-Testdatenbanken bleibt damit portabel).
        });

        Schema::table('dispo_order_position_social_boosters', function (Blueprint $table): void {
            $table->string('price_source', 32)->nullable()->after('planning_notes');
            $table->decimal('list_amount', 14, 2)->nullable()->after('price_source');
            $table->string('price_list_version', 32)->nullable()->after('list_amount');
            $table->unsignedSmallInteger('price_list_year')->nullable()->after('price_list_version');
            $table->unsignedInteger('price_list_revision')->nullable()->after('price_list_year');
        });
    }

    public function down(): void
    {
        Schema::table('dispo_order_position_social_boosters', function (Blueprint $table): void {
            $table->dropColumn([
                'price_source',
                'list_amount',
                'price_list_version',
                'price_list_year',
                'price_list_revision',
            ]);
        });

        Schema::table('calculation_position_social_boosters', function (Blueprint $table): void {
            $table->dropColumn([
                'price_source',
                'list_amount',
                'social_booster_price_list_id',
                'price_list_version',
                'price_list_year',
                'price_list_revision',
            ]);
        });

        Schema::dropIfExists('social_booster_price_lists');
        Schema::dropIfExists('social_addon_policies');
    }
};
