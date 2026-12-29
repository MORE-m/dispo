<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * PO-SPOT-INDEX-1: bereits gesetzte Staffelpins nur für spot_classic belassen.
 * SWF und andere nicht indexpflichtige Profile dürfen keine Staffelreferenz tragen.
 * Preise und length_index bleiben unverändert.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['calculation_positions', 'dispo_order_positions'] as $table) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'spot_length_index_schedule_id')) {
                continue;
            }

            $query = DB::table($table)->whereNotNull('spot_length_index_schedule_id');
            if (Schema::hasColumn($table, 'engine_profile_key')) {
                $query->where(function ($inner): void {
                    $inner->whereNull('engine_profile_key')
                        ->orWhere('engine_profile_key', '<>', 'spot_classic');
                });
            }

            $query->update([
                'spot_length_index_schedule_id' => null,
                'spot_length_index_year' => null,
                'spot_length_index_scope' => null,
                'spot_length_index_version' => null,
            ]);
        }
    }

    public function down(): void
    {
        // Historische Fehlpins werden nicht wiederhergestellt.
    }
};
