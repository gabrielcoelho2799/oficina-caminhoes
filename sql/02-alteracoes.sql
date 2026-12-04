-- sql/02-alteracoes.sql
-- Adiciona controle de versão às ordens de serviço (evita sobrescrever alterações concorrentes)
USE oficina_caminhoes;

ALTER TABLE ordens_servico
  ADD COLUMN versao INT UNSIGNED NOT NULL DEFAULT 1 AFTER valor_total;