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
        Schema::create('danh_gia', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->foreignId('san_pham_id');
            $table->foreignId('chi_tiet_don_id');
            $table->unsignedTinyInteger('so_sao');
            $table->text('noi_dung')->nullable();
            $table->timestamps();

            $table->foreign('user_id', 'fk_dg_user')
                ->references('id')->on('users')->restrictOnDelete();

            $table->foreign('san_pham_id', 'fk_dg_san_pham')
                ->references('id')->on('san_pham')->restrictOnDelete();

            $table->foreign(
                ['chi_tiet_don_id', 'san_pham_id'],
                'fk_dg_chi_tiet_san_pham'
            )
                ->references(['id', 'san_pham_id'])
                ->on('chi_tiet_don')
                ->restrictOnDelete();

            $table->unique(['user_id', 'san_pham_id'], 'uq_dg_user_sp');
            $table->unique('chi_tiet_don_id', 'uq_dg_chi_tiet');

            $table->index(
                ['san_pham_id', 'created_at', 'id'],
                'idx_dg_sp_created'
            );

            $table->index(
                ['san_pham_id', 'so_sao'],
                'idx_dg_sp_sao'
            );
        });

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("
                ALTER TABLE danh_gia
ADD CONSTRAINT chk_dg_so_sao CHECK (so_sao BETWEEN 1 AND 5)
            ");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('danh_gia');
    }
};
