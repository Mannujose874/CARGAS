<?php
// database/migrations/2026_09_11_000002_create_gestor_accesos_table.php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gestor_accesos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->enum('cartera', ['general', 'rac', 'bbva']);
            $table->json('columnas_visibles'); // ej: ["nom_deu","num_cre","sal_cua"]
            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->unique(['user_id', 'cartera']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gestor_accesos');
    }
};