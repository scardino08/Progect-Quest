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
        Schema::table('headsets', function (Blueprint $table) {
            $table->string('model')->nullable()->after('name');
        });

        // Fill in the model of the existing headsets from their name.
        DB::table('headsets')->where('name', 'like', 'Meta Quest 3%')->update(['model' => 'quest-3']);
        DB::table('headsets')->where('name', 'like', 'Meta Quest 2%')->update(['model' => 'quest-2']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('headsets', function (Blueprint $table) {
            $table->dropColumn('model');
        });
    }
};
