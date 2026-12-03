<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * WP-P2-03 / P2-PO-02 / S01–S07: Social-Media-Leistungsarten, Standardpreise und Positionsstruktur.
 *
 * Stammdaten: social_service_types, social_price_lists.
 * Bewegungsdaten: calculation_position_social_groups/lines/boosters + Dispo-Spiegel.
 *
 * Kein Soft-Delete für referenzierte Leistungsarten (Deaktivierung statt Löschung).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('social_service_types', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 64);
            $table->string('name');
            $table->text('description')->nullable();
            $table->foreignId('advertising_medium_id')->constrained('advertising_media')->restrictOnDelete();
            $table->string('unit', 32)->default('piece');
            $table->unsignedInteger('sort')->default(0);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('lock_version')->default(1);
            $table->timestamps();

            $table->unique(['code'], 'social_service_types_code_unique');
            $table->index(['advertising_medium_id', 'is_active', 'sort'], 'social_service_types_medium_active_idx');
        });

        Schema::create('social_price_lists', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('inventory_id')->constrained()->restrictOnDelete();
            $table->foreignId('advertising_medium_id')->constrained('advertising_media')->restrictOnDelete();
            $table->foreignId('social_service_type_id')->constrained('social_service_types')->restrictOnDelete();
            $table->unsignedSmallInteger('year');
            $table->string('name');
            $table->string('version', 32);
            $table->unsignedInteger('revision_number');
            $table->unsignedInteger('lock_version')->default(1);
            $table->string('status', 16)->default('draft');
            $table->string('unit', 32)->default('piece');
            $table->decimal('unit_price', 14, 2);
            $table->timestamp('published_at')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();

            $table->unique(
                ['inventory_id', 'social_service_type_id', 'year', 'revision_number'],
                'social_price_lists_identity_unique',
            );
            $table->index(
                ['inventory_id', 'advertising_medium_id', 'social_service_type_id', 'year', 'status'],
                'social_price_lists_active_lookup_idx',
            );
        });

        Schema::create('calculation_position_social_groups', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('calculation_position_id');
            $table->string('client_key')->nullable();
            $table->string('label');
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();

            $table->index('calculation_position_id', 'calc_pos_social_groups_pos_idx');
            $table->foreign('calculation_position_id', 'calc_pos_social_groups_pos_fk')
                ->references('id')
                ->on('calculation_positions')
                ->cascadeOnDelete();
        });

        Schema::create('calculation_position_social_lines', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('calculation_position_id');
            $table->unsignedBigInteger('social_group_id')->nullable();
            $table->string('client_key')->nullable();
            $table->unsignedBigInteger('social_service_type_id')->nullable();
            $table->string('service_type_code', 64);
            $table->string('service_type_name');
            $table->string('description')->nullable();
            $table->decimal('quantity', 14, 4);
            $table->string('unit', 32);
            $table->decimal('unit_price', 14, 2);
            $table->decimal('list_unit_price', 14, 2)->nullable();
            $table->string('price_source', 32);
            $table->unsignedBigInteger('social_price_list_id')->nullable();
            $table->string('social_price_list_version', 32)->nullable();
            $table->unsignedSmallInteger('social_price_list_year')->nullable();
            $table->unsignedInteger('social_price_list_revision')->nullable();
            $table->decimal('line_total', 14, 2);
            $table->text('planning_notes')->nullable();
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();

            $table->index('calculation_position_id', 'calc_pos_social_lines_pos_idx');
            $table->foreign('calculation_position_id', 'calc_pos_social_lines_pos_fk')
                ->references('id')
                ->on('calculation_positions')
                ->cascadeOnDelete();
            $table->foreign('social_group_id', 'calc_pos_social_lines_group_fk')
                ->references('id')
                ->on('calculation_position_social_groups')
                ->nullOnDelete();
            $table->foreign('social_service_type_id', 'calc_pos_social_lines_type_fk')
                ->references('id')
                ->on('social_service_types')
                ->restrictOnDelete();
            $table->foreign('social_price_list_id', 'calc_pos_social_lines_price_fk')
                ->references('id')
                ->on('social_price_lists')
                ->restrictOnDelete();
        });

        Schema::create('calculation_position_social_boosters', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('calculation_position_id');
            $table->decimal('amount', 14, 2)->default(0);
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->text('planning_notes')->nullable();
            $table->timestamps();

            $table->unique('calculation_position_id', 'calc_pos_social_boosters_pos_unique');
            $table->foreign('calculation_position_id', 'calc_pos_social_boosters_pos_fk')
                ->references('id')
                ->on('calculation_positions')
                ->cascadeOnDelete();
        });

        Schema::table('calculation_positions', function (Blueprint $table): void {
            $table->decimal('social_booster_amount', 14, 2)->default(0)->after('production_nn_invest');
        });

        Schema::create('dispo_order_position_social_groups', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('dispo_order_position_id');
            $table->string('client_key')->nullable();
            $table->string('label');
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();

            $table->index('dispo_order_position_id', 'dispo_pos_social_groups_pos_idx');
            $table->foreign('dispo_order_position_id', 'dispo_pos_social_groups_pos_fk')
                ->references('id')
                ->on('dispo_order_positions')
                ->cascadeOnDelete();
        });

        Schema::create('dispo_order_position_social_lines', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('dispo_order_position_id');
            $table->unsignedBigInteger('social_group_id')->nullable();
            $table->string('client_key')->nullable();
            $table->string('service_type_code', 64);
            $table->string('service_type_name');
            $table->string('description')->nullable();
            $table->decimal('quantity', 14, 4);
            $table->string('unit', 32);
            $table->decimal('unit_price', 14, 2);
            $table->decimal('list_unit_price', 14, 2)->nullable();
            $table->string('price_source', 32);
            $table->string('social_price_list_version', 32)->nullable();
            $table->unsignedSmallInteger('social_price_list_year')->nullable();
            $table->unsignedInteger('social_price_list_revision')->nullable();
            $table->decimal('line_total', 14, 2);
            $table->text('planning_notes')->nullable();
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();

            $table->index('dispo_order_position_id', 'dispo_pos_social_lines_pos_idx');
            $table->foreign('dispo_order_position_id', 'dispo_pos_social_lines_pos_fk')
                ->references('id')
                ->on('dispo_order_positions')
                ->cascadeOnDelete();
            $table->foreign('social_group_id', 'dispo_pos_social_lines_group_fk')
                ->references('id')
                ->on('dispo_order_position_social_groups')
                ->nullOnDelete();
        });

        Schema::create('dispo_order_position_social_boosters', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('dispo_order_position_id');
            $table->decimal('amount', 14, 2)->default(0);
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->text('planning_notes')->nullable();
            $table->timestamps();

            $table->unique('dispo_order_position_id', 'dispo_pos_social_boosters_pos_unique');
            $table->foreign('dispo_order_position_id', 'dispo_pos_social_boosters_pos_fk')
                ->references('id')
                ->on('dispo_order_positions')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dispo_order_position_social_boosters');
        Schema::dropIfExists('dispo_order_position_social_lines');
        Schema::dropIfExists('dispo_order_position_social_groups');

        Schema::table('calculation_positions', function (Blueprint $table): void {
            $table->dropColumn('social_booster_amount');
        });

        Schema::dropIfExists('calculation_position_social_boosters');
        Schema::dropIfExists('calculation_position_social_lines');
        Schema::dropIfExists('calculation_position_social_groups');
        Schema::dropIfExists('social_price_lists');
        Schema::dropIfExists('social_service_types');
    }
};
