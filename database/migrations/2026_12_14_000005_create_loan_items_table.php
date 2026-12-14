<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loan_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('loan_id')->constrained('loans')->cascadeOnDelete();
            $table->foreignId('copy_id')->constrained('book_copies')->restrictOnDelete();
            $table->dateTime('returned_at')->nullable();
            $table->enum('return_condition', ['good', 'damaged', 'lost'])->nullable();
            $table->enum('status', ['borrowed', 'returned', 'overdue'])->default('borrowed')->index();
            $table->timestamps();

            $table->index(['copy_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loan_items');
    }
};
