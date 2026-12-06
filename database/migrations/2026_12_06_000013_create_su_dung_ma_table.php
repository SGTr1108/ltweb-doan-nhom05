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
        Schema::create('su_dung_ma', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ma_giam_gia_id');
            $table->foreignId('user_id');
            $table->foreignId('don_hang_id')->nullable();
            $table->string('trang_thai', 20);
            $table->dateTime('giu_cho_at')->nullable();
            $table->dateTime('su_dung_at')->nullable();
            $table->dateTime('giai_phong_at')->nullable();
            $table->timestamps();

            $table->foreign('ma_giam_gia_id', 'fk_sdm_ma_giam_gia')
                ->references('id')->on('ma_giam_gia')->restrictOnDelete();

            $table->foreign('user_id', 'fk_sdm_user')
                ->references('id')->on('users')->restrictOnDelete();

            $table->foreign('don_hang_id', 'fk_sdm_don_hang')
                ->references('id')->on('don_hang')->restrictOnDelete();

            $table->unique(['ma_giam_gia_id', 'user_id'], 'uq_sdm_ma_user');
            $table->index(['ma_giam_gia_id', 'trang_thai'], 'idx_sdm_ma_tt');
            $table->index('user_id', 'idx_sdm_user');
            $table->index('don_hang_id', 'idx_sdm_don_hang');
        });

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("
                ALTER TABLE su_dung_ma
ADD CONSTRAINT chk_sdm_trang_thai CHECK (
    trang_thai IN ('giu_cho', 'da_su_dung', 'da_giai_phong')
),
ADD CONSTRAINT chk_sdm_du_lieu_trang_thai CHECK (
    don_hang_id IS NOT NULL
    AND giu_cho_at IS NOT NULL
    AND (
        (
            trang_thai = 'giu_cho'
            AND su_dung_at IS NULL
            AND giai_phong_at IS NULL
        )
        OR
        (
            trang_thai = 'da_su_dung'
            AND su_dung_at IS NOT NULL
            AND giai_phong_at IS NULL
        )
        OR
        (
            trang_thai = 'da_giai_phong'
            AND su_dung_at IS NULL
            AND giai_phong_at IS NOT NULL
        )
    )
)
            ");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('su_dung_ma');
    }
};
