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
        Schema::create('quote_requests', function (Blueprint $table) {
            $table->id();
            $table->string('client_name');
            $table->string('client_phone');
            $table->string('reference_image_path')->nullable(); // Foto de inspiración subida por la clienta
            $table->text('description'); // Largo deseado, técnica, pedrería, etc.
            $table->decimal('quoted_price', 8, 2)->nullable();
            $table->enum('status', ['new', 'quoted', 'converted'])->default('new');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('quote_requests');
    }
};
