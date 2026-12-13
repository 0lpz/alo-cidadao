-- =========================================================
-- ALÔ CIDADÃO — Estrutura do banco (MySQL / MariaDB do XAMPP)
-- O PHP roda este arquivo sozinho na 1ª vez (banco/conexao.php).
-- Também dá para importar pelo phpMyAdmin (aba "Importar").
-- A versão PostgreSQL (internet/Supabase) é o schema.postgres.sql:
-- as tabelas e colunas são as mesmas.
-- =========================================================

-- 1) CIDADES: as 417 cidades da Bahia
CREATE TABLE IF NOT EXISTS cidades (
  id        INT AUTO_INCREMENT PRIMARY KEY,
  nome      VARCHAR(100) NOT NULL UNIQUE,
  latitude  DOUBLE,
  longitude DOUBLE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2) CATEGORIAS: os tipos de problema (buraco, iluminação, esgoto...)
CREATE TABLE IF NOT EXISTS categorias (
  id   INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(60) NOT NULL UNIQUE,
  cor  VARCHAR(7)  NOT NULL DEFAULT '#9AA7B0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3) USUÁRIOS: moradores (cidadao) e a conta da prefeitura (prefeitura)
CREATE TABLE IF NOT EXISTS usuarios (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  nome       VARCHAR(100) NOT NULL,
  email      VARCHAR(150) NOT NULL UNIQUE,
  senha_hash VARCHAR(255) NOT NULL,                -- a senha NUNCA é guardada pura
  papel      VARCHAR(20)  NOT NULL DEFAULT 'cidadao',
  criado_em  DATETIME     NOT NULL,
  CHECK (papel IN ('cidadao', 'prefeitura'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4) DENÚNCIAS: a tabela principal (liga cidade, categoria e usuário)
CREATE TABLE IF NOT EXISTS denuncias (
  id               INT AUTO_INCREMENT PRIMARY KEY,
  titulo           VARCHAR(150) NOT NULL,
  descricao        TEXT         NOT NULL,
  endereco         VARCHAR(255) NOT NULL,
  nome_denunciante VARCHAR(100) NOT NULL,
  cidade_id        INT          NOT NULL,
  categoria_id     INT          NOT NULL,
  usuario_id       INT          NULL,
  situacao         VARCHAR(20)  NOT NULL DEFAULT 'Aberta',
  apoios           INT          NOT NULL DEFAULT 1,
  latitude         DOUBLE,
  longitude        DOUBLE,
  foto             MEDIUMTEXT,                     -- a foto em texto (base64)
  criada_em        DATETIME     NOT NULL,
  atualizada_em    DATETIME     NOT NULL,
  CHECK (situacao IN ('Aberta', 'Em andamento', 'Solucionada')),
  FOREIGN KEY (cidade_id)    REFERENCES cidades(id),
  FOREIGN KEY (categoria_id) REFERENCES categorias(id),
  FOREIGN KEY (usuario_id)   REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5) HISTÓRICO: cada atualização da denúncia vira um item da linha do tempo
CREATE TABLE IF NOT EXISTS historico (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  denuncia_id INT          NOT NULL,
  usuario_id  INT          NULL,
  autor       VARCHAR(100) NOT NULL,
  situacao    VARCHAR(20)  NOT NULL,
  observacao  VARCHAR(500) NOT NULL,
  criado_em   DATETIME     NOT NULL,
  FOREIGN KEY (denuncia_id) REFERENCES denuncias(id) ON DELETE CASCADE,
  FOREIGN KEY (usuario_id)  REFERENCES usuarios(id)  ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- (No MySQL, cada FOREIGN KEY já ganha um índice automático,
--  então as buscas por cidade, categoria e denúncia já são rápidas.)
