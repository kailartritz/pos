<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Every location has a type from the location_types list (Table, Booth, Barstool, ...).
     * Existing locations start as Table. A type in use can't be removed from list_items.
     */
    public function up(): void
    {
        Schema::table('locations', function (Blueprint $table) {
            $table->uuid('location_type_id')->nullable()->after('area_id');
        });

        DB::table('locations')->update([
            'location_type_id' => DB::table('list_items')
                ->where('list', 'location_types')
                ->where('name', 'Table')
                ->value('id'),
        ]);

        Schema::table('locations', function (Blueprint $table) {
            $table->uuid('location_type_id')->nullable(false)->change();
            $table->foreign('location_type_id')->references('id')->on('list_items')->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('locations', function (Blueprint $table) {
            $table->dropForeign(['location_type_id']);
            $table->dropColumn('location_type_id');
        });
    }
};
