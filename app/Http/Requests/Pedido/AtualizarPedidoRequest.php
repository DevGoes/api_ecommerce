<?php

namespace App\Http\Requests\Pedido;

use App\Models\Pedido;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AtualizarPedidoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'status' => ['sometimes', Rule::in(Pedido::STATUS)],
            'desconto' => ['sometimes', 'numeric', 'min:0'],
            'frete' => ['sometimes', 'numeric', 'min:0'],
            'observacoes' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'itens' => ['sometimes', 'array', 'min:1'],
            'itens.*.produto_id' => ['required_with:itens', 'integer', 'exists:produtos,id'],
            'itens.*.quantidade' => ['required_with:itens', 'integer', 'min:1'],
        ];
    }
}
