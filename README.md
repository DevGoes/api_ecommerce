# API E-commerce

API REST em **Laravel 13 + PostgreSQL + JWT** implementando o cenário de e-commerce com
clientes, categorias, produtos, pedidos e pagamentos.

---

## Como rodar o projeto

### Requisitos

- PHP **8.3+**
- Composer **2.x**
- PostgreSQL **13+**
- Extensões PHP: `pdo_pgsql`, `bcmath`, `mbstring`, `openssl`

### 1. Instalar dependências

```bash
composer install
```

### 2. Configurar o `.env`

```bash
cp .env.example .env
php artisan key:generate
php artisan jwt:secret
```

Edite o `.env` com os dados do seu PostgreSQL:

```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=api_ecommerce
DB_USERNAME=seu_usuario
DB_PASSWORD=sua_senha
```

### 3. Criar o banco

```bash
createdb api_ecommerce
```

Ou via `psql`:

```bash
psql -c "CREATE DATABASE api_ecommerce;"
```

### 4. Rodar migrations e seeder

```bash
php artisan migrate
php artisan db:seed
```

O seeder cria:
- 1 cliente de teste: **`lucas@teste.com`** / senha **`senha12345`**
- 5 categorias (Eletrônicos, Roupas, Calçados, Livros, Casa)
- 10 produtos vinculados às categorias

### 5. Subir o servidor

```bash
php artisan serve
```

A API ficará disponível em **`http://localhost:8000/api`**.

---

## Documentação

| Documento | Caminho |
|---|---|
| 📄 Rotas da API (endpoints, body, validação, exemplos) | **[`docs/ROTAS.md`](docs/ROTAS.md)** |
| 🗃️ Banco de dados (tabelas, relacionamentos, PKs/FKs, índices, normalização) | **[`docs/BANCO_DE_DADOS.md`](docs/BANCO_DE_DADOS.md)** |
| 🔍 Consultas SQL analíticas + otimização | **[`database/queries/consultas_analiticas.sql`](database/queries/consultas_analiticas.sql)** |

Para listar rapidamente todas as rotas no terminal:

```bash
php artisan route:list --path=api
```

### Resumo das rotas

| Método | Rota | Auth | Descrição |
|---|---|---|---|
| POST | `/api/auth/register` | — | Cadastra cliente e retorna token |
| POST | `/api/auth/login` | — | Login, retorna token |
| GET | `/api/auth/me` | JWT | Dados do cliente autenticado |
| POST | `/api/auth/refresh` | JWT | Renova o token |
| POST | `/api/auth/logout` | JWT | Invalida o token atual |
| GET | `/api/produtos` | — | Lista produtos com filtros |
| GET | `/api/produtos/{id}` | — | Detalhe do produto |
| GET | `/api/pedidos` | JWT | Pedidos do cliente autenticado |
| POST | `/api/pedidos` | JWT | Cria pedido |
| GET | `/api/pedidos/{id}` | JWT | Detalhe do pedido |
| PUT/PATCH | `/api/pedidos/{id}` | JWT | Atualiza pedido |

---

## Segurança da API

- **Form Requests** (`app/Http/Requests/**`) validam todo input antes de tocar no controller.
- **API Resources** moldam a saída — nunca serializamos models direto.
- **Senha** armazenada com hash (cast `hashed`, bcrypt).
- **Autorização de escopo**: `PedidoController::garantirPropriedade()` impede acesso a pedidos de outro cliente (403).
- **Transações + `lockForUpdate`** em `store/update` de pedido evitam race condition no estoque.
- **Tratamento de erros centralizado** em `bootstrap/app.php` (respostas JSON padronizadas para 401/403/404/422/5xx quando a rota é `/api/*`).
- **Mass assignment** protegido via `$fillable`.
- **JWT** via `php-open-source-saver/jwt-auth` (fork mantido do `tymon/jwt-auth`), guard `api` contra o model `Cliente`.

---

## Estrutura do projeto

```
app/
├── Http/
│   ├── Controllers/Api/   AuthController, ProdutoController, PedidoController
│   ├── Requests/          Form Requests de validação
│   └── Resources/         API Resources de saída
├── Models/                Cliente, Categoria, Produto, Pedido, ItemPedido, Pagamento
database/
├── migrations/            Schema do e-commerce
├── seeders/               DatabaseSeeder (dados de teste)
└── queries/               Consultas SQL analíticas
docs/
├── ROTAS.md               Documentação detalhada dos endpoints
└── BANCO_DE_DADOS.md      Modelagem, relacionamentos e índices
routes/
└── api.php                Rotas da API
```
