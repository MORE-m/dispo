<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * SWF-01 Option A: Calendar-Planereinträge dürfen eine Zeitschiene referenzieren.
 * Historische stundenbasierte Einträge bleiben gültig (hour-only, swf_schedule_id null).
 *
 * MySQL: Unique (position,date,hour) stützt ggf. den FK auf calculation_position_id –
 * deshalb zuerst eigenen Index anlegen, danach Unique droppen.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('calculation_position_planner_entries', function (Blueprint $table): void {
            $table->index('calculation_position_id', 'calc_pos_planner_entry_pos_idx');
        });

        Schema::table('calculation_position_planner_entries', function (Blueprint $table): void {
            $table->dropUnique('position_planner_entry_unique');

            $table->unsignedTinyInteger('end_hour_exclusive')->nullable()->after('hour');
            $table->foreignId('swf_schedule_id')->nullable()->after('line_gross')
                ->constrained('swf_schedules')->restrictOnDelete();
            $table->string('swf_schedule_name')->nullable()->after('swf_schedule_id');
            $table->boolean('swf_schedule_deviates')->default(false)->after('swf_schedule_name');
        });
    }

    public function down(): void
    {
        Schema::table('calculation_position_planner_entries', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('swf_schedule_id');
            $table->dropColumn(['end_hour_exclusive', 'swf_schedule_name', 'swf_schedule_deviates']);
            $table->unique(
                ['calculation_position_id', 'date', 'hour'],
                'position_planner_entry_unique',
            );
            $table->dropIndex('calc_pos_planner_entry_pos_idx');
        });
    }
};
