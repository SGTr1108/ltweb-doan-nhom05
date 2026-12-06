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
        if (DB::connection()->getDriverName() !== 'mysql') {
            return;
        }

        Schema::table('don_hang', function (Blueprint $table) {
            $table->foreign(
                ['id', 'giao_dich_duoc_chap_nhan_id'],
                'fk_dh_giao_dich_chap_nhan'
            )
                ->references(['don_hang_id', 'id'])
                ->on('giao_dich_thanh_toan')
                ->restrictOnDelete()
                ->restrictOnUpdate();
        });
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            return;
        }

        Schema::table('don_hang', function (Blueprint $table) {
            $table->dropForeign('fk_dh_giao_dich_chap_nhan');
        });
    }
};
