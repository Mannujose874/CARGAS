<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cargas_historial', function (Blueprint $table) {
            $table->id();
            $table->string('lote_id')->unique();
            $table->string('cartera', 20);
            $table->string('modo', 20)->default('reemplazar');
            $table->string('estado', 30)->nullable();
            $table->text('mensaje')->nullable();
            $table->unsignedInteger('procesados')->default(0);
            $table->unsignedInteger('insertados')->default(0);
            $table->unsignedInteger('total')->default(0);
            $table->boolean('terminado')->default(false);
            $table->text('error')->nullable();
            $table->foreignId('usuario_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cargas_historial');
    }
};
