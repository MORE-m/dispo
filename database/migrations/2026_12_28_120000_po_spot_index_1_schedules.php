<?php

use App\Services\Calculation\SpotLengthIndex;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * PO-SPOT-INDEX-1: jahresabhängige, inventarspezifische, versionierte Staffeln.
 * Seed ausschließlich der unveränderten operativen Staffel 2026.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('spot_length_index_schedules')) {
            Schema::create('spot_length_index_schedules', function (Blueprint $table) {
                $table->id();
                $table->unsignedSmallInteger('price_year');
                $table->string('scope', 32);
                $table->foreignId('inventory_id')->nullable()->constrained('inventories')->restrictOnDelete();
                $table->string('scope_key', 64);
                $table->unsignedInteger('version_number');
                $table->string('status', 32);
                $table->unsignedInteger('lock_version')->default(1);
                $table->string('active_scope_key', 80)->nullable();
                $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('activated_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('activated_at')->nullable();
                $table->timestamp('archived_at')->nullable();
                $table->foreignId('superseded_schedule_id')->nullable()->constrained('spot_length_index_schedules')->nullOnDelete();
                $table->string('notes', 500)->nullable();
                $table->timestamps();

                $table->unique(['price_year', 'scope_key', 'version_number'], 'sli_schedules_year_scope_version_unique');
                $table->unique('active_scope_key', 'sli_schedules_active_scope_unique');
                $table->index(['price_year', 'status'], 'sli_schedules_year_status_idx');
            });
        }

        if (! Schema::hasTable('spot_length_index_bands')) {
            Schema::create('spot_length_index_bands', function (Blueprint $table) {
                $table->id();
                $table->foreignId('spot_length_index_schedule_id')->constrained('spot_length_index_schedules')->cascadeOnDelete();
                $table->unsignedSmallInteger('min_seconds');
                $table->unsignedSmallInteger('max_seconds')->nullable();
                $table->decimal('index_value', 8, 4);
                $table->unsignedSmallInteger('sort')->default(0);
                $table->timestamps();

                $table->unique(['spot_length_index_schedule_id', 'min_seconds', 'max_seconds'], 'sli_bands_schedule_range_unique');
            });
        }

        $this->widenLengthIndexColumns();
        $this->addSnapshotColumns();
        $this->seedOperational2026Standard();
        $this->backfillUnambiguous2026Pins();
        $this->reinstallSqliteFreezeGuardsAfterTableRebuild();
    }

    private function reinstallSqliteFreezeGuardsAfterTableRebuild(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            return;
        }

        $predicate = '('
            .'NEW.engine_profile_key IS NULL '
            .'AND NEW.calculation_method_key IS NULL '
            .'AND NEW.calculation_method_name IS NULL '
            .'AND NEW.algorithm_version IS NULL'
            .') OR ('
            .'NEW.engine_profile_key IS NOT NULL AND TRIM(NEW.engine_profile_key) <> \'\' '
            .'AND NEW.calculation_method_key IS NOT NULL AND TRIM(NEW.calculation_method_key) <> \'\' '
            .'AND NEW.calculation_method_name IS NOT NULL AND TRIM(NEW.calculation_method_name) <> \'\' '
            .'AND NEW.algorithm_version IS NOT NULL AND TRIM(NEW.algorithm_version) <> \'\''
            .')';

        foreach (['calculation_positions', 'dispo_order_positions'] as $table) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'engine_profile_key')) {
                continue;
            }

            DB::statement("DROP TRIGGER IF EXISTS {$table}_calc_method_freeze_insert");
            DB::statement("DROP TRIGGER IF EXISTS {$table}_calc_method_freeze_update");
            DB::statement(<<<SQL
CREATE TRIGGER {$table}_calc_method_freeze_insert
BEFORE INSERT ON {$table}
FOR EACH ROW
BEGIN
    SELECT CASE
        WHEN NOT ({$predicate})
        THEN RAISE(ABORT, '{$table}_calc_method_freeze')
    END;
END;
SQL);
            DB::statement(<<<SQL
CREATE TRIGGER {$table}_calc_method_freeze_update
BEFORE UPDATE ON {$table}
FOR EACH ROW
BEGIN
    SELECT CASE
        WHEN NOT ({$predicate})
        THEN RAISE(ABORT, '{$table}_calc_method_freeze')
    END;
END;
SQL);
        }
    }

    public function down(): void
    {
        $this->dropSnapshotColumns();
        Schema::dropIfExists('spot_length_index_bands');
        Schema::dropIfExists('spot_length_index_schedules');
        $this->reinstallSqliteFreezeGuardsAfterTableRebuild();
    }

    private function widenLengthIndexColumns(): void
    {
        foreach (['calculation_positions', 'calculation_position_components', 'dispo_order_positions'] as $table) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'length_index')) {
                continue;
            }
            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->decimal('length_index', 8, 4)->nullable()->change();
            });
        }
    }

    private function addSnapshotColumns(): void
    {
        foreach (['calculation_positions', 'dispo_order_positions'] as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            Schema::table($table, function (Blueprint $blueprint) use ($table) {
                if (! Schema::hasColumn($table, 'spot_length_index_schedule_id')) {
                    $blueprint->unsignedBigInteger('spot_length_index_schedule_id')->nullable();
                }
                if (! Schema::hasColumn($table, 'spot_length_index_year')) {
                    $blueprint->unsignedSmallInteger('spot_length_index_year')->nullable();
                }
                if (! Schema::hasColumn($table, 'spot_length_index_scope')) {
                    $blueprint->string('spot_length_index_scope', 32)->nullable();
                }
                if (! Schema::hasColumn($table, 'spot_length_index_version')) {
                    $blueprint->unsignedInteger('spot_length_index_version')->nullable();
                }
            });
        }
    }

    private function dropSnapshotColumns(): void
    {
        foreach (['calculation_positions', 'dispo_order_positions'] as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            $drop = [];
            foreach (['spot_length_index_schedule_id', 'spot_length_index_year', 'spot_length_index_scope', 'spot_length_index_version'] as $column) {
                if (Schema::hasColumn($table, $column)) {
                    $drop[] = $column;
                }
            }
            if ($drop !== []) {
                Schema::table($table, function (Blueprint $blueprint) use ($drop) {
                    $blueprint->dropColumn($drop);
                });
            }
        }
    }

    private function seedOperational2026Standard(): void
    {
        $existing = DB::table('spot_length_index_schedules')
            ->where('price_year', 2026)
            ->where('scope_key', 'standard')
            ->where('status', 'active')
            ->first();

        if ($existing !== null) {
            return;
        }

        $now = now();
        $id = DB::table('spot_length_index_schedules')->insertGetId([
            'price_year' => 2026,
            'scope' => 'standard',
            'inventory_id' => null,
            'scope_key' => 'standard',
            'version_number' => 1,
            'status' => 'active',
            'lock_version' => 1,
            'active_scope_key' => '2026:standard',
            'created_by_user_id' => null,
            'activated_by_user_id' => null,
            'activated_at' => $now,
            'archived_at' => null,
            'superseded_schedule_id' => null,
            'notes' => 'PO-SPOT-INDEX-1 Migration: unveränderte operative Staffel 2026.',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        foreach (SpotLengthIndex::operational2026Bands() as $sort => $band) {
            DB::table('spot_length_index_bands')->insert([
                'spot_length_index_schedule_id' => $id,
                'min_seconds' => $band['min_seconds'],
                'max_seconds' => $band['max_seconds'],
                'index_value' => $band['index_value'],
                'sort' => $sort,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    private function backfillUnambiguous2026Pins(): void
    {
        $schedule = DB::table('spot_length_index_schedules')
            ->where('price_year', 2026)
            ->where('scope_key', 'standard')
            ->where('status', 'active')
            ->first();

        if ($schedule === null || ! Schema::hasTable('calculation_positions')) {
            return;
        }

        $positionsQuery = DB::table('calculation_positions')
            ->select('calculation_positions.id', 'calculation_positions.length_seconds', 'calculation_positions.length_index', 'price_lists.year')
            ->leftJoin('price_lists', 'price_lists.id', '=', 'calculation_positions.price_list_id')
            ->whereNotNull('calculation_positions.length_index')
            ->where('calculation_positions.length_seconds', '>', 0)
            ->orderBy('calculation_positions.id');

        if (Schema::hasColumn('calculation_positions', 'engine_profile_key')) {
            $positionsQuery->where('calculation_positions.engine_profile_key', 'spot_classic');
        } else {
            return;
        }

        $positions = $positionsQuery->get();

        foreach ($positions as $position) {
            if ((int) $position->year !== 2026) {
                continue;
            }

            try {
                $expected = SpotLengthIndex::forSeconds((int) $position->length_seconds, SpotLengthIndex::operational2026Bands());
            } catch (Throwable) {
                continue;
            }

            if (! is_numeric((string) $position->length_index) || ! is_numeric($expected)
                || bccomp((string) $position->length_index, $expected, 4) !== 0) {
                continue;
            }

            DB::table('calculation_positions')
                ->where('id', $position->id)
                ->whereNull('spot_length_index_schedule_id')
                ->update([
                    'spot_length_index_schedule_id' => $schedule->id,
                    'spot_length_index_year' => 2026,
                    'spot_length_index_scope' => 'standard',
                    'spot_length_index_version' => 1,
                ]);
        }

        if (! Schema::hasTable('dispo_order_positions')) {
            return;
        }

        $dispoQuery = DB::table('dispo_order_positions')
            ->select('dispo_order_positions.id', 'dispo_order_positions.length_seconds', 'dispo_order_positions.length_index', 'price_lists.year')
            ->leftJoin('price_lists', 'price_lists.id', '=', 'dispo_order_positions.price_list_id')
            ->whereNotNull('dispo_order_positions.length_index')
            ->where('dispo_order_positions.length_seconds', '>', 0)
            ->orderBy('dispo_order_positions.id');

        if (Schema::hasColumn('dispo_order_positions', 'engine_profile_key')) {
            $dispoQuery->where('dispo_order_positions.engine_profile_key', 'spot_classic');
        } else {
            return;
        }

        $dispoRows = $dispoQuery->get();

        foreach ($dispoRows as $row) {
            if ((int) $row->year !== 2026) {
                continue;
            }
            try {
                $expected = SpotLengthIndex::forSeconds((int) $row->length_seconds, SpotLengthIndex::operational2026Bands());
            } catch (Throwable) {
                continue;
            }
            if (! is_numeric((string) $row->length_index) || ! is_numeric($expected)
                || bccomp((string) $row->length_index, $expected, 4) !== 0) {
                continue;
            }
            DB::table('dispo_order_positions')
                ->where('id', $row->id)
                ->whereNull('spot_length_index_schedule_id')
                ->update([
                    'spot_length_index_schedule_id' => $schedule->id,
                    'spot_length_index_year' => 2026,
                    'spot_length_index_scope' => 'standard',
                    'spot_length_index_version' => 1,
                ]);
        }
    }
};
