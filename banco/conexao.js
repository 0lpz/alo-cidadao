/* =========================================================
   banco/conexao.js — abre o banco de dados certo
   ---------------------------------------------------------
   O projeto funciona com DOIS bancos, sem mudar o resto do código:

   • No computador de vocês  -> SQLite (um arquivo: banco/alocidadao.db)
                                 não precisa instalar nem configurar nada.
   • Hospedado na internet   -> PostgreSQL no Supabase
                                 (usado quando existe a variável DATABASE_URL).

   Os dois falam SQL. Este arquivo esconde as pequenas diferenças
   e oferece sempre as mesmas funções para o server.js:
       todas(sql, valores)  -> lista de linhas   (SELECT)
       uma(sql, valores)    -> uma linha ou null (SELECT ... WHERE id = ?)
       executar(sql, valores) -> { alteradas }   (INSERT / UPDATE / DELETE)
   ========================================================= */

const fs = require("node:fs");
const path = require("node:path");

async function abrirBanco() {
  if (process.env.DATABASE_URL) return abrirPostgres(process.env.DATABASE_URL);
  return abrirSQLite(process.env.DB_FILE || path.join(__dirname, "alocidadao.db"));
}

/* ---------------- SQLite (local) ---------------- */
function abrirSQLite(arquivo) {
  const { DatabaseSync } = require("node:sqlite");
  const db = new DatabaseSync(arquivo);
  db.exec(fs.readFileSync(path.join(__dirname, "schema.sqlite.sql"), "utf8"));

  // Banco criado pela 1ª versão do projeto? Acrescenta a coluna nova.
  const colunas = db.prepare("PRAGMA table_info(denuncias)").all().map((c) => c.name);
  if (!colunas.includes("usuario_id")) {
    db.exec("ALTER TABLE denuncias ADD COLUMN usuario_id INTEGER REFERENCES usuarios(id) ON DELETE SET NULL");
  }

  return {
    tipo: "SQLite",
    async todas(sql, valores = []) { return db.prepare(sql).all(...valores); },
    async uma(sql, valores = []) { return db.prepare(sql).get(...valores) ?? null; },
    async executar(sql, valores = []) { return { alteradas: Number(db.prepare(sql).run(...valores).changes) }; },
  };
}

/* ---------------- PostgreSQL (Supabase) ---------------- */
async function abrirPostgres(url) {
  const { Pool } = require("pg"); // só é carregado quando usamos Postgres
  // Na internet a conexão é criptografada (SSL); num Postgres local, não.
  const local = /localhost|127\.0\.0\.1|sslmode=disable/.test(url);
  const pool = new Pool({ connectionString: url, ssl: local ? false : { rejectUnauthorized: false }, max: 5 });
  await pool.query(fs.readFileSync(path.join(__dirname, "schema.postgres.sql"), "utf8"));

  // No Postgres os parâmetros são $1, $2... em vez de ?. Convertemos sozinhos.
  const converter = (sql) => { let n = 0; return sql.replace(/\?/g, () => `$${++n}`); };

  return {
    tipo: "PostgreSQL (internet)",
    async todas(sql, valores = []) { return (await pool.query(converter(sql), valores)).rows; },
    async uma(sql, valores = []) { return (await pool.query(converter(sql), valores)).rows[0] ?? null; },
    async executar(sql, valores = []) { return { alteradas: (await pool.query(converter(sql), valores)).rowCount }; },
  };
}

module.exports = { abrirBanco };
