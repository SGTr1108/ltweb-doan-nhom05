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
        Schema::create('bien_dong_ton_kho', function (Blueprint $table) {
            $table->id();
            $table->foreignId('san_pham_id');
            $table->foreignId('chi_tiet_don_hang_id')->nullable();
            $table->string('loai_bien_dong', 30);
            $table->bigInteger('so_luong_thay_doi');
            $table->unsignedInteger('ton_truoc');
            $table->unsignedInteger('ton_sau');
            $table->string('ly_do', 500);
            $table->foreignId('nguoi_thuc_hien_id')->nullable();
            $table->string('ma_nghiep_vu', 100)->unique();
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('san_pham_id', 'fk_bdt_san_pham')
                ->references('id')->on('san_pham')->restrictOnDelete();

            $table->foreign('chi_tiet_don_hang_id', 'fk_bdt_chi_tiet_don')
                ->references('id')->on('chi_tiet_don')->restrictOnDelete();

            $table->foreign('nguoi_thuc_hien_id', 'fk_bdt_nguoi_thuc_hien')
                ->references('id')->on('users')->restrictOnDelete();

            $table->unique(
                ['chi_tiet_don_hang_id', 'loai_bien_dong'],
                'uq_bdt_chi_tiet_loai'
            );

            $table->index(
                ['san_pham_id', 'created_at', 'id'],
                'idx_bdt_sp_created'
            );
        });

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("
                ALTER TABLE bien_dong_ton_kho
ADD CONSTRAINT chk_bdt_loai CHECK (
    loai_bien_dong IN ('khoi_tao', 'ban_hang', 'hoan_ton', 'dieu_chinh')
),
ADD CONSTRAINT chk_bdt_so_luong CHECK (so_luong_thay_doi <> 0),
ADD CONSTRAINT chk_bdt_cong_thuc CHECK (
    CAST(ton_sau AS DECIMAL(21,0)) =
    CAST(ton_truoc AS DECIMAL(21,0)) + so_luong_thay_doi
),
ADD CONSTRAINT chk_bdt_dau CHECK (
    (loai_bien_dong IN ('khoi_tao', 'hoan_ton') AND so_luong_thay_doi > 0)
    OR (loai_bien_dong = 'ban_hang' AND so_luong_thay_doi < 0)
    OR (loai_bien_dong = 'dieu_chinh' AND so_luong_thay_doi <> 0)
),
ADD CONSTRAINT chk_bdt_chi_tiet CHECK (
    (
        loai_bien_dong IN ('ban_hang', 'hoan_ton')
        AND chi_tiet_don_hang_id IS NOT NULL
    )
    OR
    (
        loai_bien_dong IN ('khoi_tao', 'dieu_chinh')
        AND chi_tiet_don_hang_id IS NULL
    )
)
            ");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('bien_dong_ton_kho');
    }
};
