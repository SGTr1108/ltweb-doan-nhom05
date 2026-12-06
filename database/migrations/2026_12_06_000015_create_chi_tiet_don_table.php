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
        Schema::create('chi_tiet_don', function (Blueprint $table) {
            $table->id();
            $table->foreignId('don_hang_id');
            $table->foreignId('san_pham_id');
            $table->string('ten_san_pham_snapshot', 255);
            $table->string('hinh_anh_snapshot', 255)->nullable();
            $table->unsignedBigInteger('don_gia');
            $table->unsignedInteger('so_luong');
            $table->unsignedBigInteger('thanh_tien');
            $table->timestamps();

            $table->foreign('don_hang_id', 'fk_ctdh_don_hang')
                ->references('id')->on('don_hang')->restrictOnDelete();

            $table->foreign('san_pham_id', 'fk_ctdh_san_pham')
                ->references('id')->on('san_pham')->restrictOnDelete();

            $table->unique(['don_hang_id', 'san_pham_id'], 'uq_ctdh_don_sp');
            $table->unique(['id', 'san_pham_id'], 'uq_ctdh_id_sp');
            $table->index('san_pham_id', 'idx_ctdh_san_pham');
        });

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("
                ALTER TABLE chi_tiet_don
ADD CONSTRAINT chk_ctdh_so_luong CHECK (so_luong > 0),
ADD CONSTRAINT chk_ctdh_don_gia CHECK (don_gia > 0),
ADD CONSTRAINT chk_ctdh_thanh_tien CHECK (
    CAST(thanh_tien AS DECIMAL(40,0)) =
    CAST(don_gia AS DECIMAL(40,0)) * so_luong
)
            ");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('chi_tiet_don');
    }
};
