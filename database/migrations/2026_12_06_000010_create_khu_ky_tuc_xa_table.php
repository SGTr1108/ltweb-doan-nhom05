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
        Schema::create('khu_ky_tuc_xa', function (Blueprint $table) {
            $table->id();
            $table->string('ma_khu', 30)->unique('uq_ktx_ma_khu');
            $table->string('ten_khu', 150);
            $table->string('dia_chi', 500);
            $table->unsignedBigInteger('phi_giao_hang');
            $table->string('ghi_chu', 500)->nullable();
            $table->unsignedTinyInteger('trang_thai')->default(1);
            $table->timestamps();

            $table->index(
                ['trang_thai', 'ten_khu'],
                'idx_ktx_tt_ten'
            );
        });

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("
                ALTER TABLE khu_ky_tuc_xa
ADD CONSTRAINT chk_ktx_phi_giao_hang
    CHECK (phi_giao_hang >= 0),
ADD CONSTRAINT chk_ktx_trang_thai
    CHECK (trang_thai IN (0, 1))
            ");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('khu_ky_tuc_xa');
    }
};
