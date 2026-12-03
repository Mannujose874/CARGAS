<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            // En Postgres, enum() de Laravel es un varchar con un CHECK.
            DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_role_check');
            DB::statement("ALTER TABLE users ADD CONSTRAINT users_role_check CHECK (role IN ('admin','sistemas','gestor'))");
            return;
        }

        DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('admin','sistemas','gestor') NOT NULL");
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_role_check');
            DB::statement("ALTER TABLE users ADD CONSTRAINT users_role_check CHECK (role IN ('admin','sistemas'))");
            return;
        }

        DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('admin','sistemas') NOT NULL");
    }
};
