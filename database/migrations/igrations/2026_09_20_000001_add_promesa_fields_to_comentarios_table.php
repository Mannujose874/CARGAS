<?php 
// database/migrations/2026_09_20_000001_add_promesa_fields_to_comentarios_table.php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('comentarios', function (Blueprint $table) {
            $table->date('fecha_promesa')->nullable()->after('telefono');
            $table->decimal('monto_promesa', 12, 2)->nullable()->after('fecha_promesa');
        });
    }

    public function down(): void
    {
        Schema::table('comentarios', function (Blueprint $table) {
            $table->dropColumn(['fecha_promesa', 'monto_promesa']);
        });
    }
};