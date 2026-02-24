<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('wallets', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('currency', 20);
            $table->decimal('balance', 24, 8)->default(0);
            $table->decimal('hold_balance', 24, 8)->default(0);
            $table->timestamps();

            $table->unique(['user_id', 'currency']);
            // Для упрощения примера предполагаем таблицу users по умолчанию
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wallets');
    }
};


