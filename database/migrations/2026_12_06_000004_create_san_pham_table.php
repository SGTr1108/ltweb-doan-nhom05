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
        Schema::create('san_pham', function (Blueprint $table) {
            $table->id();
            $table->foreignId('danh_muc_id')->constrained('danh_muc')->restrictOnDelete();
            $table->string('ma_san_pham', 30)->unique();
            $table->string('ten', 255);
            $table->string('slug', 255)->unique();
            $table->text('mo_ta')->nullable();
            $table->unsignedBigInteger('gia_ban');
            $table->unsignedInteger('so_luong_ton')->default(0);
            $table->string('hinh_anh', 255)->nullable();
            $table->string('tac_gia', 255)->nullable();
            $table->string('nha_xuat_ban', 150)->nullable();
            $table->string('trang_thai', 20)->default('hoat_dong');
            $table->timestamps();

            $table->index(['danh_muc_id', 'trang_thai', 'gia_ban'], 'idx_sp_dm_tt_gia');
            $table->index(['trang_thai', 'gia_ban'], 'idx_sp_tt_gia');
            $table->index(['trang_thai', 'created_at'], 'idx_sp_tt_created');
            $table->index('so_luong_ton', 'idx_sp_ton');
        });

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("
                ALTER TABLE san_pham
ADD CONSTRAINT chk_sp_gia CHECK (gia_ban > 0),
ADD CONSTRAINT chk_sp_ton CHECK (so_luong_ton >= 0),
ADD CONSTRAINT chk_sp_trang_thai
CHECK (trang_thai IN ('hoat_dong', 'vo_hieu_hoa'))
            ");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('san_pham');
    }
};
