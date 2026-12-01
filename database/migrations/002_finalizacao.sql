-- =============================================================
-- Hemodat - Migração 002 (finalização)
-- Execute uma vez em bancos criados antes desta versão:
--   mysql -u <user> -p efegduik_gphemodat < database/migrations/002_finalizacao.sql
-- Bancos novos: use database/schema.sql (já inclui tudo).
-- =============================================================

-- Responsável pela entrada no histórico
ALTER TABLE entradas_log
    ADD COLUMN IF NOT EXISTS email VARCHAR(255) NULL AFTER id;

-- Diferencia saída por uso de descarte de bolsas vencidas
ALTER TABLE saida_bolsas_sangue
    ADD COLUMN IF NOT EXISTS motivo ENUM('uso','descarte') NOT NULL DEFAULT 'uso' AFTER data_saida;

-- Índices de consulta
CREATE INDEX IF NOT EXISTS idx_validade ON bolsas_sangue (data_validade);
CREATE INDEX IF NOT EXISTS idx_entradas_criado ON entradas_log (criado_em);

-- Padroniza collation (entradas_log/estoque_minimo foram criadas com utf8mb4_general_ci;
-- o UNION do histórico com saida_bolsas_sangue falhava com "Illegal mix of collations")
ALTER TABLE entradas_log   CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE estoque_minimo CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
