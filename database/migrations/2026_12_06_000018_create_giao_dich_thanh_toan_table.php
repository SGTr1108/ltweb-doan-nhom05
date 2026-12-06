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
        Schema::create('giao_dich_thanh_toan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('don_hang_id');
            $table->string('ma_giao_dich', 64)->unique();
            $table->string('phuong_thuc', 30);
            $table->string('ma_yeu_cau', 64)->unique();
            $table->string('ma_don_cong_thanh_toan', 64)->nullable()->unique();
            $table->string('ma_giao_dich_doi_tac', 100)->nullable();
            $table->unsignedBigInteger('so_tien_yeu_cau');
            $table->unsignedBigInteger('so_tien_thuc_thu')->default(0);
            $table->string('trang_thai', 30)->default('khoi_tao');
            $table->string('ma_ket_qua', 50)->nullable();
            $table->string('thong_diep_ket_qua', 500)->nullable();
            $table->text('url_thanh_toan')->nullable();
            $table->dateTime('het_han_luc')->nullable();
            $table->dateTime('thanh_cong_luc')->nullable();
            $table->dateTime('xac_minh_luc')->nullable();
            $table->string('nguon_xac_minh', 30)->nullable();
            $table->foreignId('nguoi_xac_nhan_id')->nullable();
            $table->json('du_lieu_doi_tac')->nullable();
            $table->dateTime('doi_soat_lan_cuoi_luc')->nullable();
            $table->unsignedInteger('so_lan_doi_soat')->default(0);
            $table->string('ly_do_bat_thuong', 500)->nullable();
            $table->timestamps();

            $table->foreign('don_hang_id', 'fk_gdtt_don_hang')
                ->references('id')->on('don_hang')->restrictOnDelete();

            $table->foreign('nguoi_xac_nhan_id', 'fk_gdtt_nguoi_xac_nhan')
                ->references('id')->on('users')->restrictOnDelete();

            $table->unique(
                ['phuong_thuc', 'ma_giao_dich_doi_tac'],
                'uq_gdtt_phuong_thuc_doi_tac'
            );

            $table->unique(['don_hang_id', 'id'], 'uq_gdtt_don_id');

            $table->index(['don_hang_id', 'trang_thai'], 'idx_gdtt_don_tt');
            $table->index(['trang_thai', 'het_han_luc'], 'idx_gdtt_tt_expiry');
            $table->index(
                ['trang_thai', 'doi_soat_lan_cuoi_luc'],
                'idx_gdtt_tt_doi_soat'
            );
            $table->index('created_at', 'idx_gdtt_created');
        });

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("
                ALTER TABLE giao_dich_thanh_toan
ADD CONSTRAINT chk_gdtt_tien_yeu_cau
    CHECK (so_tien_yeu_cau > 0),
ADD CONSTRAINT chk_gdtt_tien_thuc_thu
    CHECK (so_tien_thuc_thu >= 0),
ADD CONSTRAINT chk_gdtt_phuong_thuc
    CHECK (phuong_thuc IN ('cod', 'momo')),
ADD CONSTRAINT chk_gdtt_trang_thai CHECK (
    trang_thai IN (
        'khoi_tao', 'dang_xu_ly', 'thanh_cong',
        'that_bai', 'het_han', 'can_doi_soat'
    )
),
ADD CONSTRAINT chk_gdtt_thanh_cong CHECK (
    trang_thai <> 'thanh_cong'
    OR (
        so_tien_thuc_thu > 0
        AND thanh_cong_luc IS NOT NULL
        AND xac_minh_luc IS NOT NULL
        AND nguon_xac_minh IS NOT NULL
    )
),
ADD CONSTRAINT chk_gdtt_cod CHECK (
    phuong_thuc <> 'cod'
    OR trang_thai <> 'thanh_cong'
    OR nguoi_xac_nhan_id IS NOT NULL
),
ADD CONSTRAINT chk_gdtt_momo CHECK (
    phuong_thuc <> 'momo'
    OR trang_thai <> 'thanh_cong'
    OR ma_giao_dich_doi_tac IS NOT NULL
),
ADD CONSTRAINT chk_gdtt_doi_soat
    CHECK (so_lan_doi_soat >= 0)
            ");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('giao_dich_thanh_toan');
    }
};
