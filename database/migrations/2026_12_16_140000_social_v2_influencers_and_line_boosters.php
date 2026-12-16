<?php

use App\Models\SocialBoosterPriceList;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * SOCIAL-V2: Influencer-Stammdaten, optionale Influencer-Preise, Booster je Leistungszeile.
 *
 * - influencers + Zuordnungen Inventar/Werbemittel: fachliche Konfiguration (TRANSFER)
 * - Groups: optional influencer_id + eingefrorener Anzeigename
 * - Lines: leistungsbezogenes Boosterbudget (neue Kalkulationen); Legacy bleibt positionsweit
 * - social_price_lists / social_booster_price_lists: optional influencer_id
 *
 * Kein migrate:fresh; keine destruktive Löschung historischer Booster-Zeilen.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('influencers', function (Blueprint $table): void {
            $table->id();
            $table->string('display_name');
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('lock_version')->default(1);
            $table->timestamps();

            $table->index(['is_active', 'display_name'], 'influencers_active_name_idx');
        });

        Schema::create('influencer_inventory', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('influencer_id')->constrained('influencers')->cascadeOnDelete();
            $table->foreignId('inventory_id')->constrained('inventories')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['influencer_id', 'inventory_id'], 'influencer_inventory_unique');
            $table->index('inventory_id', 'influencer_inventory_inventory_idx');
        });

        Schema::create('influencer_advertising_medium', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('influencer_id')->constrained('influencers')->cascadeOnDelete();
            $table->foreignId('advertising_medium_id')->constrained('advertising_media')->restrictOnDelete();
            $table->timestamps();

            $table->unique(
                ['influencer_id', 'advertising_medium_id'],
                'influencer_medium_unique',
            );
            $table->index('advertising_medium_id', 'influencer_medium_medium_idx');
        });

        Schema::table('calculation_position_social_groups', function (Blueprint $table): void {
            $table->unsignedBigInteger('influencer_id')->nullable()->after('label');
            $table->string('influencer_display_name')->nullable()->after('influencer_id');

            $table->foreign('influencer_id', 'calc_pos_social_groups_influencer_fk')
                ->references('id')
                ->on('influencers')
                ->restrictOnDelete();
        });

        Schema::table('dispo_order_position_social_groups', function (Blueprint $table): void {
            $table->unsignedBigInteger('influencer_id')->nullable()->after('label');
            $table->string('influencer_display_name')->nullable()->after('influencer_id');
            // Dispo-Spiegel: kein lebender FK – Snapshot bleibt lesbar nach Deaktivierung.
        });

        Schema::table('calculation_position_social_lines', function (Blueprint $table): void {
            $table->decimal('booster_amount', 14, 2)->default(0)->after('planning_notes');
            $table->date('booster_starts_on')->nullable()->after('booster_amount');
            $table->date('booster_ends_on')->nullable()->after('booster_starts_on');
            $table->text('booster_planning_notes')->nullable()->after('booster_ends_on');
            $table->string('booster_price_source', 32)->nullable()->after('booster_planning_notes');
            $table->decimal('booster_list_amount', 14, 2)->nullable()->after('booster_price_source');
            $table->unsignedBigInteger('social_booster_price_list_id')->nullable()->after('booster_list_amount');
            $table->string('booster_price_list_version', 32)->nullable()->after('social_booster_price_list_id');
            $table->unsignedSmallInteger('booster_price_list_year')->nullable()->after('booster_price_list_version');
            $table->unsignedInteger('booster_price_list_revision')->nullable()->after('booster_price_list_year');
            $table->string('booster_price_list_scope', 32)->nullable()->after('booster_price_list_revision');

            $table->foreign('social_booster_price_list_id', 'calc_pos_social_lines_booster_price_fk')
                ->references('id')
                ->on('social_booster_price_lists')
                ->restrictOnDelete();
        });

        Schema::table('dispo_order_position_social_lines', function (Blueprint $table): void {
            $table->decimal('booster_amount', 14, 2)->default(0)->after('planning_notes');
            $table->date('booster_starts_on')->nullable()->after('booster_amount');
            $table->date('booster_ends_on')->nullable()->after('booster_starts_on');
            $table->text('booster_planning_notes')->nullable()->after('booster_ends_on');
            $table->string('booster_price_source', 32)->nullable()->after('booster_planning_notes');
            $table->decimal('booster_list_amount', 14, 2)->nullable()->after('booster_price_source');
            $table->string('booster_price_list_version', 32)->nullable()->after('booster_list_amount');
            $table->unsignedSmallInteger('booster_price_list_year')->nullable()->after('booster_price_list_version');
            $table->unsignedInteger('booster_price_list_revision')->nullable()->after('booster_price_list_year');
            $table->string('booster_price_list_scope', 32)->nullable()->after('booster_price_list_revision');
        });

        Schema::table('social_price_lists', function (Blueprint $table): void {
            $table->foreignId('influencer_id')
                ->nullable()
                ->after('social_service_type_id')
                ->constrained('influencers')
                ->restrictOnDelete();

            // MySQL UNIQUE behandelt NULL als verschieden – Scope-Sentinel 0 für allgemeine Preise.
            $table->unsignedBigInteger('influencer_scope_id')->default(0)->after('influencer_id');

            $table->dropUnique('social_price_lists_identity_unique');
            $table->unique(
                ['inventory_id', 'social_service_type_id', 'influencer_scope_id', 'year', 'revision_number'],
                'social_price_lists_identity_unique',
            );
        });

        Schema::table('social_booster_price_lists', function (Blueprint $table): void {
            $table->foreignId('influencer_id')
                ->nullable()
                ->after('social_service_type_id')
                ->constrained('influencers')
                ->restrictOnDelete();
            $table->unsignedBigInteger('influencer_scope_id')->default(0)->after('influencer_id');
        });

        // Bestehende Booster-Scopes auf neues Format inkl. Influencer-Sentinel migrieren.
        foreach (DB::table('social_booster_price_lists')->orderBy('id')->get() as $row) {
            $scopeKey = SocialBoosterPriceList::scopeKeyFor(
                (int) $row->inventory_id,
                (int) $row->advertising_medium_id,
                $row->social_service_type_id !== null ? (int) $row->social_service_type_id : null,
                (int) $row->year,
                null,
            );
            DB::table('social_booster_price_lists')->where('id', $row->id)->update([
                'influencer_scope_id' => 0,
                'scope_key' => $scopeKey,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('social_booster_price_lists', function (Blueprint $table): void {
            $table->dropColumn('influencer_scope_id');
            $table->dropConstrainedForeignId('influencer_id');
        });

        Schema::table('social_price_lists', function (Blueprint $table): void {
            $table->dropUnique('social_price_lists_identity_unique');
            $table->dropColumn('influencer_scope_id');
            $table->dropConstrainedForeignId('influencer_id');
            $table->unique(
                ['inventory_id', 'social_service_type_id', 'year', 'revision_number'],
                'social_price_lists_identity_unique',
            );
        });

        Schema::table('dispo_order_position_social_lines', function (Blueprint $table): void {
            $table->dropColumn([
                'booster_amount',
                'booster_starts_on',
                'booster_ends_on',
                'booster_planning_notes',
                'booster_price_source',
                'booster_list_amount',
                'booster_price_list_version',
                'booster_price_list_year',
                'booster_price_list_revision',
                'booster_price_list_scope',
            ]);
        });

        Schema::table('calculation_position_social_lines', function (Blueprint $table): void {
            $this->dropForeignByNameOrColumn(
                $table,
                'calc_pos_social_lines_booster_price_fk',
                'social_booster_price_list_id',
            );
            $table->dropColumn([
                'booster_amount',
                'booster_starts_on',
                'booster_ends_on',
                'booster_planning_notes',
                'booster_price_source',
                'booster_list_amount',
                'social_booster_price_list_id',
                'booster_price_list_version',
                'booster_price_list_year',
                'booster_price_list_revision',
                'booster_price_list_scope',
            ]);
        });

        Schema::table('dispo_order_position_social_groups', function (Blueprint $table): void {
            $table->dropColumn(['influencer_id', 'influencer_display_name']);
        });

        Schema::table('calculation_position_social_groups', function (Blueprint $table): void {
            $this->dropForeignByNameOrColumn(
                $table,
                'calc_pos_social_groups_influencer_fk',
                'influencer_id',
            );
            $table->dropColumn(['influencer_id', 'influencer_display_name']);
        });

        Schema::dropIfExists('influencer_advertising_medium');
        Schema::dropIfExists('influencer_inventory');
        Schema::dropIfExists('influencers');
    }

    /**
     * SQLite kennt keine benannten Constraints in ALTER TABLE.
     */
    private function dropForeignByNameOrColumn(Blueprint $table, string $name, string $column): void
    {
        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            $table->dropForeign([$column]);

            return;
        }

        $table->dropForeign($name);
    }
};
