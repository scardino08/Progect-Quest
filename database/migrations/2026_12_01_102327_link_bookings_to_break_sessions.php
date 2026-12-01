<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Breaks are now chosen by the admin one by one instead of following a
 * weekly timetable: every booking belongs to one of those breaks.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->foreignId('break_session_id')->nullable()->after('school_class_id')->constrained()->cascadeOnDelete();
        });

        // Turn the existing bookings into breaks, so nobody loses one.
        $now = now();
        $bookings = DB::table('bookings')->whereNotNull('school_class_id')->whereNotNull('end')->get();

        foreach ($bookings->groupBy(fn (object $booking) => implode('|', [$booking->school_class_id, substr($booking->date, 0, 10), $booking->slot, $booking->end])) as $group) {
            $first = $group->first();

            $sessionId = DB::table('break_sessions')->insertGetId([
                'school_class_id' => $first->school_class_id,
                'date' => substr($first->date, 0, 10),
                'start' => $first->slot,
                'end' => $first->end,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('bookings')->whereIn('id', $group->pluck('id'))->update(['break_session_id' => $sessionId]);
        }

        Schema::table('school_classes', function (Blueprint $table) {
            $table->dropColumn('breaks');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('school_classes', function (Blueprint $table) {
            $table->json('breaks')->nullable();
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('break_session_id');
        });
    }
};
