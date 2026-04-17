# Documentação do Banco de Dados

Modelagem relacional para o cenário de e-commerce em **PostgreSQL**.

---

## Tabelas

| Tabela | Finalidade |
|---|---|
| `clientes` | Entidade de cliente (também é a Authenticatable do JWT) |
| `categorias` | Categorias hierárquicas (auto-relacionamento via `categoria_pai_id`) |
| `produtos` | Catálogo de produtos |
| `categoria_produto` | Pivô N:N entre categorias e produtos |
| `pedidos` | Cabeçalho do pedido (1 cliente → N pedidos) |
| `itens_pedido` | Linhas do pedido (1 pedido → N itens, 1 produto → N linhas) |
| `pagamentos` | Pagamentos de um pedido (1 pedido → N pagamentos) |

---

## Relacionamentos

- `clientes 1 ──< pedidos` (1:N) via `pedidos.cliente_id` com `RESTRICT ON DELETE` (não apaga cliente com pedidos históricos).
- `pedidos 1 ──< itens_pedido ──> 1 produtos` (1:N do pedido, produto referenciado); o item é a junção entre pedido e produto.
- `categorias N ──< categoria_produto >── N produtos` (N:N) via tabela pivô.
- `pedidos 1 ──< pagamentos` (1:N) para suportar pagamentos parciais / reemissões.

### Diagrama lógico

```
clientes ──1:N──> pedidos ──1:N──> itens_pedido ──N:1──> produtos
                     │                                       │
                     └──1:N──> pagamentos                    │
                                                              │
                     categorias ──N:N── categoria_produto ───┘
                         │
                         └──(auto) categoria_pai_id
```

---

## Chaves primárias, estrangeiras e índices

### Chaves primárias (PKs)

- `bigIncrements` (bigint auto-incremento) em todas as tabelas principais.
- Na pivô `categoria_produto` a PK é **composta** `(categoria_id, produto_id)` — evita duplicação de vínculo sem precisar de `unique` extra.

### Chaves estrangeiras (FKs)

| FK | Tabela origem | Ação ON DELETE | Motivo |
|---|---|---|---|
| `pedidos.cliente_id → clientes.id` | `pedidos` | `RESTRICT` | Histórico preservado: cliente com pedidos não pode ser apagado fisicamente (usar soft delete) |
| `itens_pedido.pedido_id → pedidos.id` | `itens_pedido` | `CASCADE` | Item não existe sem pedido |
| `itens_pedido.produto_id → produtos.id` | `itens_pedido` | `RESTRICT` | Produto vendido não pode ser apagado (usar soft delete) |
| `categoria_produto.categoria_id` | `categoria_produto` | `CASCADE` | Vínculo some com a entidade |
| `categoria_produto.produto_id` | `categoria_produto` | `CASCADE` | Vínculo some com a entidade |
| `pagamentos.pedido_id → pedidos.id` | `pagamentos` | `CASCADE` | Pagamento pertence ao pedido |
| `categorias.categoria_pai_id → categorias.id` | `categorias` | `SET NULL` | Apagar pai promove filhos a raiz |

### Índices secundários

Todos criados nas migrations para suportar os filtros da API e os relatórios analíticos:

| Tabela | Índice | Uso |
|---|---|---|
| `produtos` | `(ativo, preco)` | Acelera filtro de listagem da API (`ativo=true` + faixa de preço) |
| `produtos` | `(nome)` | Busca por nome |
| `pedidos` | `(cliente_id, realizado_em)` | Relatório de pedidos por cliente no período |
| `pedidos` | `(status)` | Filtros por status |
| `itens_pedido` | `(pedido_id, produto_id)` | Joins frequentes |
| `itens_pedido` | `(produto_id)` | Relatório "mais vendidos" |
| `categoria_produto` | `(produto_id)` | Além da PK composta, busca reversa |
| `pagamentos` | `(pedido_id, status)` | Consultas de status de pagamento |
| `categorias` | `(categoria_pai_id)` | Navegação hierárquica |

---

## Normalização

O modelo está em **3FN (Terceira Forma Normal)**:

1. **1FN** — Atributos atômicos, sem listas ou arrays. Categorias de um produto ficam em tabela pivô, não em coluna repetida.
2. **2FN** — Sem dependências parciais. PKs simples auto-incrementais; na pivô, PK composta atômica (`categoria_id + produto_id`).
3. **3FN** — Sem dependências transitivas. Preço do produto vive em `produtos`; o `preco_unitario` em `itens_pedido` **não** é redundância — é **snapshot do momento da compra** (regra de negócio: o preço que o cliente pagou não pode mudar só porque o catálogo mudou).

### Denormalização controlada

`pedidos.subtotal`, `pedidos.desconto`, `pedidos.frete`, `pedidos.total` são **calculáveis** a partir de `itens_pedido`, mas estão materializados no cabeçalho por dois motivos:

1. **Performance** — evita `SUM()` a cada leitura de lista de pedidos.
2. **Imutabilidade histórica** — congelam o valor total do pedido.

A integridade é garantida pela **transação** no `PedidoController` — só grava o pedido se todos os itens baterem.

---

## Soft deletes

Usados em `clientes` e `produtos` — entidades que podem sair do catálogo mas
precisam continuar referenciadas em pedidos antigos. Coluna `deleted_at nullable timestamp`.

---

## Convenções

- **Nomes de tabelas**: plural, em português, snake_case (`itens_pedido`, `categoria_produto`).
- **Nomes de colunas**: snake_case em português (`realizado_em`, `preco_unitario`, `total_linha`).
- **Timestamps**: `created_at`, `updated_at` em todas as tabelas principais.
- **Soft delete**: `deleted_at` nullable onde aplicável.

---

## Consultas analíticas

As consultas SQL pedidas (receita por cliente no último ano, produtos mais vendidos por
categoria) e as estratégias de otimização estão em:

> **[`database/queries/consultas_analiticas.sql`](../database/queries/consultas_analiticas.sql)**
