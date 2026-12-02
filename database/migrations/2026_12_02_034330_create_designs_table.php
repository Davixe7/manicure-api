<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('designs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title'); // Ej: French Minimalista Dorado
            $table->string('category'); // Minimalista, Nail Art 3D, Novias, Acrílico
            $table->string('image_path'); // Ruta donde guardarás las fotos que estás buscando
            $table->decimal('estimated_price', 8, 2)->nullable();
            $table->boolean('is_featured')->default(false); // Para destacar en el inicio
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('designs');
    }
};
