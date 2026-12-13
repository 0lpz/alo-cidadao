/* =========================================================
   banco/popular.js — dados iniciais
   Na primeira vez que o sistema roda, preenche as tabelas vazias:
   cidades, categorias, a conta da prefeitura e denúncias de exemplo.
   ========================================================= */

const fs = require("node:fs");
const path = require("node:path");
const crypto = require("node:crypto");
const { gerarHashSenha } = require("../autenticacao");

const CATEGORIAS = [
  ["Buracos na via", "#F2545B"],
  ["Iluminação pública", "#F5B700"],
  ["Saneamento/Esgoto", "#06A77D"],
  ["Coleta de lixo", "#2E86AB"],
  ["Sinalização", "#B98CE0"],
  ["Calçadas/Acessibilidade", "#E39A4A"],
  ["Abastecimento de água", "#4FA8E0"],
  ["Poda/Árvores", "#7FBF6A"],
  ["Outros", "#9AA7B0"],
];

// [título, descrição, endereço, denunciante, cidade, categoria, situação, apoios, lat, lng, dias atrás, histórico]
const EXEMPLOS = [
  ["Cratera profunda na Av. Paralela sentido Itapuã", "Buraco com mais de 1 metro de diâmetro causando acidentes com motociclistas há três semanas.",
    "Av. Luís Viana Filho, próx. ao shopping", "Enzo Rafael", "Salvador", "Buracos na via", "Em andamento", 142, -12.9789, -38.4526, 20,
    [["Em andamento", "Equipe de manutenção vistoriou o local. Reparo previsto para a próxima semana."]]],
  ["Rua inteira sem iluminação no bairro Tomba", "Cinco postes apagados há mais de um mês. À noite a rua fica totalmente escura e perigosa.",
    "Rua Nova, bairro Tomba", "Arthur", "Feira de Santana", "Iluminação pública", "Aberta", 37, -12.2905, -38.9561, 12, []],
  ["Esgoto a céu aberto perto da escola", "Vazamento de esgoto na porta da escola municipal, com mau cheiro e risco para as crianças.",
    "Rua das Flores, 120 — Centro", "Willian", "Vitória da Conquista", "Saneamento/Esgoto", "Aberta", 58, -14.8640, -40.8390, 8, []],
  ["Lixo acumulado na praça central", "A coleta não passa há duas semanas e o lixo está se acumulando na praça.",
    "Praça Rui Barbosa", "Maria Souza", "Ilhéus", "Coleta de lixo", "Solucionada", 21, -14.7960, -39.0480, 30,
    [["Em andamento", "Caminhão de coleta remanejado para o bairro."], ["Solucionada", "Praça limpa e coleta normalizada três vezes por semana."]]],
  ["Semáforo apagado em cruzamento movimentado", "O semáforo do cruzamento está desligado desde a chuva de domingo. Risco alto de batidas.",
    "Av. Olívia Flores com Rua Bahia", "Carlos Lima", "Vitória da Conquista", "Sinalização", "Aberta", 15, -14.8710, -40.8300, 3, []],
  ["Falta d'água há 5 dias no bairro", "Várias ruas do bairro estão sem abastecimento desde segunda-feira, sem aviso prévio.",
    "Bairro Jardim Brasil", "Ana Paula", "Jequié", "Abastecimento de água", "Em andamento", 64, -13.8580, -40.0820, 5,
    [["Em andamento", "Embasa informou troca de bomba na estação. Previsão de retorno em 48h."]]],
];

function dataAtras(dias) {
  const d = new Date(Date.now() - dias * 24 * 60 * 60 * 1000);
  return d.toLocaleString("sv-SE", { timeZone: "America/Bahia" }); // "2026-12-13 10:30:00"
}

async function popularBanco(db) {
  const contar = async (tabela) => Number((await db.uma(`SELECT COUNT(*) AS n FROM ${tabela}`)).n);

  if ((await contar("cidades")) === 0) {
    const cidades = JSON.parse(fs.readFileSync(path.join(__dirname, "cidades.json"), "utf8"));
    const marcadores = cidades.map(() => "(?, ?, ?)").join(", ");
    await db.executar(`INSERT INTO cidades (nome, latitude, longitude) VALUES ${marcadores}`,
      cidades.flatMap((c) => [c.nome, c.lat, c.lng]));
    console.log(`  ✔ ${cidades.length} cidades cadastradas`);
  }

  if ((await contar("categorias")) === 0) {
    for (const [nome, cor] of CATEGORIAS) await db.executar("INSERT INTO categorias (nome, cor) VALUES (?, ?)", [nome, cor]);
    console.log(`  ✔ ${CATEGORIAS.length} categorias cadastradas`);
  }

  // Conta da prefeitura (administrador)
  const emailAdmin = (process.env.ADMIN_EMAIL || "prefeitura@alocidadao.com").toLowerCase();
  if (!(await db.uma("SELECT id FROM usuarios WHERE papel = 'prefeitura'"))) {
    let senha = process.env.ADMIN_SENHA;
    if (!senha) {
      // No computador usamos uma senha fácil para a demonstração; online, uma aleatória.
      senha = process.env.NODE_ENV === "production" ? crypto.randomBytes(9).toString("base64url") : "prefeitura123";
      console.log(`  ✔ Conta da prefeitura: ${emailAdmin} / senha: ${senha}`);
    }
    await db.executar("INSERT INTO usuarios (nome, email, senha_hash, papel, criado_em) VALUES (?, ?, ?, 'prefeitura', ?)",
      ["Prefeitura (administração)", emailAdmin, gerarHashSenha(senha), dataAtras(0)]);
  }

  if ((await contar("denuncias")) === 0) {
    for (const e of EXEMPLOS) {
      const cidade = await db.uma("SELECT id FROM cidades WHERE nome = ?", [e[4]]);
      const categoria = await db.uma("SELECT id FROM categorias WHERE nome = ?", [e[5]]);
      const criada = dataAtras(e[10]);
      const nova = await db.uma(`
        INSERT INTO denuncias (titulo, descricao, endereco, nome_denunciante, cidade_id, categoria_id,
                               situacao, apoios, latitude, longitude, criada_em, atualizada_em)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?) RETURNING id`,
        [e[0], e[1], e[2], e[3], cidade.id, categoria.id, e[6], e[7], e[8], e[9], criada, criada]);

      await db.executar("INSERT INTO historico (denuncia_id, autor, situacao, observacao, criado_em) VALUES (?, ?, 'Aberta', 'Denúncia registrada.', ?)",
        [nova.id, e[3], criada]);
      let dias = e[10];
      for (const [situacao, obs] of e[11]) {
        dias = Math.max(0, dias - 3);
        await db.executar("INSERT INTO historico (denuncia_id, autor, situacao, observacao, criado_em) VALUES (?, 'Prefeitura (administração)', ?, ?, ?)",
          [nova.id, situacao, obs, dataAtras(dias)]);
      }
    }
    console.log(`  ✔ ${EXEMPLOS.length} denúncias de exemplo cadastradas`);
  }
}

module.exports = { popularBanco, dataAtras };
