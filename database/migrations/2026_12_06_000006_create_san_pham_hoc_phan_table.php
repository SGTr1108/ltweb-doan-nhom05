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
        Schema::create('san_pham_hoc_phan', function (Blueprint $table) {
            $table->foreignId('san_pham_id')->constrained('san_pham')->cascadeOnDelete();
            $table->foreignId('hoc_phan_id')->constrained('hoc_phan')->cascadeOnDelete();
            $table->timestamps();

            $table->primary(['san_pham_id', 'hoc_phan_id']);
            $table->index(['hoc_phan_id', 'san_pham_id'], 'idx_sphp_hp_sp');
        });

    }

    public function down(): void
    {
        Schema::dropIfExists('san_pham_hoc_phan');
    }
};
