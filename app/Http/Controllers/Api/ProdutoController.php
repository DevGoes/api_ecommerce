<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Produto\ListarProdutosRequest;
use App\Http\Resources\ProdutoResource;
use App\Models\Produto;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProdutoController extends Controller
{
    public function index(ListarProdutosRequest $request): AnonymousResourceCollection
    {
        $query = Produto::query()
            ->with('categorias')
            ->when(
                $request->filled('ativo'),
                fn ($q) => $q->where('ativo', $request->boolean('ativo')),
                fn ($q) => $q->where('ativo', true)
            )
            ->when($request->filled('preco_min'), fn ($q) => $q->where('preco', '>=', $request->input('preco_min')))
            ->when($request->filled('preco_max'), fn ($q) => $q->where('preco', '<=', $request->input('preco_max')))
            ->when($request->filled('busca'), function ($q) use ($request) {
                $termo = '%'.$request->input('busca').'%';
                $q->where(function ($sub) use ($termo) {
                    $sub->where('nome', 'ilike', $termo)
                        ->orWhere('sku', 'ilike', $termo)
                        ->orWhere('descricao', 'ilike', $termo);
                });
            })
            ->when($request->filled('categoria_id'), function ($q) use ($request) {
                $q->whereHas('categorias', fn ($c) => $c->where('categorias.id', $request->input('categoria_id')));
            })
            ->when($request->filled('categoria_slug'), function ($q) use ($request) {
                $q->whereHas('categorias', fn ($c) => $c->where('categorias.slug', $request->input('categoria_slug')));
            });

        $ordenarPor = $request->input('ordenar_por', 'created_at');
        $ordem = $request->input('ordem', 'desc');
        $query->orderBy($ordenarPor, $ordem);

        return ProdutoResource::collection(
            $query->paginate($request->integer('por_pagina', 15))
        );
    }

    public function show(Produto $produto): ProdutoResource
    {
        return new ProdutoResource($produto->load('categorias'));
    }
}
