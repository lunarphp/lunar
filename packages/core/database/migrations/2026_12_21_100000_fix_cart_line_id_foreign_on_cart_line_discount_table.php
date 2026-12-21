<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Lunar\Base\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $table = $this->prefix.'cart_line_discount';
        $lines = $this->prefix.'cart_lines';

        $current = collect(Schema::getForeignKeys($table))
            ->first(fn ($foreignKey) => $foreignKey['columns'] === ['cart_line_id']);

        if ($current && $current['foreign_table'] === $lines) {
            return;
        }

        // The old key pointed at carts, so rows for deleted cart lines could
        // survive. Nothing can read them, and the new key would reject them.
        DB::table($table)
            ->whereNotIn('cart_line_id', DB::table($lines)->select('id'))
            ->delete();

        Schema::table($table, function (Blueprint $blueprint) use ($current, $lines) {
            // A failed earlier attempt on MySQL can leave no key to drop.
            if ($current) {
                $blueprint->dropForeign(['cart_line_id']);
            }

            $blueprint->foreign('cart_line_id')->references('id')->on($lines)->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        // Restoring the key to carts would reintroduce the bug.
    }
};
