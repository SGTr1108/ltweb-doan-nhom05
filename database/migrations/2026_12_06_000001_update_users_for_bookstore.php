<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('name', 100)->change();
            $table->string('so_dien_thoai', 15)->nullable();
            $table->string('vai_tro', 20)->default('customer');
            $table->string('trang_thai', 20)->default('hoat_dong');
        });

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("
                ALTER TABLE users
                ADD CONSTRAINT chk_users_vai_tro
                    CHECK (vai_tro IN ('customer', 'admin')),
                ADD CONSTRAINT chk_users_trang_thai
                    CHECK (trang_thai IN ('hoat_dong', 'vo_hieu_hoa'))
            ");
        }
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("
                ALTER TABLE users
                DROP CONSTRAINT chk_users_vai_tro,
                DROP CONSTRAINT chk_users_trang_thai
            ");
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'so_dien_thoai',
                'vai_tro',
                'trang_thai',
            ]);

            $table->string('name', 255)->change();
        });
    }
};
