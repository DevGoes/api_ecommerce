# Documentação das Rotas

Base URL: **`http://localhost:8000/api`**

Todas as respostas são em **JSON**. Rotas protegidas exigem o header:

```
Authorization: Bearer <access_token>
```

Para listar todas as rotas registradas rapidamente:

```bash
php artisan route:list --path=api
```

---

## Autenticação

### `POST /auth/register`
**Público.** Cadastra cliente e retorna token JWT.

**Body:**
```json
{
  "nome": "Lucas Teste",
  "email": "lucas@teste.com",
  "senha": "senha12345",
  "senha_confirmation": "senha12345",
  "cpf": "12345678900",
  "telefone": "11999998888"
}
```

**Regras de validação:**
- `nome`: obrigatório, string, máx. 255
- `email`: obrigatório, formato email, único em `clientes`
- `senha`: obrigatória, mínimo 8, precisa de `senha_confirmation`
- `cpf`: opcional, único
- `telefone`: opcional

**Resposta (201):**
```json
{
  "message": "Cliente registrado com sucesso.",
  "cliente": { "id": 2, "nome": "...", "email": "..." },
  "token": {
    "access_token": "eyJ...",
    "token_type": "bearer",
    "expires_in": 3600
  }
}
```

---

### `POST /auth/login`
**Público.** Autentica e retorna token JWT.

**Body:**
```json
{ "email": "lucas@teste.com", "senha": "senha12345" }
```

**Resposta (200):**
```json
{
  "access_token": "eyJ...",
  "token_type": "bearer",
  "expires_in": 3600
}
```

**Erros:** `401` se credenciais inválidas.

---

### `GET /auth/me`
**Protegido (JWT).** Retorna o cliente autenticado.

**Resposta (200):**
```json
{ "id": 1, "nome": "Lucas Teste", "email": "lucas@teste.com", "cpf": "...", "telefone": "..." }
```

---

### `POST /auth/refresh`
**Protegido (JWT).** Gera um novo token a partir do atual.

**Resposta (200):** mesmo formato do login.

---

### `POST /auth/logout`
**Protegido (JWT).** Invalida o token atual.

**Resposta (200):**
```json
{ "message": "Logout realizado com sucesso." }
```

---

## Produtos

### `GET /produtos`
**Público.** Lista produtos com filtros por **categoria** e **preço**, com paginação.

**Query params (todos opcionais, podem ser combinados):**

| Parâmetro | Tipo | Valores / Exemplo | Descrição |
|---|---|---|---|
| `categoria_id` | integer | `1` | Filtrar por ID de categoria |
| `categoria_slug` | string | `eletronicos` | Filtrar por slug da categoria |
| `preco_min` | numeric | `100` | Preço mínimo |
| `preco_max` | numeric | `500` | Preço máximo (deve ser ≥ `preco_min`) |

**Slugs de categorias disponíveis** (seed padrão): `eletronicos`, `roupas`, `calcados`,
`livros`, `casa`.

#### Exemplos de chamadas

**1. Sem filtro — lista tudo, paginado**
```
GET /produtos
```

**2. Por categoria (via slug)**
```
GET /produtos?categoria_slug=eletronicos
```

**3. Por categoria (via ID)**
```
GET /produtos?categoria_id=1
```

**4. Faixa de preço**
```
GET /produtos?preco_min=100&preco_max=500
```

**5. Combinando categoria + preço**
```
GET /produtos?categoria_slug=eletronicos&preco_min=150&preco_max=3000
```

#### No Postman (forma visual)

- Method: `GET`
- URL: `http://localhost:8000/api/produtos`
- Aba **Params**, adicione linhas:

| Key | Value |
|---|---|
| `categoria_slug` | `eletronicos` |
| `preco_min` | `150` |
| `preco_max` | `3000` |

O Postman monta a query string automaticamente.

**Resposta (200):**
```json
{
  "data": [
    {
      "id": 1,
      "sku": "ELE-001",
      "nome": "Smartphone Galaxy",
      "descricao": "...",
      "preco": "2499.90",
      "estoque": 15,
      "ativo": true,
      "categorias": [
        { "id": 1, "nome": "Eletrônicos", "slug": "eletronicos", "categoria_pai_id": null }
      ],
      "created_at": "...",
      "updated_at": "..."
    }
  ],
  "links": { "first": "...", "last": "...", "prev": null, "next": "..." },
  "meta": { "current_page": 1, "per_page": 15, "total": 10 }
}
```

#### Erros de validação (422)

A API rejeita valores inválidos nos filtros:

| Query | Motivo | Status |
|---|---|---|
| `?preco_max=50&preco_min=100` | `preco_max` < `preco_min` | 422 |
| `?categoria_id=9999` | ID não existe em `categorias` | 422 |
| `?categoria_slug=inexistente` | slug não existe | 422 |
| `?preco_min=abc` | não numérico | 422 |

---

### `GET /produtos/{id}`
**Público.** Detalhe de um produto com suas categorias.

**Resposta (200):** mesmo formato de item da listagem.
**Erros:** `404` se não existir.

---

## Pedidos

> Todas as rotas abaixo são **protegidas (JWT)** e escopadas ao cliente autenticado.
> Tentar acessar pedido de outro cliente retorna **403**.

### `GET /pedidos`
Lista os pedidos do cliente autenticado, mais recentes primeiro, paginados (15 por página).

**Resposta (200):**
```json
{
  "data": [
    {
      "id": 1,
      "cliente_id": 1,
      "status": "pendente",
      "subtotal": "5089.60",
      "desconto": "10.00",
      "frete": "25.00",
      "total": "5104.60",
      "observacoes": null,
      "realizado_em": "2026-04-16T22:50:00.000000Z",
      "itens": [
        { "id": 1, "produto_id": 1, "quantidade": 2, "preco_unitario": "2499.90", "total_linha": "4999.80" }
      ],
      "pagamentos": [],
      "created_at": "...",
      "updated_at": "..."
    }
  ],
  "links": { ... },
  "meta": { ... }
}
```

---

### `POST /pedidos`
Cria um pedido. Roda em transação com `lockForUpdate` — valida estoque e só
decrementa se tudo for consistente.

**Body:**
```json
{
  "itens": [
    { "produto_id": 1, "quantidade": 2 },
    { "produto_id": 4, "quantidade": 3 }
  ],
  "desconto": 10.00,
  "frete": 25.00,
  "observacoes": "Entrega comercial"
}
```

**Regras de validação:**
- `itens`: array obrigatório, mínimo 1 item
- `itens.*.produto_id`: inteiro, deve existir em `produtos`
- `itens.*.quantidade`: inteiro, mínimo 1
- `desconto`, `frete`: numéricos, mínimo 0
- `observacoes`: opcional, máx. 1000

**Resposta (201):** o pedido criado com `itens` e `pagamentos`.

**Erros:**
- `422` — validação falhou, produto inativo ou estoque insuficiente.
- `401` — token ausente/inválido.

---

### `GET /pedidos/{id}`
Retorna um pedido do cliente autenticado com itens e pagamentos.

**Erros:**
- `403` — pedido pertence a outro cliente.
- `404` — pedido não existe.

---

### `PUT|PATCH /pedidos/{id}`
Atualiza um pedido. Não pode alterar pedidos com status `entregue` ou `cancelado`.

**Body (todos os campos são opcionais):**
```json
{
  "status": "pago",
  "desconto": 20.00,
  "frete": 30.00,
  "observacoes": "Atualização",
  "itens": [
    { "produto_id": 2, "quantidade": 1 }
  ]
}
```

**Comportamento:**
- Se `itens` for enviado, **substitui** os itens do pedido: devolve estoque dos antigos,
  valida e desconta estoque dos novos, tudo em transação.
- `subtotal` e `total` são recalculados automaticamente.

**Valores válidos para `status`:**
`pendente`, `pago`, `enviado`, `entregue`, `cancelado`.

**Erros:** `422` (estado/validação), `403`, `404`.

---

## Formato padrão de erros

```json
{
  "message": "Mensagem amigável",
  "errors": {
    "campo": ["Detalhe da validação"]
  }
}
```

| Status | Quando |
|---|---|
| `401` | Token ausente ou inválido |
| `403` | Recurso pertence a outro cliente |
| `404` | Recurso não encontrado |
| `422` | Validação falhou / regra de negócio |
| `500` | Erro inesperado (com `APP_DEBUG=false`, detalhes escondidos) |

---

## Resumo

| Método | Rota | Auth |
|---|---|---|
| POST | `/auth/register` | — |
| POST | `/auth/login` | — |
| GET | `/auth/me` | JWT |
| POST | `/auth/refresh` | JWT |
| POST | `/auth/logout` | JWT |
| GET | `/produtos` | — |
| GET | `/produtos/{id}` | — |
| GET | `/pedidos` | JWT |
| POST | `/pedidos` | JWT |
| GET | `/pedidos/{id}` | JWT |
| PUT/PATCH | `/pedidos/{id}` | JWT |
