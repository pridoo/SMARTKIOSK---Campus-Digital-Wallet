<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            // Naka-link sa Users table. Kapag binura ang user, bura rin ang history nito.
            $table->foreignId('user_id')->constrained()->onDelete('cascade'); 
            $table->enum('type', ['cash-in', 'cash-out', 'purchase']);
            $table->string('category')->nullable(); // meal, drink, snack
            $table->decimal('amount', 10, 2);
            $table->string('terminal'); // Canteen POS, Counter Hub, etc.
            $table->string('reference_no')->unique(); // Unique code para sa bawat bayad
            $table->timestamps();
        });
    }

    public function down(): void {
        Schema::dropIfExists('transactions');
    }
};