<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pedidos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cliente_id')->constrained('clientes')->restrictOnDelete();
            $table->string('status', 30)->default('pendente');
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('desconto', 12, 2)->default(0);
            $table->decimal('frete', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);
            $table->text('observacoes')->nullable();
            $table->timestamp('realizado_em')->nullable();
            $table->timestamps();

            $table->index(['cliente_id', 'realizado_em']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pedidos');
    }
};
