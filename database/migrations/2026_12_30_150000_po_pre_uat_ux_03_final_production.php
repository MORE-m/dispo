<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('calculation_position_production_lines', function (Blueprint $table): void {
            $table->string('price_source', 32)->nullable()->after('override_reason');
            $table->boolean('requires_adoption_confirmation')->default(false)->after('price_source');
        });

        Schema::table('dispo_order_positions', function (Blueprint $table): void {
            $table->string('production_price_source', 32)->nullable()->after('production_override_reason');
            $table->unsignedSmallInteger('price_year')->nullable()->after('oa_tkp_price_list_year');
        });

        Schema::table('calculation_positions', function (Blueprint $table): void {
            $table->unsignedSmallInteger('price_year')->nullable()->after('price_list_id');
        });

        Schema::table('calculations', function (Blueprint $table): void {
            $table->json('production_takeover_review')->nullable()->after('special_approval_reasons');
        });

        $lines = DB::table('calculation_position_production_lines')->get([
            'id',
            'production_type',
            'unit_price',
            'list_unit_price',
            'production_price_list_id',
        ]);

        foreach ($lines as $line) {
            $source = 'individual';
            if ($line->production_price_list_id !== null) {
                $unitPrice = is_numeric($line->unit_price) ? (string) $line->unit_price : null;
                $rawListPrice = $line->list_unit_price ?? $line->unit_price;
                $listPrice = is_numeric($rawListPrice) ? (string) $rawListPrice : null;
                if ($unitPrice === null || $listPrice === null) {
                    $source = 'list_override';
                } else {
                    $source = bccomp($unitPrice, $listPrice, 2) === 0
                        ? 'list'
                        : 'list_override';
                }
            }

            DB::table('calculation_position_production_lines')
                ->where('id', $line->id)
                ->update(['price_source' => $source]);
        }
    }

    public function down(): void
    {
        Schema::table('calculations', function (Blueprint $table): void {
            $table->dropColumn('production_takeover_review');
        });

        Schema::table('calculation_positions', function (Blueprint $table): void {
            $table->dropColumn('price_year');
        });

        Schema::table('dispo_order_positions', function (Blueprint $table): void {
            $table->dropColumn(['production_price_source', 'price_year']);
        });

        Schema::table('calculation_position_production_lines', function (Blueprint $table): void {
            $table->dropColumn(['price_source', 'requires_adoption_confirmation']);
        });
    }
};
