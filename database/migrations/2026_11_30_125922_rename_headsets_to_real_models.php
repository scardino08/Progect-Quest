<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The lab owns one Meta Quest 2 and four Meta Quest 3. Rename the five
 * placeholder headsets, leaving alone any that an admin already renamed.
 */
return new class extends Migration
{
    /**
     * @var array<string, string>
     */
    protected array $names = [
        'Meta Quest 1' => 'Meta Quest 2',
        'Meta Quest 2' => 'Meta Quest 3 n. 1',
        'Meta Quest 3' => 'Meta Quest 3 n. 2',
        'Meta Quest 4' => 'Meta Quest 3 n. 3',
        'Meta Quest 5' => 'Meta Quest 3 n. 4',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $this->rename($this->names);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $this->rename(array_flip($this->names));
    }

    /**
     * @param  array<string, string>  $names
     */
    protected function rename(array $names): void
    {
        $placeholders = DB::table('headsets')->whereIn('name', array_keys($names))->orderBy('id')->pluck('name', 'id');

        // Only rename when all five are still untouched, so names never clash.
        if ($placeholders->count() !== count($names)) {
            return;
        }

        foreach ($placeholders as $id => $name) {
            DB::table('headsets')->where('id', $id)->update(['name' => $names[$name], 'updated_at' => now()]);
        }
    }
};
