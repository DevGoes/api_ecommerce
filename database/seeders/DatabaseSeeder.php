<?php

namespace Database\Seeders;

use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\Produto;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        Cliente::updateOrCreate(
            ['email' => 'lucas@teste.com'],
            [
                'nome' => 'Lucas Teste',
                'senha' => 'senha12345',
                'cpf' => '12345678900',
                'telefone' => '11999998888',
            ]
        );

        $categorias = collect([
            'Eletrônicos',
            'Roupas',
            'Calçados',
            'Livros',
            'Casa',
        ])->mapWithKeys(function (string $nome) {
            return [
                $nome => Categoria::updateOrCreate(
                    ['slug' => Str::slug($nome)],
                    ['nome' => $nome]
                ),
            ];
        });

        $produtos = [
            ['sku' => 'ELE-001', 'nome' => 'Smartphone Galaxy',   'preco' => 2499.90, 'estoque' => 15, 'cats' => ['Eletrônicos']],
            ['sku' => 'ELE-002', 'nome' => 'Notebook Dell i7',    'preco' => 5899.00, 'estoque' => 8,  'cats' => ['Eletrônicos']],
            ['sku' => 'ELE-003', 'nome' => 'Fone Bluetooth',      'preco' => 199.90,  'estoque' => 40, 'cats' => ['Eletrônicos']],
            ['sku' => 'ROU-001', 'nome' => 'Camisa Polo Azul',    'preco' => 89.90,   'estoque' => 50, 'cats' => ['Roupas']],
            ['sku' => 'ROU-002', 'nome' => 'Calça Jeans Slim',    'preco' => 159.90,  'estoque' => 30, 'cats' => ['Roupas']],
            ['sku' => 'CAL-001', 'nome' => 'Tênis Esportivo',     'preco' => 349.90,  'estoque' => 20, 'cats' => ['Calçados']],
            ['sku' => 'CAL-002', 'nome' => 'Sapato Social',       'preco' => 279.00,  'estoque' => 12, 'cats' => ['Calçados', 'Roupas']],
            ['sku' => 'LIV-001', 'nome' => 'Clean Code',          'preco' => 120.00,  'estoque' => 25, 'cats' => ['Livros']],
            ['sku' => 'LIV-002', 'nome' => 'Domain-Driven Design','preco' => 180.00,  'estoque' => 18, 'cats' => ['Livros']],
            ['sku' => 'CAS-001', 'nome' => 'Jogo de Panelas',     'preco' => 459.00,  'estoque' => 10, 'cats' => ['Casa']],
        ];

        foreach ($produtos as $p) {
            $produto = Produto::updateOrCreate(
                ['sku' => $p['sku']],
                [
                    'nome' => $p['nome'],
                    'descricao' => 'Produto de demonstração — '.$p['nome'],
                    'preco' => $p['preco'],
                    'estoque' => $p['estoque'],
                    'ativo' => true,
                ]
            );

            $ids = collect($p['cats'])->map(fn ($nome) => $categorias[$nome]->id)->all();
            $produto->categorias()->sync($ids);
        }
    }
}
