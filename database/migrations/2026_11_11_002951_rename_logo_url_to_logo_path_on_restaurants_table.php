<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Logos are now uploaded files, so the column stores a storage path instead of a URL.
     */
    public function up(): void
    {
        Schema::table('restaurants', function (Blueprint $table) {
            $table->renameColumn('logo_url', 'logo_path');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('restaurants', function (Blueprint $table) {
            $table->renameColumn('logo_path', 'logo_url');
        });
    }
};
