<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * IFTS has a 15 minute break at the end of every hour, from the 2nd to
 * the 5th lab hour.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $this->setBreaks([
            ['start' => '09:45', 'end' => '10:00'],
            ['start' => '10:45', 'end' => '11:00'],
            ['start' => '11:45', 'end' => '12:00'],
            ['start' => '12:45', 'end' => '13:00'],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $this->setBreaks([
            ['start' => '08:45', 'end' => '09:00'],
            ['start' => '09:45', 'end' => '10:00'],
            ['start' => '10:45', 'end' => '11:00'],
            ['start' => '11:45', 'end' => '12:00'],
            ['start' => '12:45', 'end' => '13:00'],
            ['start' => '13:45', 'end' => '14:00'],
        ]);
    }

    /**
     * @param  array<int, array{start: string, end: string}>  $breaks
     */
    protected function setBreaks(array $breaks): void
    {
        DB::table('school_classes')->where('name', 'IFTS')->update([
            'breaks' => json_encode($breaks),
            'updated_at' => now(),
        ]);
    }
};
