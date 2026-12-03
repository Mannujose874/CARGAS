<?php

// database/migrations/2026_09_11_000003_create_comentarios_table.php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comentarios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->enum('cartera', ['general', 'rac', 'bbva']);
            $table->unsignedBigInteger('registro_id'); // id del registro en su tabla de cartera
            $table->text('comentario');
            $table->timestamps();

            $table->index(['cartera', 'registro_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comentarios');
    }
};