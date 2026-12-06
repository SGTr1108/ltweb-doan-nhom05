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
        Schema::create('don_hang_ma_giam_gia', function (Blueprint $table) {
            $table->id();
            $table->foreignId('don_hang_id');
            $table->foreignId('ma_giam_gia_id');
            $table->string('ma_snapshot', 30);
            $table->string('ten_snapshot', 150);
            $table->string('loai_giam_gia', 20);
            $table->unsignedBigInteger('gia_tri_snapshot');
            $table->unsignedBigInteger('don_toi_thieu_snapshot');
            $table->unsignedBigInteger('giam_toi_da_snapshot')->nullable();
            $table->unsignedBigInteger('co_so_tinh_giam');
            $table->unsignedBigInteger('so_tien_giam');
            $table->timestamps();

            $table->foreign('don_hang_id', 'fk_dhmg_don_hang')
                ->references('id')->on('don_hang')->restrictOnDelete();

            $table->foreign('ma_giam_gia_id', 'fk_dhmg_ma_giam_gia')
                ->references('id')->on('ma_giam_gia')->restrictOnDelete();

            $table->unique(['don_hang_id', 'loai_giam_gia'], 'uq_dhmg_don_loai');
            $table->unique(['don_hang_id', 'ma_giam_gia_id'], 'uq_dhmg_don_ma');
        });

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("
                ALTER TABLE don_hang_ma_giam_gia
ADD CONSTRAINT chk_dhmg_loai_giam_gia CHECK (
    loai_giam_gia IN ('phan_tram', 'co_dinh')
),
ADD CONSTRAINT chk_dhmg_so_tien_giam CHECK (
    so_tien_giam > 0 AND so_tien_giam <= co_so_tinh_giam
),
ADD CONSTRAINT chk_dhmg_gia_tri_snapshot CHECK (
    (
        loai_giam_gia = 'phan_tram'
        AND gia_tri_snapshot BETWEEN 1 AND 100
        AND (
            giam_toi_da_snapshot IS NULL
            OR (
                giam_toi_da_snapshot > 0
                AND so_tien_giam <= giam_toi_da_snapshot
            )
        )
    )
    OR
    (
        loai_giam_gia = 'co_dinh'
        AND gia_tri_snapshot > 0
        AND giam_toi_da_snapshot IS NULL
        AND so_tien_giam <= gia_tri_snapshot
    )
)
            ");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('don_hang_ma_giam_gia');
    }
};
