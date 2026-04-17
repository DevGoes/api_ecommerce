<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pedido extends Model
{
    use HasFactory;

    protected $table = 'pedidos';

    public const STATUS_PENDENTE = 'pendente';
    public const STATUS_PAGO = 'pago';
    public const STATUS_ENVIADO = 'enviado';
    public const STATUS_ENTREGUE = 'entregue';
    public const STATUS_CANCELADO = 'cancelado';

    public const STATUS = [
        self::STATUS_PENDENTE,
        self::STATUS_PAGO,
        self::STATUS_ENVIADO,
        self::STATUS_ENTREGUE,
        self::STATUS_CANCELADO,
    ];

    protected $fillable = [
        'cliente_id',
        'status',
        'subtotal',
        'desconto',
        'frete',
        'total',
        'observacoes',
        'realizado_em',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'desconto' => 'decimal:2',
            'frete' => 'decimal:2',
            'total' => 'decimal:2',
            'realizado_em' => 'datetime',
        ];
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function itens(): HasMany
    {
        return $this->hasMany(ItemPedido::class);
    }

    public function pagamentos(): HasMany
    {
        return $this->hasMany(Pagamento::class);
    }
}
