<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lich_su_hop_nhat_gio_hang', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->uuid('merge_token');
            $table->char('payload_hash', 64);
            $table->json('result_snapshot');
            $table->dateTime('created_at');
            $table->foreign('user_id', 'fk_lshngh_user')->references('id')->on('users')->restrictOnDelete();
            $table->unique(['user_id', 'merge_token'], 'uq_lshngh_user_token');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lich_su_hop_nhat_gio_hang');
    }
};
