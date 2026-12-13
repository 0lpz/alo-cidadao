-- =========================================================
-- ALÔ CIDADÃO — Estrutura do banco (versão SQLite, usada no computador)
-- A versão PostgreSQL (internet/Supabase) é o schema.postgres.sql:
-- as tabelas e colunas são exatamente as mesmas.
-- =========================================================
PRAGMA foreign_keys = ON;   -- no SQLite a checagem de chave estrangeira vem desligada

-- 1) CIDADES: as 417 cidades da Bahia (permite pesquisar por cidade)
CREATE TABLE IF NOT EXISTS cidades (
  id        INTEGER PRIMARY KEY AUTOINCREMENT,
  nome      TEXT NOT NULL UNIQUE,
  latitude  REAL,
  longitude REAL
);

-- 2) CATEGORIAS: os tipos de problema (buraco, iluminação, esgoto...)
CREATE TABLE IF NOT EXISTS categorias (
  id   INTEGER PRIMARY KEY AUTOINCREMENT,
  nome TEXT NOT NULL UNIQUE,
  cor  TEXT NOT NULL DEFAULT '#9AA7B0'
);

-- 3) USUÁRIOS: moradores (cidadao) e a conta da prefeitura (prefeitura)
CREATE TABLE IF NOT EXISTS usuarios (
  id         INTEGER PRIMARY KEY AUTOINCREMENT,
  nome       TEXT NOT NULL,
  email      TEXT NOT NULL UNIQUE,
  senha_hash TEXT NOT NULL,                 -- a senha NUNCA é guardada pura
  papel      TEXT NOT NULL DEFAULT 'cidadao' CHECK (papel IN ('cidadao', 'prefeitura')),
  criado_em  TEXT NOT NULL
);

-- 4) DENÚNCIAS: a tabela principal (liga cidade, categoria e usuário)
CREATE TABLE IF NOT EXISTS denuncias (
  id               INTEGER PRIMARY KEY AUTOINCREMENT,
  titulo           TEXT NOT NULL,
  descricao        TEXT NOT NULL,
  endereco         TEXT NOT NULL,
  nome_denunciante TEXT NOT NULL,
  cidade_id        INTEGER NOT NULL REFERENCES cidades(id),
  categoria_id     INTEGER NOT NULL REFERENCES categorias(id),
  usuario_id       INTEGER REFERENCES usuarios(id) ON DELETE SET NULL,
  situacao         TEXT NOT NULL DEFAULT 'Aberta' CHECK (situacao IN ('Aberta', 'Em andamento', 'Solucionada')),
  apoios           INTEGER NOT NULL DEFAULT 1,
  latitude         REAL,
  longitude        REAL,
  foto             TEXT,
  criada_em        TEXT NOT NULL,
  atualizada_em    TEXT NOT NULL
);

-- 5) HISTÓRICO: cada atualização da denúncia vira um item da linha do tempo
CREATE TABLE IF NOT EXISTS historico (
  id          INTEGER PRIMARY KEY AUTOINCREMENT,
  denuncia_id INTEGER NOT NULL REFERENCES denuncias(id) ON DELETE CASCADE,
  usuario_id  INTEGER REFERENCES usuarios(id) ON DELETE SET NULL,
  autor       TEXT NOT NULL,
  situacao    TEXT NOT NULL,
  observacao  TEXT NOT NULL,
  criado_em   TEXT NOT NULL
);

CREATE INDEX IF NOT EXISTS idx_denuncias_cidade    ON denuncias(cidade_id);
CREATE INDEX IF NOT EXISTS idx_denuncias_categoria ON denuncias(categoria_id);
CREATE INDEX IF NOT EXISTS idx_historico_denuncia  ON historico(denuncia_id);
