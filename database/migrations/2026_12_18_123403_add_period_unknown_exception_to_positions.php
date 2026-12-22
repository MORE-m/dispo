<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * DISPO-UX-02 / PERIOD-04: bewusste Ausnahme „Zeitraum noch nicht fest“ je Position.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('calculation_positions')) {
            Schema::table('calculation_positions', function (Blueprint $table): void {
                if (! Schema::hasColumn('calculation_positions', 'period_unknown_exception')) {
                    $table->boolean('period_unknown_exception')->default(false)->after('sort');
                }
                if (! Schema::hasColumn('calculation_positions', 'period_unknown_reason')) {
                    $table->text('period_unknown_reason')->nullable()->after('period_unknown_exception');
                }
            });
        }

        if (Schema::hasTable('dispo_order_positions')) {
            Schema::table('dispo_order_positions', function (Blueprint $table): void {
                if (! Schema::hasColumn('dispo_order_positions', 'period_unknown_exception')) {
                    $table->boolean('period_unknown_exception')->default(false)->after('sort');
                }
                if (! Schema::hasColumn('dispo_order_positions', 'period_unknown_reason')) {
                    $table->text('period_unknown_reason')->nullable()->after('period_unknown_exception');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('calculation_positions')) {
            Schema::table('calculation_positions', function (Blueprint $table): void {
                if (Schema::hasColumn('calculation_positions', 'period_unknown_reason')) {
                    $table->dropColumn('period_unknown_reason');
                }
                if (Schema::hasColumn('calculation_positions', 'period_unknown_exception')) {
                    $table->dropColumn('period_unknown_exception');
                }
            });
        }

        if (Schema::hasTable('dispo_order_positions')) {
            Schema::table('dispo_order_positions', function (Blueprint $table): void {
                if (Schema::hasColumn('dispo_order_positions', 'period_unknown_reason')) {
                    $table->dropColumn('period_unknown_reason');
                }
                if (Schema::hasColumn('dispo_order_positions', 'period_unknown_exception')) {
                    $table->dropColumn('period_unknown_exception');
                }
            });
        }
    }
};
