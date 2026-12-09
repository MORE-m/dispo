<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * SOC-03 (Pre-UAT-02): Ebene des übernommenen Booster-Standardbetrags nachvollziehbar speichern.
 *
 * price_list_scope: service_type (leistungsartspezifischer Betrag) | general (allgemeiner Standard).
 * NULL = kein Standard verwendet (Individualpreis ohne Liste) oder historisch.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['calculation_position_social_boosters', 'dispo_order_position_social_boosters'] as $table) {
            if (Schema::hasColumn($table, 'price_list_scope')) {
                continue;
            }
            Schema::table($table, function (Blueprint $blueprint): void {
                $blueprint->string('price_list_scope', 16)->nullable()->after('price_list_revision');
            });
        }
    }

    public function down(): void
    {
        foreach (['dispo_order_position_social_boosters', 'calculation_position_social_boosters'] as $table) {
            if (! Schema::hasColumn($table, 'price_list_scope')) {
                continue;
            }
            Schema::table($table, function (Blueprint $blueprint): void {
                $blueprint->dropColumn('price_list_scope');
            });
        }
    }
};
