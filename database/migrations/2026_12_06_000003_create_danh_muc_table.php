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
        Schema::create('danh_muc', function (Blueprint $table) {
            $table->id();
            $table->string('ten', 100)->unique();
            $table->string('slug', 150)->unique();
            $table->text('mo_ta')->nullable();
            $table->string('trang_thai', 20)->default('hoat_dong');
            $table->timestamps();
        });

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("
                ALTER TABLE danh_muc
ADD CONSTRAINT chk_dm_trang_thai
CHECK (trang_thai IN ('hoat_dong', 'vo_hieu_hoa'))
            ");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('danh_muc');
    }
};
