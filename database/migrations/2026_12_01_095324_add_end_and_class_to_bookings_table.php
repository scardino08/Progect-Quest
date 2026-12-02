<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->string('end', 5)->nullable()->after('slot');
            $table->foreignId('school_class_id')->nullable()->after('user_id')->constrained()->nullOnDelete();
        });

        // Existing bookings were all 15 minute breaks of the standard timetable.
        $standardClass = DB::table('school_classes')->orderBy('id')->value('id');

        DB::table('bookings')->orderBy('id')->each(function (object $booking) use ($standardClass) {
            DB::table('bookings')->where('id', $booking->id)->update([
                'end' => date('H:i', strtotime($booking->slot) + 15 * 60),
                'school_class_id' => $standardClass,
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('school_class_id');
            $table->dropColumn('end');
        });
    }
};
