-- =========================================================
-- ALÔ CIDADÃO — Estrutura do banco (versão PostgreSQL / Supabase)
-- Mesmas tabelas do schema.sqlite.sql. Diferenças de "dialeto":
--   SERIAL no lugar de AUTOINCREMENT, DOUBLE PRECISION no lugar de REAL.
-- =========================================================

CREATE TABLE IF NOT EXISTS cidades (
  id        SERIAL PRIMARY KEY,
  nome      TEXT NOT NULL UNIQUE,
  latitude  DOUBLE PRECISION,
  longitude DOUBLE PRECISION
);

CREATE TABLE IF NOT EXISTS categorias (
  id   SERIAL PRIMARY KEY,
  nome TEXT NOT NULL UNIQUE,
  cor  TEXT NOT NULL DEFAULT '#9AA7B0'
);

CREATE TABLE IF NOT EXISTS usuarios (
  id         SERIAL PRIMARY KEY,
  nome       TEXT NOT NULL,
  email      TEXT NOT NULL UNIQUE,
  senha_hash TEXT NOT NULL,
  papel      TEXT NOT NULL DEFAULT 'cidadao' CHECK (papel IN ('cidadao', 'prefeitura')),
  criado_em  TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS denuncias (
  id               SERIAL PRIMARY KEY,
  titulo           TEXT NOT NULL,
  descricao        TEXT NOT NULL,
  endereco         TEXT NOT NULL,
  nome_denunciante TEXT NOT NULL,
  cidade_id        INTEGER NOT NULL REFERENCES cidades(id),
  categoria_id     INTEGER NOT NULL REFERENCES categorias(id),
  usuario_id       INTEGER REFERENCES usuarios(id) ON DELETE SET NULL,
  situacao         TEXT NOT NULL DEFAULT 'Aberta' CHECK (situacao IN ('Aberta', 'Em andamento', 'Solucionada')),
  apoios           INTEGER NOT NULL DEFAULT 1,
  latitude         DOUBLE PRECISION,
  longitude        DOUBLE PRECISION,
  foto             TEXT,
  criada_em        TEXT NOT NULL,
  atualizada_em    TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS historico (
  id          SERIAL PRIMARY KEY,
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

-- O site acessa o banco só pelo servidor (server.js). Ligamos o RLS
-- sem regras para que a API pública do Supabase não consiga ler nada.
ALTER TABLE cidades    ENABLE ROW LEVEL SECURITY;
ALTER TABLE categorias ENABLE ROW LEVEL SECURITY;
ALTER TABLE usuarios   ENABLE ROW LEVEL SECURITY;
ALTER TABLE denuncias  ENABLE ROW LEVEL SECURITY;
ALTER TABLE historico  ENABLE ROW LEVEL SECURITY;
