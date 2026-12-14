<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('books', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('categories')->restrictOnDelete();
            $table->string('isbn', 32)->unique();
            $table->string('title')->index();
            $table->string('author')->index();
            $table->string('publisher');
            $table->unsignedSmallInteger('publish_year')->index();
            $table->text('synopsis')->nullable();
            $table->string('cover_url')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('books');
    }
};
