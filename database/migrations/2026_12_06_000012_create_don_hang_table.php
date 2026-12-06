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
        Schema::create('don_hang', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->string('ma_don_hang', 32)->unique();
            $table->char('idempotency_key', 36);
            $table->char('request_hash', 64);

            $table->string('ten_nguoi_nhan', 150);
            $table->string('so_dien_thoai_nhan', 20);
            $table->string('hinh_thuc_nhan_hang', 30);
            $table->string('dia_chi_nhan_snapshot', 500);
            $table->string('ten_khu_ky_tuc_xa_snapshot', 150)->nullable();
            $table->decimal('vi_do_giao_hang', 10, 7)->nullable();
            $table->decimal('kinh_do_giao_hang', 10, 7)->nullable();
            $table->unsignedInteger('khoang_cach_met')->nullable();
            $table->json('cau_hinh_giao_hang_snapshot')->nullable();
            $table->string('ghi_chu_khach_hang', 500)->nullable();

            $table->unsignedBigInteger('tong_tien_hang');
            $table->unsignedBigInteger('giam_gia_phan_tram')->default(0);
            $table->unsignedBigInteger('giam_gia_co_dinh')->default(0);
            $table->unsignedBigInteger('tong_giam_gia')->default(0);
            $table->unsignedBigInteger('phi_giao_hang')->default(0);
            $table->unsignedBigInteger('tong_thanh_toan');

            $table->string('trang_thai', 30)->default('cho_xac_nhan');
            $table->string('phuong_thuc_thanh_toan', 30);
            $table->string('trang_thai_thanh_toan', 30)->default('chua_thanh_toan');
            $table->unsignedBigInteger('giao_dich_duoc_chap_nhan_id')->nullable();

            $table->dateTime('het_han_thanh_toan_at')->nullable();
            $table->dateTime('da_thanh_toan_at')->nullable();
            $table->dateTime('xac_nhan_at')->nullable();
            $table->dateTime('bat_dau_giao_at')->nullable();
            $table->dateTime('hoan_tat_at')->nullable();
            $table->dateTime('huy_at')->nullable();
            $table->dateTime('xac_nhan_tra_hang_at')->nullable();
            $table->dateTime('hoan_ton_at')->nullable();

            $table->string('ly_do_huy', 500)->nullable();
            $table->foreignId('nguoi_xac_nhan_tra_hang_id')->nullable();
            $table->foreignId('dia_chi_id')->nullable();
            $table->foreignId('khu_ky_tuc_xa_id')->nullable();
            $table->timestamps();

            $table->foreign('user_id', 'fk_dh_user')
                ->references('id')->on('users')->restrictOnDelete();

            $table->foreign('nguoi_xac_nhan_tra_hang_id', 'fk_dh_nguoi_xac_nhan_tra')
                ->references('id')->on('users')->restrictOnDelete();

            $table->foreign('dia_chi_id', 'fk_dh_dia_chi')
                ->references('id')->on('dia_chi')->nullOnDelete();

            $table->foreign('khu_ky_tuc_xa_id', 'fk_dh_ktx')
                ->references('id')->on('khu_ky_tuc_xa')->restrictOnDelete();

            $table->unique(['user_id', 'idempotency_key'], 'uq_dh_idempotency');
            $table->unique('giao_dich_duoc_chap_nhan_id', 'uq_dh_gd_chap_nhan');

            $table->index(['user_id', 'created_at'], 'idx_dh_user_created');
            $table->index(['trang_thai', 'created_at'], 'idx_dh_tt_created');
            $table->index(['trang_thai', 'hoan_tat_at'], 'idx_dh_tt_hoan_tat');
            $table->index(
                ['trang_thai', 'trang_thai_thanh_toan', 'het_han_thanh_toan_at'],
                'idx_dh_tt_tt_expiry'
            );
            $table->index('created_at', 'idx_dh_created');
        });

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("
                ALTER TABLE don_hang
ADD CONSTRAINT chk_dh_trang_thai CHECK (
    trang_thai IN (
        'cho_xac_nhan', 'dang_chuan_bi', 'san_sang',
        'dang_giao', 'hoan_tat', 'da_huy'
    )
),
ADD CONSTRAINT chk_dh_phuong_thuc CHECK (
    phuong_thuc_thanh_toan IN ('cod', 'momo', 'khong_can_thanh_toan')
),
ADD CONSTRAINT chk_dh_tt_thanh_toan CHECK (
    trang_thai_thanh_toan IN (
        'chua_thanh_toan', 'dang_xu_ly', 'da_thanh_toan',
        'that_bai', 'cho_hoan_tien', 'da_hoan_tien',
        'khong_can_thanh_toan'
    )
),
ADD CONSTRAINT chk_dh_hinh_thuc_nhan CHECK (
    hinh_thuc_nhan_hang IN (
        'nhan_tai_cua_hang', 'giao_ky_tuc_xa', 'giao_ngoai_ky_tuc_xa'
    )
),
ADD CONSTRAINT chk_dh_tong_giam CHECK (
    tong_giam_gia = giam_gia_phan_tram + giam_gia_co_dinh
),
ADD CONSTRAINT chk_dh_gioi_han_giam CHECK (
    tong_giam_gia <= tong_tien_hang
),
ADD CONSTRAINT chk_dh_tong_thanh_toan CHECK (
    CAST(tong_thanh_toan AS DECIMAL(21,0)) =
    CAST(tong_tien_hang AS DECIMAL(21,0))
    - CAST(tong_giam_gia AS DECIMAL(21,0))
    + CAST(phi_giao_hang AS DECIMAL(21,0))
),
ADD CONSTRAINT chk_dh_don_khong_dong CHECK (
    (
        tong_thanh_toan = 0
        AND phuong_thuc_thanh_toan = 'khong_can_thanh_toan'
        AND trang_thai_thanh_toan = 'khong_can_thanh_toan'
    )
    OR
    (
        tong_thanh_toan > 0
        AND phuong_thuc_thanh_toan IN ('cod', 'momo')
        AND trang_thai_thanh_toan <> 'khong_can_thanh_toan'
    )
),
ADD CONSTRAINT chk_dh_toa_do CHECK (
    (vi_do_giao_hang IS NULL AND kinh_do_giao_hang IS NULL)
    OR
    (
        vi_do_giao_hang IS NOT NULL
        AND kinh_do_giao_hang IS NOT NULL
        AND vi_do_giao_hang BETWEEN -90 AND 90
        AND kinh_do_giao_hang BETWEEN -180 AND 180
    )
),
ADD CONSTRAINT chk_dh_hoan_tat CHECK (
    trang_thai <> 'hoan_tat' OR hoan_tat_at IS NOT NULL
),
ADD CONSTRAINT chk_dh_huy CHECK (
    trang_thai <> 'da_huy'
    OR (huy_at IS NOT NULL AND ly_do_huy IS NOT NULL)
),
ADD CONSTRAINT chk_dh_xac_nhan_tra CHECK (
    xac_nhan_tra_hang_at IS NULL
    OR nguoi_xac_nhan_tra_hang_id IS NOT NULL
),
ADD CONSTRAINT chk_dh_hoan_ton CHECK (
    hoan_ton_at IS NULL
    OR bat_dau_giao_at IS NULL
    OR xac_nhan_tra_hang_at IS NOT NULL
)
            ");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('don_hang');
    }
};
