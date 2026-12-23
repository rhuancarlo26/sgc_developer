-- Preenche sgcvw_estudos.contrato_id a partir do número curto do contrato (ex.: "94/2022"),
-- associando a contratos.numero_contrato (formato "00 00094/2022").
-- Mesma regra usada em EmpreendimentosController::resolverContratoId().
-- Idempotente: só altera registros com contrato_id nulo. Não altera updated_at.

-- Conferência prévia (estudos x contrato encontrado):
-- SELECT e.contrato, c.id AS contrato_id, c.numero_contrato, COUNT(*) AS qtd
--   FROM sgcvw_estudos e
--   LEFT JOIN contratos c
--     ON c.tipo_contrato = 2
--    AND c.numero_contrato LIKE CONCAT('%', LPAD(TRIM(SUBSTRING_INDEX(e.contrato, '/', 1)), 5, '0'), '/', TRIM(SUBSTRING_INDEX(e.contrato, '/', -1)))
--  WHERE e.contrato_id IS NULL
--  GROUP BY e.contrato, c.id, c.numero_contrato;

UPDATE sgcvw_estudos e
  JOIN contratos c
    ON c.tipo_contrato = 2 -- Estudo Ambiental
   AND c.numero_contrato LIKE CONCAT('%', LPAD(TRIM(SUBSTRING_INDEX(e.contrato, '/', 1)), 5, '0'), '/', TRIM(SUBSTRING_INDEX(e.contrato, '/', -1)))
   SET e.contrato_id = c.id,
       e.updated_at  = e.updated_at
 WHERE e.contrato_id IS NULL
   AND e.contrato LIKE '%/%';
