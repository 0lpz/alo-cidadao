# Alô Cidadão

Plataforma para registrar e acompanhar **denúncias de problemas públicos** (buracos, iluminação, esgoto, lixo...) nas cidades da Bahia. É inspirada no ReclameAqui.

Projeto acadêmico de **Willian, Enzo e Arthur**, feito a partir do site criado pelo Enzo Rafael.

> **Para entender o código** (como o banco conecta, o que faz cada arquivo, perguntas do professor): leia o [COMO_FUNCIONA.md](COMO_FUNCIONA.md). Sobre o banco de dados: [BANCO_DE_DADOS.md](BANCO_DE_DADOS.md).

**O que o site faz:** cadastro e login de moradores; as 4 operações (adicionar, buscar, atualizar e remover denúncias); histórico de atualizações de cada denúncia; mapa geral; estatísticas; painel da prefeitura.

---

## Rodar no computador

1. Instale o **Node.js 22.13 ou mais novo**: https://nodejs.org (versão "LTS").
2. Dê dois cliques em **`INICIAR.bat`** (ou rode `node server.js` dentro da pasta).
3. Abra **http://localhost:3000**

No computador o banco é **SQLite**: ele é criado sozinho em `banco/alocidadao.db`, já com as cidades, as categorias e 6 denúncias de exemplo.

- **Conta da prefeitura (só no computador):** `prefeitura@alocidadao.com` / `prefeitura123`
- **Voltar o banco ao início:** feche o servidor, apague `banco/alocidadao.db` e inicie de novo.

> Se você usou a 1ª versão do projeto, o banco antigo é atualizado sozinho. Para começar limpo, apague o `banco/alocidadao.db`.

---

## Colocar na internet (Render + Supabase)

O mesmo código usa **PostgreSQL** quando existe a variável `DATABASE_URL`, e **SQLite** quando ela não existe.

### 1. Subir o código no GitHub
1. Crie uma conta em https://github.com e um repositório novo (ex.: `alo-cidadao`).
2. Envie os arquivos desta pasta para ele. Não envie `node_modules/` nem `banco/alocidadao.db`.
   - Pelo site: **Add file → Upload files** e arraste o conteúdo da pasta.
   - Ou pelo terminal:
     ```
     git remote add origin https://github.com/SEU-USUARIO/alo-cidadao.git
     git push -u origin main
     ```

### 2. Criar o banco no Supabase (dados permanentes)
1. Em https://supabase.com, crie um projeto (região **South America (São Paulo)**). Guarde a senha do banco.
2. Clique em **Connect**, depois em **Session pooler**, e copie a *connection string* (começa com `postgresql://postgres.xxxx:...@aws-...pooler.supabase.com:5432/postgres`).
3. Troque `[YOUR-PASSWORD]` pela senha do banco.

> Use o **Session pooler**, não a "Direct connection": o Render não consegue acessar a conexão direta (ela só funciona por IPv6).

As tabelas são criadas sozinhas na primeira vez que o site sobe.

### 3. Publicar no Render
1. Crie uma conta em https://render.com (dá para entrar com o GitHub).
2. **New + → Blueprint**, escolha o repositório. O Render lê o arquivo `render.yaml`.
3. O Render pede dois valores: `DATABASE_URL` (a connection string do Supabase) e `ADMIN_SENHA` (a senha da conta da prefeitura). Cole os dois e clique em **Deploy Blueprint**.
4. Para mudar depois: serviço **alo-cidadao → Environment**. O login da prefeitura é `prefeitura@alocidadao.com`.
5. O endereço do site aparece no topo da página do serviço (ex.: `https://alo-cidadao.onrender.com`).
6. **Para atualizar o site** depois de enviar código novo ao GitHub: abra o serviço e clique em **Manual Deploy → Deploy latest commit**.

**Plano grátis do Render:** quando o site fica 15 minutos sem visitas, ele "dorme". A primeira visita depois disso demora uns 50 segundos. **Abram o site uns 5 minutos antes de apresentar.**

**Sem `DATABASE_URL`:** o site funciona com SQLite, mas os dados voltam ao início toda vez que o Render reinicia o servidor.

---

## Estrutura

```
alo-cidadao/
├── server.js            ← servidor: rotas, as 4 operações, permissões
├── autenticacao.js      ← senhas (hash) e sessão (cookie assinado)
├── banco/
│   ├── conexao.js           ← escolhe SQLite (computador) ou PostgreSQL (internet)
│   ├── schema.sqlite.sql    ← criação das 5 tabelas (SQLite)
│   ├── schema.postgres.sql  ← as mesmas tabelas (PostgreSQL)
│   ├── popular.js           ← dados iniciais
│   └── cidades.json         ← 417 cidades da Bahia
├── public/              ← o site (HTML, CSS, JS)
│   ├── index.html  denuncias.html  denuncia.html  nova-denuncia.html
│   ├── mapa.html  estatisticas.html  entrar.html  painel.html  contato.html
│   ├── app.js  (código comum)    style.css    logo.png
├── render.yaml          ← configuração da hospedagem
└── GUIA_DO_GRUPO.md     ← explicação completa + roteiro da apresentação
```

## API

| Operação | Rota | SQL |
|---|---|---|
| **ADICIONAR** | `POST /api/denuncias` | `INSERT INTO denuncias ...` |
| **BUSCAR** | `GET /api/denuncias?cidade_id=&categoria_id=&situacao=&busca=&minhas=` | `SELECT ... JOIN ... WHERE ...` |
| **BUSCAR uma** | `GET /api/denuncias/:id` (inclui o histórico) | `SELECT ... WHERE id = ?` |
| **ATUALIZAR** | `PUT /api/denuncias/:id` | `UPDATE denuncias SET ...` + `INSERT INTO historico` |
| **REMOVER** | `DELETE /api/denuncias/:id` | `DELETE FROM denuncias WHERE id = ?` |
| Situação (painel) | `PATCH /api/denuncias/:id/situacao` | `UPDATE` + `INSERT INTO historico` |
| Apoiar | `POST /api/denuncias/:id/apoio` | `UPDATE denuncias SET apoios = ...` |
| Conta | `POST /api/cadastro`, `POST /api/entrar`, `POST /api/sair`, `GET /api/eu` | `usuarios` |
| Listas | `GET /api/cidades`, `/api/categorias`, `/api/estatisticas`, `/api/saude` | `SELECT`, `COUNT ... GROUP BY` |
