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
        Schema::create('ma_giam_gia', function (Blueprint $table) {
            $table->id();
            $table->string('ma', 30)->unique();
            $table->string('ten', 150);
            $table->text('mo_ta')->nullable();
            $table->string('loai_giam_gia', 20);
            $table->unsignedBigInteger('gia_tri');
            $table->unsignedBigInteger('gia_tri_don_toi_thieu')->default(0);
            $table->unsignedBigInteger('giam_toi_da')->nullable();
            $table->unsignedInteger('gioi_han_su_dung')->nullable();
            $table->dateTime('bat_dau_at');
            $table->dateTime('ket_thuc_at');
            $table->string('trang_thai', 20)->default('hoat_dong');
            $table->timestamps();

            $table->index(
                ['trang_thai', 'ket_thuc_at'],
                'idx_mgg_tt_ket_thuc'
            );
        });

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("
                ALTER TABLE ma_giam_gia
ADD CONSTRAINT chk_mgg_loai_gia_tri CHECK (
    (
        loai_giam_gia = 'phan_tram'
        AND gia_tri BETWEEN 1 AND 100
        AND (giam_toi_da IS NULL OR giam_toi_da > 0)
    )
    OR
    (
        loai_giam_gia = 'co_dinh'
        AND gia_tri > 0
        AND giam_toi_da IS NULL
    )
),
ADD CONSTRAINT chk_mgg_don_toi_thieu
    CHECK (gia_tri_don_toi_thieu >= 0),
ADD CONSTRAINT chk_mgg_gioi_han
    CHECK (gioi_han_su_dung IS NULL OR gioi_han_su_dung > 0),
ADD CONSTRAINT chk_mgg_thoi_gian
    CHECK (ket_thuc_at > bat_dau_at),
ADD CONSTRAINT chk_mgg_trang_thai
    CHECK (trang_thai IN ('hoat_dong', 'vo_hieu_hoa'))
            ");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ma_giam_gia');
    }
};
