<?php

use App\Support\BookingSchedule;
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
        Schema::create('school_classes', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->json('breaks');
            $table->timestamps();
        });

        // A first class with the standard lab breaks, so the site works
        // straight away; the admin can rename it and add the others.
        DB::table('school_classes')->insert([
            'name' => 'Orario standard',
            'breaks' => json_encode((new BookingSchedule)->slots()->values()->all()),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('school_classes');
    }
};
