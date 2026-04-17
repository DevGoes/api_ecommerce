<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PedidoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'cliente_id' => $this->cliente_id,
            'status' => $this->status,
            'subtotal' => $this->subtotal,
            'desconto' => $this->desconto,
            'frete' => $this->frete,
            'total' => $this->total,
            'observacoes' => $this->observacoes,
            'realizado_em' => $this->realizado_em,
            'itens' => ItemPedidoResource::collection($this->whenLoaded('itens')),
            'pagamentos' => $this->whenLoaded('pagamentos'),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
