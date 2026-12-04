<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('recipient_name', 100);
            $table->string('phone', 20);
            $table->enum('delivery_type', ['dormitory', 'external'])->default('dormitory');
            $table->string('dormitory_block', 50)->nullable(); // Khu ký túc xá (nếu có)
            $table->string('address_detail', 255); // Phòng KTX hoặc địa chỉ nhà bên ngoài
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_addresses');
    }
};
