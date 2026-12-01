<?php

use App\Support\BookingSchedule;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The lab's classes are IFTS and 4B. The placeholder "Orario standard"
 * becomes IFTS, keeping its bookings; 4B starts with the same breaks.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('school_classes')
            ->where('name', 'Orario standard')
            ->whereNotExists(fn ($query) => $query->from('school_classes')->where('name', 'IFTS'))
            ->update(['name' => 'IFTS', 'updated_at' => now()]);

        foreach (['IFTS', '4B'] as $name) {
            if (DB::table('school_classes')->where('name', $name)->doesntExist()) {
                DB::table('school_classes')->insert([
                    'name' => $name,
                    'breaks' => json_encode((new BookingSchedule)->slots()->values()->all()),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('school_classes')->where('name', '4B')->whereNotExists(
            fn ($query) => $query->from('bookings')->whereColumn('bookings.school_class_id', 'school_classes.id'),
        )->delete();

        DB::table('school_classes')->where('name', 'IFTS')->update(['name' => 'Orario standard', 'updated_at' => now()]);
    }
};
