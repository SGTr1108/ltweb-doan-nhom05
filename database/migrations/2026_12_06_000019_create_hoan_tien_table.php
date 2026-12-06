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
        Schema::create('hoan_tien', function (Blueprint $table) {
            $table->id();
            $table->foreignId('giao_dich_thanh_toan_id');
            $table->string('ma_hoan_tien', 64)->unique();
            $table->string('khoa_nghiep_vu', 100)->unique();
            $table->string('ma_yeu_cau', 64)->unique();
            $table->string('ma_hoan_tien_doi_tac', 100)->nullable()->unique();
            $table->unsignedBigInteger('so_tien_yeu_cau');
            $table->unsignedBigInteger('so_tien_da_hoan')->default(0);
            $table->string('ly_do', 500);
            $table->string('loai_ly_do', 30);
            $table->string('trang_thai', 30)->default('cho_xu_ly');
            $table->foreignId('nguoi_yeu_cau_id')->nullable();
            $table->foreignId('nguoi_xac_nhan_id')->nullable();
            $table->string('ma_ket_qua', 50)->nullable();
            $table->string('thong_diep_ket_qua', 500)->nullable();
            $table->json('du_lieu_doi_tac')->nullable();
            $table->dateTime('yeu_cau_luc');
            $table->dateTime('gui_doi_tac_luc')->nullable();
            $table->dateTime('hoan_thanh_luc')->nullable();
            $table->dateTime('xac_minh_luc')->nullable();
            $table->dateTime('doi_soat_lan_cuoi_luc')->nullable();
            $table->unsignedInteger('so_lan_doi_soat')->default(0);
            $table->timestamps();

            $table->foreign('giao_dich_thanh_toan_id', 'fk_ht_giao_dich')
                ->references('id')->on('giao_dich_thanh_toan')
                ->restrictOnDelete();

            $table->foreign('nguoi_yeu_cau_id', 'fk_ht_nguoi_yeu_cau')
                ->references('id')->on('users')->restrictOnDelete();

            $table->foreign('nguoi_xac_nhan_id', 'fk_ht_nguoi_xac_nhan')
                ->references('id')->on('users')->restrictOnDelete();

            $table->index(
                ['giao_dich_thanh_toan_id', 'trang_thai'],
                'idx_ht_gd_tt'
            );

            $table->index(
                ['trang_thai', 'doi_soat_lan_cuoi_luc'],
                'idx_ht_tt_doi_soat'
            );

            $table->index('created_at', 'idx_ht_created');
        });

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("
                ALTER TABLE hoan_tien
ADD CONSTRAINT chk_ht_tien_yeu_cau
    CHECK (so_tien_yeu_cau > 0),
ADD CONSTRAINT chk_ht_tien_da_hoan
    CHECK (so_tien_da_hoan >= 0),
ADD CONSTRAINT chk_ht_gioi_han
    CHECK (so_tien_da_hoan <= so_tien_yeu_cau),
ADD CONSTRAINT chk_ht_loai_ly_do CHECK (
    loai_ly_do IN (
        'huy_don', 'thanh_toan_trung',
        'thanh_cong_muon', 'sai_so_tien'
    )
),
ADD CONSTRAINT chk_ht_trang_thai CHECK (
    trang_thai IN (
        'cho_xu_ly', 'dang_xu_ly', 'can_doi_soat',
        'thanh_cong', 'that_bai'
    )
),
ADD CONSTRAINT chk_ht_thanh_cong CHECK (
    trang_thai <> 'thanh_cong'
    OR (
        so_tien_da_hoan = so_tien_yeu_cau
        AND hoan_thanh_luc IS NOT NULL
        AND xac_minh_luc IS NOT NULL
    )
),
ADD CONSTRAINT chk_ht_doi_soat
    CHECK (so_lan_doi_soat >= 0)
            ");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('hoan_tien');
    }
};
