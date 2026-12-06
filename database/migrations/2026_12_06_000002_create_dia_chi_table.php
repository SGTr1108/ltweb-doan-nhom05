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
        Schema::create('dia_chi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('ten_nguoi_nhan', 100);
            $table->string('so_dien_thoai', 15);
            $table->string('dia_chi_chi_tiet', 255);
            $table->string('phuong_xa', 100);
            $table->string('tinh_thanh', 100);
            $table->decimal('vi_do', 10, 7)->nullable();
            $table->decimal('kinh_do', 10, 7)->nullable();
            $table->boolean('la_mac_dinh')->default(false);
            $table->unsignedBigInteger('user_mac_dinh_id')
                ->nullable()
                ->storedAs('CASE WHEN la_mac_dinh = 1 THEN user_id ELSE NULL END');
            $table->unique('user_mac_dinh_id');
            $table->index(['user_id', 'la_mac_dinh']);
            $table->timestamps();
        });

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("
                ALTER TABLE dia_chi
ADD CONSTRAINT chk_dc_mac_dinh CHECK (la_mac_dinh IN (0, 1)),
ADD CONSTRAINT chk_dc_toa_do CHECK (
    (vi_do IS NULL AND kinh_do IS NULL)
    OR
    (vi_do IS NOT NULL AND kinh_do IS NOT NULL
    AND vi_do BETWEEN -90 AND 90
    AND kinh_do BETWEEN -180 AND 180)
)
            ");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('dia_chi');
    }
};
