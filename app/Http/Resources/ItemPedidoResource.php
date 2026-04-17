<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ItemPedidoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'produto_id' => $this->produto_id,
            'quantidade' => $this->quantidade,
            'preco_unitario' => $this->preco_unitario,
            'total_linha' => $this->total_linha,
        ];
    }
}
