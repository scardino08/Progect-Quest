<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The standard lab breaks at the time of this migration.
     */
    private const STANDARD_BREAKS = [
        ['start' => '08:45', 'end' => '09:00'],
        ['start' => '09:45', 'end' => '10:00'],
        ['start' => '10:45', 'end' => '11:00'],
        ['start' => '11:45', 'end' => '12:00'],
        ['start' => '12:45', 'end' => '13:00'],
        ['start' => '13:45', 'end' => '14:00'],
    ];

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
            'breaks' => json_encode(self::STANDARD_BREAKS),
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
