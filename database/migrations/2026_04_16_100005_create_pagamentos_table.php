<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pagamentos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pedido_id')->constrained('pedidos')->cascadeOnDelete();
            $table->string('metodo', 30);
            $table->string('status', 30)->default('pendente');
            $table->decimal('valor', 12, 2);
            $table->string('transacao_id')->nullable()->unique();
            $table->timestamp('pago_em')->nullable();
            $table->timestamps();

            $table->index(['pedido_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pagamentos');
    }
};
