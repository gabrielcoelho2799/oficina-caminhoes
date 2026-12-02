-- sql/schema.sql
-- Banco de dados do sistema de Controle de Manutenção e OS

CREATE DATABASE IF NOT EXISTS oficina_caminhoes
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE oficina_caminhoes;

-- Usuários do sistema (RF4: autenticação)
CREATE TABLE usuarios (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nome        VARCHAR(100) NOT NULL,
  email       VARCHAR(150) NOT NULL UNIQUE,
  senha_hash  VARCHAR(255) NOT NULL,              -- gerada com password_hash() no PHP
  perfil      ENUM('recepcao', 'mecanico') NOT NULL,
  ativo       TINYINT(1)   NOT NULL DEFAULT 1,
  criado_em   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Veículos atendidos
CREATE TABLE caminhoes (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  placa            VARCHAR(8)   NOT NULL UNIQUE,
  marca            VARCHAR(50)  NOT NULL,
  modelo           VARCHAR(80)  NOT NULL,
  ano_fabricacao   SMALLINT UNSIGNED NULL,
  cliente_nome     VARCHAR(120) NOT NULL,
  cliente_telefone VARCHAR(20)  NULL,
  criado_em        TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Catálogo de serviços padronizados
CREATE TABLE servicos (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nome          VARCHAR(120)  NOT NULL,
  descricao     TEXT          NULL,
  preco_padrao  DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  ativo         TINYINT(1)    NOT NULL DEFAULT 1
) ENGINE=InnoDB;

-- Controle da sequência de números da OS, reiniciada a cada ano
CREATE TABLE contadores_os (
  ano           SMALLINT UNSIGNED PRIMARY KEY,
  ultimo_numero INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB;

-- Cabeçalho da Ordem de Serviço
CREATE TABLE ordens_servico (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  numero          VARCHAR(20) NOT NULL UNIQUE,         -- ex.: OS-2026-0001
  caminhao_id     INT UNSIGNED NOT NULL,
  aberta_por      INT UNSIGNED NULL,                   -- usuário que abriu a OS
  status          ENUM('aberta', 'em_andamento', 'aguardando_peca', 'concluida', 'cancelada')
                  NOT NULL DEFAULT 'aberta',
  km_entrada      INT UNSIGNED NULL,
  relato_cliente  TEXT NULL,
  data_abertura   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  data_previsao   DATE NULL,
  data_conclusao  DATETIME NULL,
  valor_total     DECIMAL(12,2) NOT NULL DEFAULT 0.00, -- recalculado no PHP
  atualizado_em   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_os_caminhao FOREIGN KEY (caminhao_id)
      REFERENCES caminhoes(id) ON DELETE RESTRICT,
  CONSTRAINT fk_os_usuario FOREIGN KEY (aberta_por)
      REFERENCES usuarios(id) ON DELETE SET NULL,
  INDEX idx_os_status (status),
  INDEX idx_os_data (data_abertura)
) ENGINE=InnoDB;

-- Itens da OS (serviços executados e peças usadas)
CREATE TABLE itens_os (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  os_id           INT UNSIGNED NOT NULL,
  servico_id      INT UNSIGNED NULL,
  tipo            ENUM('servico', 'peca') NOT NULL DEFAULT 'servico',
  descricao       VARCHAR(200) NOT NULL,
  quantidade      DECIMAL(10,2) NOT NULL DEFAULT 1,
  valor_unitario  DECIMAL(10,2) NOT NULL,
  subtotal        DECIMAL(12,2) AS (quantidade * valor_unitario) STORED,
  CONSTRAINT fk_item_os FOREIGN KEY (os_id)
      REFERENCES ordens_servico(id) ON DELETE CASCADE,
  CONSTRAINT fk_item_servico FOREIGN KEY (servico_id)
      REFERENCES servicos(id) ON DELETE SET NULL,
  INDEX idx_item_os (os_id)
) ENGINE=InnoDB;

-- Auditoria: quem alterou o quê e quando
CREATE TABLE historico_os (
  id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  os_id        INT UNSIGNED NULL,                    -- sem FK: o registro sobrevive à exclusão da OS
  os_numero    VARCHAR(20) NOT NULL,
  usuario_id   INT UNSIGNED NULL,
  acao         VARCHAR(40) NOT NULL,                 -- ex.: criada, status_alterado, item_removido
  detalhes     JSON NULL,
  ocorrido_em  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_hist_usuario FOREIGN KEY (usuario_id)
      REFERENCES usuarios(id) ON DELETE SET NULL,
  INDEX idx_hist_os (os_numero)
) ENGINE=InnoDB;