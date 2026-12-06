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
        Schema::create('lich_su_trang_thai_don', function (Blueprint $table) {
            $table->id();
            $table->foreignId('don_hang_id');
            $table->string('trang_thai_cu', 30)->nullable();
            $table->string('trang_thai_moi', 30);
            $table->foreignId('nguoi_thuc_hien_id')->nullable();
            $table->string('nguon_thuc_hien', 20);
            $table->string('ly_do', 500)->nullable();
            $table->string('ma_su_kien', 100)->unique();
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('don_hang_id', 'fk_lsd_don_hang')
                ->references('id')->on('don_hang')->restrictOnDelete();

            $table->foreign('nguoi_thuc_hien_id', 'fk_lsd_nguoi_thuc_hien')
                ->references('id')->on('users')->restrictOnDelete();

            $table->index(
                ['don_hang_id', 'created_at', 'id'],
                'idx_lsd_don_created'
            );
        });

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("
                ALTER TABLE lich_su_trang_thai_don
ADD CONSTRAINT chk_lsd_tt_cu CHECK (
    trang_thai_cu IS NULL OR trang_thai_cu IN (
        'cho_xac_nhan', 'dang_chuan_bi', 'san_sang',
        'dang_giao', 'hoan_tat', 'da_huy'
    )
),
ADD CONSTRAINT chk_lsd_tt_moi CHECK (
    trang_thai_moi IN (
        'cho_xac_nhan', 'dang_chuan_bi', 'san_sang',
        'dang_giao', 'hoan_tat', 'da_huy'
    )
),
ADD CONSTRAINT chk_lsd_thay_doi CHECK (
    trang_thai_cu IS NULL OR trang_thai_cu <> trang_thai_moi
),
ADD CONSTRAINT chk_lsd_nguon CHECK (
    (nguon_thuc_hien = 'system' AND nguoi_thuc_hien_id IS NULL)
    OR
    (
        nguon_thuc_hien IN ('customer', 'admin')
        AND nguoi_thuc_hien_id IS NOT NULL
    )
)
            ");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('lich_su_trang_thai_don');
    }
};
