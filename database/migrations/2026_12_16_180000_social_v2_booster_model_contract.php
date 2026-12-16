<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * SOCIAL-V2 REV-03: Expliziter Booster-Vertrag Legacy vs. leistungsbezogen.
 *
 * - legacy: positionsweiter Booster (historisch)
 * - per_line: ausschließlich Summe der Leistungszeilen; Positionszeile nur abgeleitet
 *
 * Bestehende Zeilen bleiben legacy (Default). Keine Datenumverteilung.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('calculation_positions', function (Blueprint $table): void {
            $table->string('social_booster_model', 16)
                ->default('legacy')
                ->after('social_booster_amount');
        });

        Schema::table('dispo_order_positions', function (Blueprint $table): void {
            $table->string('social_booster_model', 16)
                ->default('legacy')
                ->after('nn_invest');
        });
    }

    public function down(): void
    {
        Schema::table('dispo_order_positions', function (Blueprint $table): void {
            $table->dropColumn('social_booster_model');
        });

        Schema::table('calculation_positions', function (Blueprint $table): void {
            $table->dropColumn('social_booster_model');
        });
    }
};
