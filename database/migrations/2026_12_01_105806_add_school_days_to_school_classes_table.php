<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Each class has lessons only on some days of the week (ISO days,
 * 1 = Monday ... 5 = Friday): IFTS from Monday to Wednesday, 4B on
 * Thursday and Friday.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('school_classes', function (Blueprint $table) {
            $table->json('school_days')->nullable()->after('name');
        });

        DB::table('school_classes')->update(['school_days' => json_encode([1, 2, 3, 4, 5])]);
        DB::table('school_classes')->where('name', 'IFTS')->update(['school_days' => json_encode([1, 2, 3])]);
        DB::table('school_classes')->where('name', '4B')->update(['school_days' => json_encode([4, 5])]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('school_classes', function (Blueprint $table) {
            $table->dropColumn('school_days');
        });
    }
};
