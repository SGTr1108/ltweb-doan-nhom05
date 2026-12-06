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
        Schema::create('lien_he', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable();
            $table->string('ho_ten', 100);
            $table->string('email', 255);
            $table->string('so_dien_thoai', 20)->nullable();
            $table->string('tieu_de', 200);
            $table->text('noi_dung');
            $table->string('trang_thai', 30)->default('moi');
            $table->timestamps();

            $table->foreign('user_id', 'fk_lh_user')
                ->references('id')->on('users')->nullOnDelete();

            $table->index('user_id', 'idx_lh_user');
            $table->index(
                ['trang_thai', 'created_at'],
                'idx_lh_tt_created'
            );
        });

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("
                ALTER TABLE lien_he
ADD CONSTRAINT chk_lh_trang_thai CHECK (
    trang_thai IN ('moi', 'dang_xu_ly', 'da_xu_ly')
)
            ");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('lien_he');
    }
};
