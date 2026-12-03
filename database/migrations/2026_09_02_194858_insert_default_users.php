<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

return new class extends Migration
{
    /**
     * Ejecutar la migración.
     */
    public function up(): void
    {
        DB::table('users')->insert([
            [
                'name' => 'Administrador',
                'email' => 'admin@bujic.mx',
                'password' => Hash::make('Admin12345'),
                'role' => 'admin',
                'activo' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Sistemas',
                'email' => 'sistemas@bujic.mx',
                'password' => Hash::make('Sistemas12345'),
                'role' => 'sistemas',
                'activo' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    /**
     * Revertir la migración.
     */
    public function down(): void
    {
        DB::table('users')
            ->whereIn('email', [
                'admin@bujic.mx',
                'sistemas@bujic.mx',
            ])
            ->delete();
    }
};