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
        Schema::create('cau_hinh_giao_hang', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->default(1)->primary();
            $table->string('ten_cua_hang', 150);
            $table->string('dia_chi_cua_hang', 500);
            $table->decimal('vi_do_cua_hang', 10, 7)->nullable();
            $table->decimal('kinh_do_cua_hang', 10, 7)->nullable();
            $table->unsignedBigInteger('phi_co_ban')->default(5000);
            $table->unsignedBigInteger('don_gia_moi_km')->default(3000);
            $table->unsignedBigInteger('phi_toi_thieu')->default(10000);
            $table->unsignedInteger('khoang_cach_toi_da_met')->default(10000);
            $table->unsignedTinyInteger('bat_giao_hang_ngoai')->default(0);
            $table->unsignedBigInteger('phien_ban')->default(1);
            $table->timestamps();
        });

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("
                ALTER TABLE cau_hinh_giao_hang
ADD CONSTRAINT chk_chgh_id CHECK (id = 1),
ADD CONSTRAINT chk_chgh_vi_do
    CHECK (vi_do_cua_hang IS NULL OR vi_do_cua_hang BETWEEN -90 AND 90),
ADD CONSTRAINT chk_chgh_kinh_do
    CHECK (kinh_do_cua_hang IS NULL OR kinh_do_cua_hang BETWEEN -180 AND 180),
ADD CONSTRAINT chk_chgh_cap_toa_do CHECK (
    (vi_do_cua_hang IS NULL AND kinh_do_cua_hang IS NULL)
    OR
    (vi_do_cua_hang IS NOT NULL AND kinh_do_cua_hang IS NOT NULL)
),
ADD CONSTRAINT chk_chgh_phi_co_ban
    CHECK (phi_co_ban >= 0),
ADD CONSTRAINT chk_chgh_don_gia
    CHECK (don_gia_moi_km > 0),
ADD CONSTRAINT chk_chgh_phi_toi_thieu
    CHECK (phi_toi_thieu >= 0),
ADD CONSTRAINT chk_chgh_khoang_cach
    CHECK (khoang_cach_toi_da_met > 0),
ADD CONSTRAINT chk_chgh_bat_giao_ngoai
    CHECK (bat_giao_hang_ngoai IN (0, 1)),
ADD CONSTRAINT chk_chgh_toa_do_giao_ngoai CHECK (
    bat_giao_hang_ngoai = 0
    OR
    (vi_do_cua_hang IS NOT NULL AND kinh_do_cua_hang IS NOT NULL)
),
ADD CONSTRAINT chk_chgh_phien_ban
    CHECK (phien_ban >= 1)
            ");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('cau_hinh_giao_hang');
    }
};
