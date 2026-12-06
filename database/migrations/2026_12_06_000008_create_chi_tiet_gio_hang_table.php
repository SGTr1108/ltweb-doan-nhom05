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
        Schema::create('chi_tiet_gio_hang', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gio_hang_id');
            $table->foreignId('san_pham_id');
            $table->unsignedInteger('so_luong')->default(1);
            $table->timestamps();

            $table->foreign('gio_hang_id', 'fk_ctgh_gio_hang')
                ->references('id')->on('gio_hang')->cascadeOnDelete();

            $table->foreign('san_pham_id', 'fk_ctgh_san_pham')
                ->references('id')->on('san_pham')->restrictOnDelete();

            $table->unique(
                ['gio_hang_id', 'san_pham_id'],
                'uq_ctgh_gio_hang_san_pham'
            );
        });

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("
                ALTER TABLE chi_tiet_gio_hang
ADD CONSTRAINT chk_ctgh_so_luong CHECK (so_luong > 0)
            ");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('chi_tiet_gio_hang');
    }
};
