<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * SWF-SCHEDULE-01 / SWF-008: vordefinierte feste Zeitschienen für SWF (Trailer, Promo, Pay-Off, …).
 *
 * Stammdaten `swf_schedules` (Admin) + optionaler, rein informativer Verweis je gespeichertem
 * Preiszeitraum (`calculation_position_time_ranges`). Es werden KEINE Zeitschienen geseedet und
 * KEINE bestehenden Positionen verändert; Preislogik bleibt unverändert.
 *
 * Bewusst keine Gültigkeit (von/bis): `inventory_medium_rules` kennt ebenfalls keine zeitgesteuerte
 * Konfiguration; Positionen speichern ihre Zeiträume eigenständig.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('swf_schedules', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->foreignId('advertising_medium_id')->constrained('advertising_media')->restrictOnDelete();
            // NULL = für alle Inventare, bei denen das Medium laut Matrix zulässig ist.
            $table->foreignId('inventory_id')->nullable()->constrained('inventories')->restrictOnDelete();
            $table->unsignedTinyInteger('start_hour');
            $table->unsignedTinyInteger('end_hour_exclusive');
            $table->string('day_group', 16);
            $table->unsignedInteger('sort')->default(0);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('lock_version')->default(1);
            $table->timestamps();

            $table->index(['advertising_medium_id', 'is_active', 'sort'], 'swf_schedules_medium_active_idx');
        });

        Schema::table('calculation_position_time_ranges', function (Blueprint $table): void {
            $table->foreignId('swf_schedule_id')->nullable()->after('range_gross')
                ->constrained('swf_schedules')->restrictOnDelete();
            $table->string('swf_schedule_name')->nullable()->after('swf_schedule_id');
            $table->boolean('swf_schedule_deviates')->default(false)->after('swf_schedule_name');
        });
    }

    public function down(): void
    {
        Schema::table('calculation_position_time_ranges', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('swf_schedule_id');
            $table->dropColumn(['swf_schedule_name', 'swf_schedule_deviates']);
        });

        Schema::dropIfExists('swf_schedules');
    }
};
