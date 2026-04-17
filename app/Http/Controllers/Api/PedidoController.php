<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pedido\AtualizarPedidoRequest;
use App\Http\Requests\Pedido\CriarPedidoRequest;
use App\Http\Resources\PedidoResource;
use App\Models\Pedido;
use App\Models\Produto;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class PedidoController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $pedidos = Pedido::where('cliente_id', Auth::id())
            ->with(['itens.produto', 'pagamentos'])
            ->orderByDesc('created_at')
            ->paginate(15);

        return PedidoResource::collection($pedidos);
    }

    public function show(Pedido $pedido): PedidoResource
    {
        $this->garantirPropriedade($pedido);

        return new PedidoResource($pedido->load(['itens.produto', 'pagamentos']));
    }

    public function store(CriarPedidoRequest $request): JsonResponse
    {
        $dados = $request->validated();

        $pedido = DB::transaction(function () use ($dados) {
            $produtosIds = collect($dados['itens'])->pluck('produto_id')->unique();
            $produtos = Produto::whereIn('id', $produtosIds)
                ->where('ativo', true)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $subtotal = 0;
            $itensParaCriar = [];

            foreach ($dados['itens'] as $item) {
                $produto = $produtos->get($item['produto_id']);

                if (! $produto) {
                    throw new UnprocessableEntityHttpException(
                        "Produto {$item['produto_id']} não disponível."
                    );
                }

                if ($produto->estoque < $item['quantidade']) {
                    throw new UnprocessableEntityHttpException(
                        "Estoque insuficiente para o produto {$produto->nome}."
                    );
                }

                $totalLinha = bcmul((string) $produto->preco, (string) $item['quantidade'], 2);
                $subtotal = bcadd((string) $subtotal, $totalLinha, 2);

                $itensParaCriar[] = [
                    'produto_id' => $produto->id,
                    'quantidade' => $item['quantidade'],
                    'preco_unitario' => $produto->preco,
                    'total_linha' => $totalLinha,
                ];

                $produto->decrement('estoque', $item['quantidade']);
            }

            $desconto = (string) ($dados['desconto'] ?? 0);
            $frete = (string) ($dados['frete'] ?? 0);
            $total = bcadd(bcsub($subtotal, $desconto, 2), $frete, 2);

            $pedido = Pedido::create([
                'cliente_id' => Auth::id(),
                'status' => Pedido::STATUS_PENDENTE,
                'subtotal' => $subtotal,
                'desconto' => $desconto,
                'frete' => $frete,
                'total' => $total,
                'observacoes' => $dados['observacoes'] ?? null,
                'realizado_em' => now(),
            ]);

            $pedido->itens()->createMany($itensParaCriar);

            return $pedido;
        });

        return (new PedidoResource($pedido->load(['itens.produto', 'pagamentos'])))
            ->response()
            ->setStatusCode(201);
    }

    public function update(AtualizarPedidoRequest $request, Pedido $pedido): PedidoResource
    {
        $this->garantirPropriedade($pedido);

        if ($pedido->status === Pedido::STATUS_CANCELADO || $pedido->status === Pedido::STATUS_ENTREGUE) {
            throw new UnprocessableEntityHttpException(
                "Pedido com status '{$pedido->status}' não pode ser alterado."
            );
        }

        $dados = $request->validated();

        DB::transaction(function () use ($pedido, $dados) {
            if (isset($dados['itens'])) {
                foreach ($pedido->itens as $itemAntigo) {
                    Produto::where('id', $itemAntigo->produto_id)
                        ->increment('estoque', $itemAntigo->quantidade);
                }
                $pedido->itens()->delete();

                $produtosIds = collect($dados['itens'])->pluck('produto_id')->unique();
                $produtos = Produto::whereIn('id', $produtosIds)
                    ->where('ativo', true)
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                $subtotal = 0;
                $novosItens = [];

                foreach ($dados['itens'] as $item) {
                    $produto = $produtos->get($item['produto_id']);
                    if (! $produto) {
                        throw new UnprocessableEntityHttpException(
                            "Produto {$item['produto_id']} não disponível."
                        );
                    }
                    if ($produto->estoque < $item['quantidade']) {
                        throw new UnprocessableEntityHttpException(
                            "Estoque insuficiente para o produto {$produto->nome}."
                        );
                    }

                    $totalLinha = bcmul((string) $produto->preco, (string) $item['quantidade'], 2);
                    $subtotal = bcadd((string) $subtotal, $totalLinha, 2);

                    $novosItens[] = [
                        'produto_id' => $produto->id,
                        'quantidade' => $item['quantidade'],
                        'preco_unitario' => $produto->preco,
                        'total_linha' => $totalLinha,
                    ];

                    $produto->decrement('estoque', $item['quantidade']);
                }

                $pedido->itens()->createMany($novosItens);
                $pedido->subtotal = $subtotal;
            }

            $pedido->fill(array_intersect_key($dados, array_flip([
                'status', 'desconto', 'frete', 'observacoes',
            ])));

            $desconto = (string) $pedido->desconto;
            $frete = (string) $pedido->frete;
            $pedido->total = bcadd(bcsub((string) $pedido->subtotal, $desconto, 2), $frete, 2);

            $pedido->save();
        });

        return new PedidoResource($pedido->fresh(['itens.produto', 'pagamentos']));
    }

    protected function garantirPropriedade(Pedido $pedido): void
    {
        if ($pedido->cliente_id !== Auth::id()) {
            throw new AccessDeniedHttpException('Você não tem acesso a este pedido.');
        }
    }
}
