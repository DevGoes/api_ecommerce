<?php

namespace App\Http\Requests\Produto;

use Illuminate\Foundation\Http\FormRequest;

class ListarProdutosRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'categoria_id' => ['sometimes', 'integer', 'exists:categorias,id'],
            'categoria_slug' => ['sometimes', 'string', 'exists:categorias,slug'],
            'preco_min' => ['sometimes', 'numeric', 'min:0'],
            'preco_max' => ['sometimes', 'numeric', 'min:0', 'gte:preco_min'],
            'busca' => ['sometimes', 'string', 'max:100'],
            'ativo' => ['sometimes', 'boolean'],
            'ordenar_por' => ['sometimes', 'in:preco,nome,created_at'],
            'ordem' => ['sometimes', 'in:asc,desc'],
            'por_pagina' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }
}
