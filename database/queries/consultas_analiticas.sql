-- =====================================================================
-- Consultas analíticas do e-commerce (PostgreSQL)
-- =====================================================================

-- ---------------------------------------------------------------------
-- 1) Total de pedidos e receita de cada cliente no último ano
-- ---------------------------------------------------------------------
-- Considera apenas pedidos efetivamente realizados (status != cancelado)
-- e que foram colocados nos últimos 12 meses a partir de hoje.
-- LEFT JOIN garante que clientes sem pedidos apareçam com zero.

SELECT
    c.id                                         AS cliente_id,
    c.nome                                       AS cliente_nome,
    COUNT(p.id)                                  AS total_pedidos,
    COALESCE(SUM(p.total), 0)                    AS receita_total
FROM clientes c
LEFT JOIN pedidos p
       ON p.cliente_id = c.id
      AND p.status <> 'cancelado'
      AND p.realizado_em >= NOW() - INTERVAL '1 year'
GROUP BY c.id, c.nome
ORDER BY receita_total DESC;


-- ---------------------------------------------------------------------
-- 2) Produtos mais vendidos por categoria
-- ---------------------------------------------------------------------
-- Ranking por quantidade total vendida dentro de cada categoria.
-- Usa window function ROW_NUMBER() para retornar apenas o TOP de cada
-- categoria (ajuste rn <= N para top N).

WITH vendas_por_produto_categoria AS (
    SELECT
        cat.id                                   AS categoria_id,
        cat.nome                                 AS categoria_nome,
        prod.id                                  AS produto_id,
        prod.nome                                AS produto_nome,
        SUM(ip.quantidade)                       AS total_vendido,
        SUM(ip.total_linha)                      AS receita
    FROM itens_pedido ip
    JOIN pedidos           p    ON p.id = ip.pedido_id
    JOIN produtos          prod ON prod.id = ip.produto_id
    JOIN categoria_produto cp   ON cp.produto_id = prod.id
    JOIN categorias        cat  ON cat.id = cp.categoria_id
    WHERE p.status <> 'cancelado'
    GROUP BY cat.id, cat.nome, prod.id, prod.nome
)
SELECT
    categoria_id,
    categoria_nome,
    produto_id,
    produto_nome,
    total_vendido,
    receita,
    ROW_NUMBER() OVER (
        PARTITION BY categoria_id
        ORDER BY total_vendido DESC, receita DESC
    ) AS posicao
FROM vendas_por_produto_categoria
ORDER BY categoria_nome, posicao;

-- Para obter apenas o top 5 por categoria, envolva acima em uma CTE e
-- filtre: WHERE posicao <= 5.


-- =====================================================================
-- Otimizações recomendadas
-- =====================================================================
--
-- Índices úteis (já cobertos nas migrations):
--   pedidos          (cliente_id, realizado_em)
--   pedidos          (status)
--   itens_pedido     (pedido_id, produto_id)
--   itens_pedido     (produto_id)
--   categoria_produto PRIMARY KEY (categoria_id, produto_id)
--   categoria_produto (produto_id)
--
-- Estratégias:
--   1. Índice composto em pedidos(cliente_id, realizado_em) permite
--      range scan por cliente no intervalo do último ano sem scan
--      sequencial.
--   2. Para filtro "status <> 'cancelado'", um índice parcial pode ser
--      mais eficaz que índice comum em colunas de baixa cardinalidade:
--        CREATE INDEX idx_pedidos_ativos
--          ON pedidos (cliente_id, realizado_em)
--          WHERE status <> 'cancelado';
--   3. Para relatórios frequentes, considerar MATERIALIZED VIEW:
--        CREATE MATERIALIZED VIEW mv_vendas_categoria AS
--          SELECT ... ;  -- conteúdo da CTE acima
--        REFRESH MATERIALIZED VIEW CONCURRENTLY mv_vendas_categoria;
--   4. Usar EXPLAIN (ANALYZE, BUFFERS) para validar se os índices estão
--      sendo utilizados e detectar "Seq Scan" indesejado.
--   5. Estatísticas atualizadas: ANALYZE pedidos, itens_pedido;
--   6. Paginação: nunca usar OFFSET alto em queries pesadas — preferir
--      keyset pagination (WHERE id > :ultimo_id LIMIT n).
