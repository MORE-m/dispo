<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dispo_order_positions', function (Blueprint $table) {
            $table->json('invoice_end_months_suggested')->nullable()->after('invoice_end_months');
            $table->string('invoice_end_selection_source', 16)->nullable()->after('invoice_end_months_suggested');
        });
    }

    public function down(): void
    {
        Schema::table('dispo_order_positions', function (Blueprint $table) {
            $table->dropColumn([
                'invoice_end_months_suggested',
                'invoice_end_selection_source',
            ]);
        });
    }
};
