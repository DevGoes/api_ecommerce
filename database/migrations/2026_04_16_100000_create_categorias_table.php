<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categorias', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            $table->string('slug')->unique();
            $table->foreignId('categoria_pai_id')
                ->nullable()
                ->constrained('categorias')
                ->nullOnDelete();
            $table->timestamps();

            $table->index('categoria_pai_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categorias');
    }
};
