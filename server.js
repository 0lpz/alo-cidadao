/* =========================================================
   ALÔ CIDADÃO — Servidor (back-end)
   ---------------------------------------------------------
   Recebe os pedidos do navegador, confere quem está logado,
   executa o SQL no banco e devolve a resposta em JSON.

   As 4 operações (CRUD) da tabela DENÚNCIAS:
     ADICIONAR  -> POST   /api/denuncias
     BUSCAR     -> GET    /api/denuncias   (filtros: cidade, categoria, situação, texto)
     ATUALIZAR  -> PUT    /api/denuncias/:id
     REMOVER    -> DELETE /api/denuncias/:id

   Arquivos que ajudam este aqui:
     banco/conexao.js   -> abre o SQLite (computador) ou o PostgreSQL (internet)
     banco/popular.js   -> dados iniciais (cidades, categorias, exemplos)
     autenticacao.js    -> senhas e sessão (login)

   Para rodar:  node server.js   e abrir  http://localhost:3000
   ========================================================= */

const http = require("node:http");
const fs = require("node:fs");
const path = require("node:path");
const { abrirBanco } = require("./banco/conexao");
const { popularBanco, dataAtras } = require("./banco/popular");
const auth = require("./autenticacao");

const PORTA = Number(process.env.PORT) || 3000;
const PASTA_PUBLICA = path.join(__dirname, "public");
const SITUACOES = ["Aberta", "Em andamento", "Solucionada"];
const agora = () => dataAtras(0);

let db; // conexão aberta no início (veja iniciar() lá embaixo)

/* Consulta base: junta (JOIN) as tabelas para trazer, junto com a
   denúncia, o NOME da cidade e o NOME/COR da categoria. */
const SELECT_DENUNCIAS = `
  SELECT d.id, d.titulo, d.descricao, d.endereco, d.nome_denunciante, d.usuario_id,
         d.situacao, d.apoios, d.latitude, d.longitude, d.foto,
         d.criada_em, d.atualizada_em,
         d.cidade_id,    ci.nome AS cidade,
         d.categoria_id, ca.nome AS categoria, ca.cor AS categoria_cor
    FROM denuncias d
    JOIN cidades    ci ON ci.id = d.cidade_id
    JOIN categorias ca ON ca.id = d.categoria_id`;

/* Quem pode editar/apagar: o autor da denúncia ou a prefeitura. */
function podeEditar(usuario, denuncia) {
  return !!usuario && (usuario.papel === "prefeitura" || usuario.id === denuncia.usuario_id);
}
function comPermissao(usuario, d) {
  return { ...d, pode_editar: podeEditar(usuario, d) };
}

/* =========================================================
   AS QUATRO OPERAÇÕES (CRUD)
   ========================================================= */

// ---- BUSCAR (Read): lista com filtros opcionais ----
async function buscarDenuncias(filtros, usuario) {
  const condicoes = [];
  const valores = [];

  if (filtros.cidade_id)    { condicoes.push("d.cidade_id = ?");    valores.push(Number(filtros.cidade_id)); }
  if (filtros.categoria_id) { condicoes.push("d.categoria_id = ?"); valores.push(Number(filtros.categoria_id)); }
  if (filtros.situacao)     { condicoes.push("d.situacao = ?");     valores.push(filtros.situacao); }
  if (filtros.minhas && usuario) { condicoes.push("d.usuario_id = ?"); valores.push(usuario.id); }
  if (filtros.busca) {
    condicoes.push("(LOWER(d.titulo) LIKE ? OR LOWER(d.descricao) LIKE ? OR LOWER(d.endereco) LIKE ?)");
    const termo = `%${String(filtros.busca).toLowerCase()}%`;
    valores.push(termo, termo, termo);
  }

  const where = condicoes.length ? " WHERE " + condicoes.join(" AND ") : "";
  const ordem = filtros.ordem === "recentes" ? "d.id DESC" : "d.apoios DESC, d.id DESC";
  // Os "?" são preenchidos pelo banco: isso evita SQL Injection.
  const lista = await db.todas(`${SELECT_DENUNCIAS}${where} ORDER BY ${ordem}`, valores);
  return lista.map((d) => comPermissao(usuario, d));
}

async function buscarDenunciaPorId(id) {
  return db.uma(`${SELECT_DENUNCIAS} WHERE d.id = ?`, [id]);
}

async function buscarHistorico(id) {
  return db.todas("SELECT autor, situacao, observacao, criado_em FROM historico WHERE denuncia_id = ? ORDER BY id", [id]);
}

// ---- ADICIONAR (Create) ----
async function adicionarDenuncia(dados, usuario) {
  const momento = agora();
  const nova = await db.uma(`
    INSERT INTO denuncias (titulo, descricao, endereco, nome_denunciante, usuario_id, cidade_id, categoria_id,
                           latitude, longitude, foto, criada_em, atualizada_em)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?) RETURNING id`,
    [dados.titulo, dados.descricao, dados.endereco, usuario.nome, usuario.id, dados.cidade_id, dados.categoria_id,
     dados.latitude, dados.longitude, dados.foto, momento, momento]);

  await registrarHistorico(nova.id, usuario, "Aberta", "Denúncia registrada.");
  return buscarDenunciaPorId(nova.id);
}

// ---- ATUALIZAR (Update) ----
async function atualizarDenuncia(id, dados, usuario, anterior) {
  await db.executar(`
    UPDATE denuncias
       SET titulo = ?, descricao = ?, endereco = ?, cidade_id = ?, categoria_id = ?,
           situacao = ?, atualizada_em = ?
     WHERE id = ?`,
    [dados.titulo, dados.descricao, dados.endereco, dados.cidade_id, dados.categoria_id,
     dados.situacao, agora(), id]);

  // Toda mudança de situação (ou observação escrita) entra no histórico
  if (dados.situacao !== anterior.situacao || dados.observacao) {
    await registrarHistorico(id, usuario, dados.situacao,
      dados.observacao || `Situação alterada para "${dados.situacao}".`);
  }
  return buscarDenunciaPorId(id);
}

// ---- REMOVER (Delete) ----
async function removerDenuncia(id) {
  // O histórico é apagado junto automaticamente (ON DELETE CASCADE)
  const { alteradas } = await db.executar("DELETE FROM denuncias WHERE id = ?", [id]);
  return alteradas > 0;
}

async function registrarHistorico(denunciaId, usuario, situacao, observacao) {
  await db.executar("INSERT INTO historico (denuncia_id, usuario_id, autor, situacao, observacao, criado_em) VALUES (?, ?, ?, ?, ?, ?)",
    [denunciaId, usuario.id, usuario.nome, situacao, observacao, agora()]);
}

// Extra: apoiar / retirar apoio (botão ▲)
async function alterarApoio(id, delta) {
  await db.executar("UPDATE denuncias SET apoios = CASE WHEN apoios + ? < 0 THEN 0 ELSE apoios + ? END WHERE id = ?", [delta, delta, id]);
  return buscarDenunciaPorId(id);
}

// Extra: números para Início, Estatísticas e Painel (COUNT + GROUP BY)
async function estatisticas() {
  const numero = async (sql) => Number((await db.uma(sql)).n);
  const lista = async (sql) => (await db.todas(sql)).map((l) => ({ ...l, total: Number(l.total) }));
  return {
    total: await numero("SELECT COUNT(*) AS n FROM denuncias"),
    solucionadas: await numero("SELECT COUNT(*) AS n FROM denuncias WHERE situacao = 'Solucionada'"),
    cidades: await numero("SELECT COUNT(DISTINCT cidade_id) AS n FROM denuncias"),
    usuarios: await numero("SELECT COUNT(*) AS n FROM usuarios WHERE papel = 'cidadao'"),
    porCidade: await lista(`
      SELECT ci.nome, COUNT(*) AS total FROM denuncias d
        JOIN cidades ci ON ci.id = d.cidade_id
       GROUP BY ci.id, ci.nome ORDER BY total DESC, ci.nome LIMIT 10`),
    porCategoria: await lista(`
      SELECT ca.nome, ca.cor, COUNT(*) AS total FROM denuncias d
        JOIN categorias ca ON ca.id = d.categoria_id
       GROUP BY ca.id, ca.nome, ca.cor ORDER BY total DESC`),
    porSituacao: await lista(`
      SELECT situacao AS nome, COUNT(*) AS total FROM denuncias
       GROUP BY situacao ORDER BY total DESC`),
  };
}

/* Confere se os dados do formulário estão completos e válidos.
   Devolve uma mensagem de erro, ou null se estiver tudo certo. */
async function validarDenuncia(dados, ehAtualizacao) {
  for (const campo of ["titulo", "descricao", "endereco"]) {
    if (typeof dados[campo] !== "string" || !dados[campo].trim()) return `O campo "${campo}" é obrigatório.`;
    dados[campo] = dados[campo].trim();
  }
  if (dados.titulo.length > 150) return "O título pode ter no máximo 150 caracteres.";
  if (dados.descricao.length > 3000) return "A descrição pode ter no máximo 3000 caracteres.";
  dados.cidade_id = Number(dados.cidade_id);
  dados.categoria_id = Number(dados.categoria_id);
  if (!(await db.uma("SELECT id FROM cidades WHERE id = ?", [dados.cidade_id]))) return "Escolha uma cidade válida.";
  if (!(await db.uma("SELECT id FROM categorias WHERE id = ?", [dados.categoria_id]))) return "Escolha uma categoria válida.";
  if (ehAtualizacao && !SITUACOES.includes(dados.situacao)) return "Situação inválida.";
  dados.observacao = typeof dados.observacao === "string" ? dados.observacao.trim().slice(0, 500) : "";
  dados.latitude = Number.isFinite(dados.latitude) ? dados.latitude : null;
  dados.longitude = Number.isFinite(dados.longitude) ? dados.longitude : null;
  dados.foto = typeof dados.foto === "string" && /^data:image\/(jpeg|png|webp);base64,/.test(dados.foto) ? dados.foto : null;
  return null;
}

/* =========================================================
   USUÁRIOS: cadastro, login e sessão
   ========================================================= */
async function usuarioLogado(req) {
  const id = auth.lerSessao(req);
  return id ? db.uma("SELECT id, nome, email, papel FROM usuarios WHERE id = ?", [id]) : null;
}

const EMAIL_VALIDO = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

async function cadastrar(dados) {
  const nome = String(dados.nome || "").trim();
  const email = String(dados.email || "").trim().toLowerCase();
  const senha = String(dados.senha || "");
  if (nome.length < 2) return { erro: "Informe seu nome." };
  if (!EMAIL_VALIDO.test(email)) return { erro: "E-mail inválido." };
  if (senha.length < 6) return { erro: "A senha precisa ter pelo menos 6 caracteres." };
  if (await db.uma("SELECT id FROM usuarios WHERE email = ?", [email])) return { erro: "Este e-mail já está cadastrado." };

  const novo = await db.uma("INSERT INTO usuarios (nome, email, senha_hash, papel, criado_em) VALUES (?, ?, ?, 'cidadao', ?) RETURNING id",
    [nome, email, auth.gerarHashSenha(senha), agora()]);
  return { usuario: { id: novo.id, nome, email, papel: "cidadao" } };
}

async function entrar(dados) {
  const email = String(dados.email || "").trim().toLowerCase();
  const linha = await db.uma("SELECT id, nome, email, papel, senha_hash FROM usuarios WHERE email = ?", [email]);
  if (!linha || !auth.conferirSenha(String(dados.senha || ""), linha.senha_hash)) return null;
  const { senha_hash, ...usuario } = linha;
  return usuario;
}

/* =========================================================
   SERVIDOR HTTP
   ========================================================= */
const TIPOS = {
  ".html": "text/html; charset=utf-8", ".css": "text/css; charset=utf-8",
  ".js": "text/javascript; charset=utf-8", ".png": "image/png", ".jpg": "image/jpeg",
  ".svg": "image/svg+xml", ".ico": "image/x-icon", ".json": "application/json",
};

function responderJSON(res, status, corpo, cabecalhos = {}) {
  res.writeHead(status, { "Content-Type": "application/json; charset=utf-8", ...cabecalhos });
  res.end(JSON.stringify(corpo));
}

function lerCorpo(req) {
  return new Promise((resolve, reject) => {
    let texto = "";
    req.setEncoding("utf8");
    req.on("data", (parte) => {
      texto += parte;
      if (texto.length > 6 * 1024 * 1024) { reject(Object.assign(new Error("Arquivo muito grande."), { status: 413 })); req.destroy(); }
    });
    req.on("end", () => {
      try { resolve(texto ? JSON.parse(texto) : {}); } catch { reject(Object.assign(new Error("JSON inválido."), { status: 400 })); }
    });
    req.on("error", reject);
  });
}

function servirArquivo(res, caminhoUrl) {
  let relativo;
  try { relativo = decodeURIComponent(caminhoUrl === "/" ? "/index.html" : caminhoUrl); } catch { relativo = "/404"; }
  const arquivo = path.normalize(path.join(PASTA_PUBLICA, relativo));
  if (!arquivo.startsWith(PASTA_PUBLICA + path.sep)) { res.writeHead(403); return res.end("Proibido"); }
  fs.readFile(arquivo, (erro, conteudo) => {
    if (erro) { res.writeHead(404, { "Content-Type": "text/plain; charset=utf-8" }); return res.end("Página não encontrada"); }
    res.writeHead(200, { "Content-Type": TIPOS[path.extname(arquivo)] || "application/octet-stream" });
    res.end(conteudo);
  });
}

const ehHttps = (req) => req.headers["x-forwarded-proto"] === "https";
const ipDe = (req) => String(req.headers["x-forwarded-for"] || req.socket.remoteAddress).split(",")[0].trim();

async function tratarApi(req, res, url) {
  const partes = url.pathname.split("/").filter(Boolean); // ex.: ["api","denuncias","5"]
  const recurso = partes[1];
  const id = partes[2] !== undefined ? Number(partes[2]) : null;
  const metodo = req.method;
  const usuario = await usuarioLogado(req);

  // Pedidos que mudam dados precisam vir do nosso site, em JSON (proteção contra CSRF)
  if (metodo !== "GET" && !String(req.headers["content-type"] || "").includes("application/json"))
    return responderJSON(res, 415, { erro: "Envie os dados em JSON." });

  /* ----- rotas de apoio ----- */
  if (recurso === "saude") return responderJSON(res, 200, { ok: true, banco: db.tipo });

  if (recurso === "cidades" && metodo === "GET") {
    // Ordenamos no JavaScript porque o ORDER BY do SQLite não entende acentos
    const cidades = await db.todas("SELECT id, nome, latitude, longitude FROM cidades");
    return responderJSON(res, 200, cidades.sort((a, b) => a.nome.localeCompare(b.nome, "pt-BR")));
  }
  if (recurso === "categorias" && metodo === "GET")
    return responderJSON(res, 200, await db.todas("SELECT id, nome, cor FROM categorias ORDER BY id"));
  if (recurso === "estatisticas" && metodo === "GET")
    return responderJSON(res, 200, await estatisticas());

  /* ----- login ----- */
  if (recurso === "eu" && metodo === "GET") return responderJSON(res, 200, { usuario });

  if (recurso === "cadastro" && metodo === "POST") {
    const r = await cadastrar(await lerCorpo(req));
    if (r.erro) return responderJSON(res, 400, { erro: r.erro });
    return responderJSON(res, 201, { usuario: r.usuario }, { "Set-Cookie": auth.criarCookieSessao(r.usuario.id, ehHttps(req)) });
  }
  if (recurso === "entrar" && metodo === "POST") {
    if (!auth.podeTentarLogin(ipDe(req))) return responderJSON(res, 429, { erro: "Muitas tentativas. Espere 15 minutos." });
    const u = await entrar(await lerCorpo(req));
    if (!u) return responderJSON(res, 401, { erro: "E-mail ou senha incorretos." });
    auth.limparTentativas(ipDe(req));
    return responderJSON(res, 200, { usuario: u }, { "Set-Cookie": auth.criarCookieSessao(u.id, ehHttps(req)) });
  }
  if (recurso === "sair" && metodo === "POST")
    return responderJSON(res, 200, { ok: true }, { "Set-Cookie": auth.cookieDeSaida(ehHttps(req)) });

  /* ----- denúncias (CRUD) ----- */
  if (recurso === "denuncias") {
    if (id !== null && !Number.isInteger(id)) return responderJSON(res, 400, { erro: "ID inválido." });

    // BUSCAR: GET /api/denuncias?cidade_id=1&categoria_id=2&situacao=Aberta&busca=buraco
    if (metodo === "GET" && id === null)
      return responderJSON(res, 200, await buscarDenuncias(Object.fromEntries(url.searchParams), usuario));

    // ADICIONAR: POST /api/denuncias  (precisa estar logado)
    if (metodo === "POST" && id === null) {
      if (!usuario) return responderJSON(res, 401, { erro: "Entre na sua conta para registrar uma denúncia." });
      const dados = await lerCorpo(req);
      const erro = await validarDenuncia(dados, false);
      if (erro) return responderJSON(res, 400, { erro });
      return responderJSON(res, 201, comPermissao(usuario, await adicionarDenuncia(dados, usuario)));
    }

    const denuncia = id !== null ? await buscarDenunciaPorId(id) : null;
    if (!denuncia) return responderJSON(res, 404, { erro: "Denúncia não encontrada." });

    // BUSCAR uma, com o histórico: GET /api/denuncias/5
    if (metodo === "GET" && partes.length === 3)
      return responderJSON(res, 200, { ...comPermissao(usuario, denuncia), historico: await buscarHistorico(id) });

    // Apoiar: POST /api/denuncias/5/apoio  { "delta": 1 } ou { "delta": -1 }
    if (metodo === "POST" && partes[3] === "apoio") {
      const { delta } = await lerCorpo(req);
      if (delta !== 1 && delta !== -1) return responderJSON(res, 400, { erro: "delta deve ser 1 ou -1." });
      return responderJSON(res, 200, comPermissao(usuario, await alterarApoio(id, delta)));
    }

    // Daqui para baixo só o autor ou a prefeitura
    if (!usuario) return responderJSON(res, 401, { erro: "Entre na sua conta." });
    if (!podeEditar(usuario, denuncia)) return responderJSON(res, 403, { erro: "Só quem registrou a denúncia ou a prefeitura pode alterá-la." });

    // ATUALIZAR: PUT /api/denuncias/5
    if (metodo === "PUT" && partes.length === 3) {
      const dados = await lerCorpo(req);
      const erro = await validarDenuncia(dados, true);
      if (erro) return responderJSON(res, 400, { erro });
      return responderJSON(res, 200, comPermissao(usuario, await atualizarDenuncia(id, dados, usuario, denuncia)));
    }

    // Atualizar só a situação (painel da prefeitura): PATCH /api/denuncias/5/situacao
    if (metodo === "PATCH" && partes[3] === "situacao") {
      const { situacao, observacao } = await lerCorpo(req);
      const dados = { ...denuncia, situacao, observacao: typeof observacao === "string" ? observacao.trim().slice(0, 500) : "" };
      if (!SITUACOES.includes(situacao)) return responderJSON(res, 400, { erro: "Situação inválida." });
      return responderJSON(res, 200, comPermissao(usuario, await atualizarDenuncia(id, dados, usuario, denuncia)));
    }

    // REMOVER: DELETE /api/denuncias/5
    if (metodo === "DELETE" && partes.length === 3) {
      await removerDenuncia(id);
      return responderJSON(res, 200, { mensagem: "Denúncia removida." });
    }
  }

  responderJSON(res, 404, { erro: "Rota não encontrada." });
}

const servidor = http.createServer(async (req, res) => {
  res.setHeader("X-Content-Type-Options", "nosniff");
  res.setHeader("Referrer-Policy", "strict-origin-when-cross-origin");
  const url = new URL(req.url, "http://localhost");
  try {
    if (url.pathname.startsWith("/api/")) return await tratarApi(req, res, url);
    if (req.method !== "GET" && req.method !== "HEAD") { res.writeHead(405); return res.end(); }
    servirArquivo(res, url.pathname);
  } catch (erro) {
    if (!erro.status) console.error(erro);
    responderJSON(res, erro.status || 500, { erro: erro.status ? erro.message : "Erro interno no servidor." });
  }
});

async function iniciar() {
  db = await abrirBanco();
  console.log(`\n  Banco de dados: ${db.tipo}`);
  await popularBanco(db);
  servidor.listen(PORTA, () => {
    console.log(`\n  ALÔ CIDADÃO rodando!  Abra no navegador: http://localhost:${PORTA}\n`);
  });
}

iniciar().catch((erro) => {
  console.error("\n  Não foi possível iniciar o servidor:", erro.message, "\n");
  process.exit(1);
});
