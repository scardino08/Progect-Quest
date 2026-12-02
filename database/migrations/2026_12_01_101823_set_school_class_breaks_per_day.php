<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Breaks can now change with the day of the week: store them per ISO day
 * (1 = Monday ... 5 = Friday) and set IFTS's Monday breaks.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach (DB::table('school_classes')->get() as $class) {
            $breaks = json_decode($class->breaks, true) ?? [];

            if (array_is_list($breaks)) {
                $breaks = array_fill_keys([1, 2, 3, 4, 5], $breaks);
            }

            if ($class->name === 'IFTS') {
                $breaks[1] = [
                    ['start' => '10:00', 'end' => '10:15'],
                    ['start' => '11:00', 'end' => '11:15'],
                    ['start' => '12:00', 'end' => '12:15'],
                ];
            }

            DB::table('school_classes')->where('id', $class->id)->update(['breaks' => json_encode($breaks), 'updated_at' => now()]);
        }
    }

    /**
     * Reverse the migrations: keep each class's Tuesday breaks for every day.
     */
    public function down(): void
    {
        foreach (DB::table('school_classes')->get() as $class) {
            $breaks = json_decode($class->breaks, true) ?? [];

            if (! array_is_list($breaks)) {
                DB::table('school_classes')->where('id', $class->id)->update(['breaks' => json_encode($breaks[2] ?? $breaks['2'] ?? [])]);
            }
        }
    }
};
