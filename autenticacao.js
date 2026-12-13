/* =========================================================
   autenticacao.js — login, senha e sessão
   ---------------------------------------------------------
   • A senha NUNCA é guardada pura no banco. Guardamos um "hash"
     (scrypt + sal aleatório): uma impressão digital da senha que
     não dá para desfazer. No login, calculamos o hash de novo e comparamos.
   • Depois do login, o navegador recebe um "cookie de sessão" assinado
     (HMAC). Se alguém tentar alterar o cookie, a assinatura não bate.
   ========================================================= */

const crypto = require("node:crypto");

const SEGREDO = process.env.SESSION_SECRET || crypto.randomBytes(32).toString("hex");
const DURACAO_SESSAO = 7 * 24 * 60 * 60; // 7 dias, em segundos

/* ---------- Senhas ---------- */
function gerarHashSenha(senha) {
  const sal = crypto.randomBytes(16).toString("hex");
  const hash = crypto.scryptSync(senha, sal, 64).toString("hex");
  return `${sal}:${hash}`;
}

function conferirSenha(senha, guardado) {
  const [sal, hash] = String(guardado).split(":");
  if (!sal || !hash) return false;
  const calculado = crypto.scryptSync(senha, sal, 64);
  const esperado = Buffer.from(hash, "hex");
  return esperado.length === calculado.length && crypto.timingSafeEqual(esperado, calculado);
}

/* ---------- Sessão (cookie assinado) ---------- */
function assinar(texto) {
  return crypto.createHmac("sha256", SEGREDO).update(texto).digest("base64url");
}

function criarCookieSessao(usuarioId, seguro) {
  const conteudo = Buffer.from(JSON.stringify({ id: usuarioId, expira: Date.now() + DURACAO_SESSAO * 1000 })).toString("base64url");
  const token = `${conteudo}.${assinar(conteudo)}`;
  return `sessao=${token}; HttpOnly; SameSite=Lax; Path=/; Max-Age=${DURACAO_SESSAO}${seguro ? "; Secure" : ""}`;
}

function cookieDeSaida(seguro) {
  return `sessao=; HttpOnly; SameSite=Lax; Path=/; Max-Age=0${seguro ? "; Secure" : ""}`;
}

/* Lê o cookie da requisição e devolve o id do usuário logado (ou null). */
function lerSessao(req) {
  const cookies = Object.fromEntries(
    (req.headers.cookie || "").split(";").map((c) => c.trim().split("=")).filter(([k]) => k)
  );
  const token = cookies.sessao;
  if (!token) return null;
  const [conteudo, assinatura] = token.split(".");
  if (!conteudo || !assinatura) return null;
  const esperada = assinar(conteudo);
  if (assinatura.length !== esperada.length ||
      !crypto.timingSafeEqual(Buffer.from(assinatura), Buffer.from(esperada))) return null;
  try {
    const dados = JSON.parse(Buffer.from(conteudo, "base64url").toString());
    return dados.expira > Date.now() ? dados.id : null;
  } catch {
    return null;
  }
}

/* ---------- Limite de tentativas de login (contra "chutar" senhas) ---------- */
const tentativas = new Map(); // ip -> { quantidade, desde }
function podeTentarLogin(ip) {
  const agora = Date.now();
  const t = tentativas.get(ip);
  if (!t || agora - t.desde > 15 * 60 * 1000) { tentativas.set(ip, { quantidade: 1, desde: agora }); return true; }
  t.quantidade++;
  return t.quantidade <= 10;
}
function limparTentativas(ip) { tentativas.delete(ip); }

module.exports = {
  gerarHashSenha, conferirSenha, criarCookieSessao, cookieDeSaida, lerSessao,
  podeTentarLogin, limparTentativas,
};
