<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY role VARCHAR(255) NOT NULL DEFAULT 'user'");
        }

        DB::table('users')->where('role', 'customer')->update(['role' => 'user']);
        DB::table('users')->whereNotIn('role', ['admin', 'user'])->update(['role' => 'user']);
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY role VARCHAR(255) NOT NULL DEFAULT 'customer'");
        }

        DB::table('users')->where('role', 'user')->update(['role' => 'customer']);

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY role ENUM('admin', 'customer') NOT NULL DEFAULT 'customer'");
        } elseif (Schema::hasColumn('users', 'role')) {
            DB::statement("UPDATE users SET role = 'customer' WHERE role NOT IN ('admin', 'customer')");
        }
    }
};
