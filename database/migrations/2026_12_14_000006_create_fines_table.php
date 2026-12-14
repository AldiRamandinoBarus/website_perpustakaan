<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('loan_item_id')->constrained('loan_items')->restrictOnDelete();
            $table->foreignId('member_id')->constrained('users')->restrictOnDelete();
            $table->enum('reason', ['late', 'damaged', 'lost']);
            $table->unsignedInteger('amount');
            $table->boolean('is_paid')->default(false)->index();
            $table->dateTime('paid_at')->nullable();
            $table->timestamps();

            $table->index(['member_id', 'is_paid']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fines');
    }
};
