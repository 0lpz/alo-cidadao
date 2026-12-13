/* =========================================================
   app.js — código compartilhado por TODAS as páginas (front-end)
   ---------------------------------------------------------
   • Monta o cabeçalho (menu) e o rodapé de todas as páginas
   • Sabe quem está logado (usuarioAtual)
   • Tem as funções que conversam com o servidor (api.*)

      Navegador (páginas)  --fetch-->  arquivos PHP (pasta api/)  --SQL-->  banco de dados
   ========================================================= */

const BAHIA_CENTER = [-12.6, -41.7];
const SITUACOES = ["Aberta", "Em andamento", "Solucionada"];
const VOTES_KEY = "aloCidadao.apoios";

/* Ícone de cada categoria (usado nos cartões, no mapa e no início) */
const ICONES = {
  "Buracos na via": "🕳️", "Iluminação pública": "💡", "Saneamento/Esgoto": "🚰",
  "Coleta de lixo": "🗑️", "Sinalização": "🚦", "Calçadas/Acessibilidade": "♿",
  "Abastecimento de água": "💧", "Poda/Árvores": "🌳", "Outros": "📌",
};
const icone = (categoria) => ICONES[categoria] || "📌";

/* Fundo dos mapas: OpenStreetMap. O mapa dele é claro; o CSS (.mapa-escuro)
   inverte as cores para combinar com o tema escuro do site. */
function fundoMapa(mapa) {
  mapa.getContainer().classList.add("mapa-escuro");
  const camada = L.tileLayer("https://tile.openstreetmap.org/{z}/{x}/{y}.png", {
    maxZoom: 19, attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
  }).addTo(mapa);
  // garante o tamanho certo depois que a página termina de montar (evita mapa cortado em pedaços)
  setTimeout(() => mapa.invalidateSize(), 200);
  window.addEventListener("load", () => mapa.invalidateSize());
  return camada;
}

/* ---------------------------------------------------------
   API: funções que chamam o servidor
   --------------------------------------------------------- */
async function chamarApi(caminho, opcoes = {}) {
  const resposta = await fetch(caminho, {
    ...opcoes,
    headers: { "Content-Type": "application/json" },
    body: opcoes.body ? JSON.stringify(opcoes.body) : undefined,
  });
  const dados = await resposta.json().catch(() => ({}));
  if (!resposta.ok) throw new Error(dados.erro || "Erro ao falar com o servidor.");
  return dados;
}

const api = {
  // Listas de apoio
  listarCidades:     () => chamarApi("api/cidades.php"),
  listarCategorias:  () => chamarApi("api/categorias.php"),
  estatisticas:      () => chamarApi("api/estatisticas.php"),

  // As 4 operações do CRUD
  buscarDenuncias:   (filtros = {}) => chamarApi("api/denuncias.php?" + new URLSearchParams(
                        Object.entries(filtros).filter(([, v]) => v !== "" && v != null && v !== false))), // BUSCAR
  buscarDenuncia:    (id)        => chamarApi(`api/denuncias.php?id=${id}`),                                // BUSCAR (uma)
  adicionarDenuncia: (dados)     => chamarApi("api/denuncias.php", { method: "POST", body: dados }),          // ADICIONAR
  atualizarDenuncia: (id, dados) => chamarApi(`api/denuncias.php?id=${id}`, { method: "PUT", body: dados }),  // ATUALIZAR
  removerDenuncia:   (id)        => chamarApi(`api/denuncias.php?id=${id}`, { method: "DELETE" }),            // REMOVER

  mudarSituacao:     (id, situacao, observacao) =>
                       chamarApi(`api/situacao.php?id=${id}`, { method: "PATCH", body: { situacao, observacao } }),
  apoiar:            (id, delta) => chamarApi(`api/apoio.php?id=${id}`, { method: "POST", body: { delta } }),

  // Login
  eu:        () => chamarApi("api/eu.php"),
  entrar:    (email, senha) => chamarApi("api/entrar.php", { method: "POST", body: { email, senha } }),
  cadastrar: (nome, email, senha) => chamarApi("api/cadastro.php", { method: "POST", body: { nome, email, senha } }),
  sair:      () => chamarApi("api/sair.php", { method: "POST" }),
};

/* ---------------------------------------------------------
   Sessão: quem está logado?
   Toda página pode fazer:  await sessaoPronta;  e depois usar usuarioAtual
   --------------------------------------------------------- */
let usuarioAtual = null;
const sessaoPronta = api.eu()
  .then((r) => { usuarioAtual = r.usuario; })
  .catch(() => { usuarioAtual = null; })
  .finally(() => renderUserArea());

function exigirLogin() {
  if (!usuarioAtual) location.href = "entrar.html?voltar=" + encodeURIComponent((location.pathname.split("/").pop() || "index.html") + location.search);
  return !!usuarioAtual;
}

async function sair() {
  await api.sair();
  location.href = "index.html";
}

/* ---------------------------------------------------------
   Cabeçalho e rodapé (iguais em todas as páginas)
   --------------------------------------------------------- */
const PAGINAS = [
  ["index.html", "Início"], ["denuncias.html", "Denúncias"], ["mapa.html", "Mapa"],
  ["estatisticas.html", "Estatísticas"], ["contato.html", "Contato"],
];

function renderHeader() {
  const aqui = location.pathname.split("/").pop() || "index.html";
  const header = document.getElementById("site-header");
  if (!header) return;
  header.className = "site";
  header.innerHTML = `
    <div class="nav-row">
      <a href="index.html" class="logo" aria-label="Alô Cidadão — início">
        <img src="logo.png" alt="">
        <div class="logo-text">ALÔ <span>CIDADÃO</span></div>
      </a>
      <nav class="links" aria-label="Menu principal">
        ${PAGINAS.map(([href, nome]) => `<a href="${href}" class="${href === aqui ? "active" : ""}">${nome}</a>`).join("")}
      </nav>
      <div class="nav-actions">
        <a href="nova-denuncia.html" class="btn btn-primary btn-sm">+ <span class="lbl-long">Registrar denúncia</span><span class="lbl-short">Denunciar</span></a>
        <div id="user-area"></div>
        <button class="menu-toggle" aria-label="Abrir menu" onclick="document.getElementById('site-header').classList.toggle('menu-open')">☰</button>
      </div>
    </div>`;
}

function renderUserArea() {
  const area = document.getElementById("user-area");
  if (!area) return;
  if (!usuarioAtual) {
    area.innerHTML = `<a href="entrar.html" class="btn btn-ghost btn-sm">Entrar</a>`;
    return;
  }
  const u = usuarioAtual;
  const ehPrefeitura = u.papel === "prefeitura";
  area.innerHTML = `
    <div class="user-menu" id="userMenu">
      <button class="user-btn" onclick="document.getElementById('userMenu').classList.toggle('open')" aria-haspopup="true">
        <span class="avatar ${ehPrefeitura ? "prefeitura" : ""}">${escapeHtml(u.nome.trim()[0].toUpperCase())}</span>
        <span class="nm">${escapeHtml(u.nome.split(" ")[0])}</span>
      </button>
      <div class="user-dropdown">
        <div class="who"><strong>${escapeHtml(u.nome)}</strong>${escapeHtml(u.email)}<br>${ehPrefeitura ? "Conta da prefeitura" : "Morador"}</div>
        ${ehPrefeitura ? `<a href="painel.html">🏛️ Painel da prefeitura</a>` : ""}
        <a href="denuncias.html?minhas=1">📋 Minhas denúncias</a>
        <a href="nova-denuncia.html">➕ Nova denúncia</a>
        <button onclick="sair()">↩ Sair</button>
      </div>
    </div>`;
}

function renderFooter() {
  const footer = document.getElementById("site-footer");
  if (!footer) return;
  footer.className = "site";
  footer.innerHTML = `
    <div class="footer-grid">
      <div>
        <div class="logo-text" style="color:var(--text);margin-bottom:10px;">ALÔ <span>CIDADÃO</span></div>
        Plataforma cidadã para registrar e acompanhar problemas de infraestrutura nas cidades da Bahia.
      </div>
      <div><h4>Navegar</h4>${PAGINAS.map(([h, n]) => `<a href="${h}">${n}</a>`).join("")}</div>
      <div><h4>Participar</h4>
        <a href="nova-denuncia.html">Registrar denúncia</a>
        <a href="entrar.html">Entrar / criar conta</a>
        <a href="denuncias.html?situacao=Solucionada">Problemas solucionados</a>
      </div>
    </div>
    <div class="footer-bottom">Projeto acadêmico · Willian, Enzo e Arthur · não vinculado a órgãos públicos</div>`;
}

/* ---------------------------------------------------------
   Apoios (▲): o navegador lembra em quais denúncias já votou
   --------------------------------------------------------- */
let votedIds = (() => { try { return new Set(JSON.parse(localStorage.getItem(VOTES_KEY) || "[]")); } catch { return new Set(); } })();
function saveVotes() { localStorage.setItem(VOTES_KEY, JSON.stringify([...votedIds])); }
async function toggleVote(id) {
  const jaVotou = votedIds.has(id);
  const atualizada = await api.apoiar(id, jaVotou ? -1 : 1);
  jaVotou ? votedIds.delete(id) : votedIds.add(id);
  saveVotes();
  return atualizada;
}

/* ---------------------------------------------------------
   Helpers de apresentação
   --------------------------------------------------------- */
function statusClass(s) {
  if (s === "Aberta") return "status-aberto";
  if (s === "Em andamento") return "status-analise";
  return "status-resolvido";
}
const STATUS_COR = { "Aberta": "#F2545B", "Em andamento": "#2E86AB", "Solucionada": "#06A77D" };

function formatDate(d, comHora) {
  const dt = new Date(String(d).replace(" ", "T"));
  if (isNaN(dt)) return d;
  const opcoes = { day: "2-digit", month: "short", year: "numeric" };
  if (comHora) Object.assign(opcoes, { hour: "2-digit", minute: "2-digit" });
  return dt.toLocaleDateString("pt-BR", opcoes);
}
function tempoAtras(d) {
  const dt = new Date(String(d).replace(" ", "T"));
  const dias = Math.floor((Date.now() - dt) / 86400000);
  if (isNaN(dias)) return "";
  if (dias <= 0) return "hoje";
  if (dias === 1) return "ontem";
  if (dias < 30) return `há ${dias} dias`;
  return formatDate(d);
}
function escapeHtml(str) {
  const div = document.createElement("div");
  div.textContent = str ?? "";
  return div.innerHTML;
}

/* Miniatura: a foto enviada, ou uma arte com a cor e o ícone da categoria */
function thumbHtml(c) {
  if (c.foto) return `<img src="${c.foto}" alt="${escapeHtml(c.titulo)}" loading="lazy">`;
  const cor = c.categoria_cor || "#9AA7B0";
  return `<div class="thumb-art" style="background:linear-gradient(135deg, ${cor}55, ${cor}15 60%, #0A2130)">${icone(c.categoria)}</div>`;
}

function cardHtml(c) {
  return `
    <a class="card" href="denuncia.html?id=${c.id}">
      <div class="thumb">${thumbHtml(c)}<span class="tag ${statusClass(c.situacao)}">${c.situacao}</span></div>
      <div class="card-body">
        <span class="cat-pill"><span class="cat-dot" style="background:${c.categoria_cor}"></span>${escapeHtml(c.categoria)}
          ${usuarioAtual && c.usuario_id === usuarioAtual.id ? '<span class="mine">sua</span>' : ""}</span>
        <h3>${escapeHtml(c.titulo)}</h3>
        <p class="desc">${escapeHtml(c.descricao)}</p>
        <div class="meta">
          <span>📍 ${escapeHtml(c.cidade)} · ${tempoAtras(c.criada_em)}</span>
          <button class="upvote ${votedIds.has(c.id) ? "voted" : ""}" onclick="event.preventDefault(); handleVote(${c.id}, this)" aria-label="Apoiar">▲ ${c.apoios}</button>
        </div>
      </div>
    </a>`;
}

/* Clique no ▲ de um cartão (funciona em qualquer página) */
async function handleVote(id, botao) {
  try {
    const d = await toggleVote(id);
    if (botao) { botao.textContent = `▲ ${d.apoios}`; botao.classList.toggle("voted", votedIds.has(id)); }
    return d;
  } catch (e) { showToast(e.message, true); }
}

function fillSelect(el, items, getValue = (i) => i.id, getLabel = (i) => i.nome) {
  items.forEach((item) => {
    const opt = document.createElement("option");
    opt.value = getValue(item);
    opt.textContent = getLabel(item);
    el.appendChild(opt);
  });
}

/* ---------------------------------------------------------
   Componentes de UI (toast, modal)
   --------------------------------------------------------- */
function showToast(msg, erro) {
  let t = document.getElementById("toast");
  if (!t) {
    t = document.createElement("div");
    t.id = "toast"; t.setAttribute("role", "status");
    document.body.appendChild(t);
  }
  t.className = "toast" + (erro ? " erro" : "");
  t.textContent = msg;
  requestAnimationFrame(() => t.classList.add("show"));
  clearTimeout(window._toastTimer);
  window._toastTimer = setTimeout(() => t.classList.remove("show"), 3000);
}
function openModal(id) { document.getElementById(id).classList.add("open"); }
function closeModal(id) { document.getElementById(id).classList.remove("open"); }

document.addEventListener("click", (e) => {
  if (e.target.classList?.contains("overlay")) e.target.classList.remove("open");
  const menu = document.getElementById("userMenu");
  if (menu && !menu.contains(e.target)) menu.classList.remove("open");
});
document.addEventListener("keydown", (e) => {
  if (e.key === "Escape") document.querySelectorAll(".overlay.open, .user-menu.open").forEach((o) => o.classList.remove("open"));
});

renderHeader();
renderFooter();
