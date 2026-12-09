<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Small fixed lists of choices (e.g. location types), one row per choice. The lists are kept in code:
     * every change to an item is a migration, so every database has the same items. Items are never
     * deleted, only switched off, so whatever uses them keeps working.
     */
    public function up(): void
    {
        Schema::create('list_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('list');
            $table->string('name');
            $table->unsignedInteger('display_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['list', 'name']);
            $table->index(['list', 'display_order']);
        });

        $now = now();

        DB::table('list_items')->insert(collect(['Table', 'Booth', 'Barstool', 'High-top'])
            ->map(fn (string $name, int $index): array => [
                'id' => (string) Str::uuid7(),
                'list' => 'location_types',
                'name' => $name,
                'display_order' => $index + 1,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ])
            ->all());
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('list_items');
    }
};
