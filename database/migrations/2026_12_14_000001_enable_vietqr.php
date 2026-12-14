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
        $this->methods(true);
        Schema::create('sepay_events', function (Blueprint $table) {
            $table->unsignedBigInteger('id')->primary();
            $table->string('reference', 14)->nullable()->index();
            $table->unsignedBigInteger('amount')->nullable();
            $table->string('outcome', 32)->index();
            $table->timestamp('received_at');
        });
    }

    public function down(): void
    {
        if (DB::table('sepay_events')->exists() || DB::table('don_hang')->where('phuong_thuc_thanh_toan', 'vietqr')->exists()) {
            throw new RuntimeException('Keep VietQR records for reconciliation. Disable the feature instead.');
        }
        $this->methods(false);
        Schema::drop('sepay_events');
    }

    private function methods(bool $enabled): void
    {
        if (DB::connection()->getDriverName() === 'sqlite') {
            return;
        }
        $drop = str_contains(strtolower(DB::selectOne('SELECT VERSION() AS v')->v), 'mariadb')
            ? 'DROP CONSTRAINT' : 'DROP CHECK';
        $methods = $enabled ? "'cod','momo','vietqr'" : "'cod','momo'";
        DB::statement("ALTER TABLE don_hang
            $drop chk_dh_phuong_thuc, $drop chk_dh_don_khong_dong,
            ADD CONSTRAINT chk_dh_phuong_thuc CHECK (phuong_thuc_thanh_toan IN ($methods,'khong_can_thanh_toan')),
            ADD CONSTRAINT chk_dh_don_khong_dong CHECK (
                (tong_thanh_toan = 0 AND phuong_thuc_thanh_toan = 'khong_can_thanh_toan'
                    AND trang_thai_thanh_toan = 'khong_can_thanh_toan')
                OR (tong_thanh_toan > 0 AND phuong_thuc_thanh_toan IN ($methods)
                    AND trang_thai_thanh_toan <> 'khong_can_thanh_toan'))");
        DB::statement("ALTER TABLE giao_dich_thanh_toan $drop chk_gdtt_phuong_thuc,
            ADD CONSTRAINT chk_gdtt_phuong_thuc CHECK (phuong_thuc IN ($methods))");
    }
};
