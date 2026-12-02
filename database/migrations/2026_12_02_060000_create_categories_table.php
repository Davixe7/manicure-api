<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('slug')->unique();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        $initialCategories = ['Minimalista', 'Nail Art 3D', 'Novias', 'Acrílico'];

        if (Schema::hasTable('designs')) {
            $existingFromDesigns = DB::table('designs')
                ->whereNotNull('category')
                ->where('category', '!=', '')
                ->pluck('category')
                ->unique()
                ->values()
                ->all();

            $initialCategories = array_values(array_unique(array_merge($initialCategories, $existingFromDesigns)));
        }

        foreach ($initialCategories as $index => $name) {
            DB::table('categories')->insertOrIgnore([
                'name' => $name,
                'slug' => Str::slug($name),
                'is_active' => true,
                'sort_order' => $index + 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
