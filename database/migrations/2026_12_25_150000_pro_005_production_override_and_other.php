<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('calculation_position_production_lines', function (Blueprint $table) {
            $table->decimal('list_unit_price', 14, 2)->nullable()->after('unit_price');
            $table->string('override_reason', 1000)->nullable()->after('list_unit_price');
        });

        Schema::table('dispo_order_positions', function (Blueprint $table) {
            $table->decimal('production_list_unit_price', 14, 2)->nullable()->after('production_unit_price');
            $table->string('production_override_reason', 1000)->nullable()->after('production_list_unit_price');
        });
    }

    public function down(): void
    {
        Schema::table('dispo_order_positions', function (Blueprint $table) {
            $table->dropColumn([
                'production_list_unit_price',
                'production_override_reason',
            ]);
        });

        Schema::table('calculation_position_production_lines', function (Blueprint $table) {
            $table->dropColumn(['list_unit_price', 'override_reason']);
        });
    }
};
