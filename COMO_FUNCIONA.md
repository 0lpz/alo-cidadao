# Alô Cidadão — como funciona (guia de estudo)

**Willian, Enzo e Arthur**

Este guia é para o dia em que o professor **abrir o site e o código** e fizer perguntas. Não é um seminário: ele vai perguntar *"como isso funciona?"*, *"onde está isso no código?"*, *"como o banco conecta no site?"*. Aqui está tudo o que vocês precisam saber para responder e para mostrar.

> **Banco de dados:** tem um material só sobre ele, com exemplos reais de onde cada dado vai: **BANCO_DE_DADOS.md** (ou o PDF "Banco de dados explicado").

> **Como estudar:** leiam as partes 1 a 4 juntos (é o essencial). Depois cada um aprofunda a sua área (parte 11), mas **todo mundo** precisa saber responder as perguntas da parte 10.

---

## 1. O projeto em 30 segundos

O **Alô Cidadão** é um site onde o morador da Bahia **registra problemas da cidade** (buraco, poste apagado, lixo, esgoto…), acompanha a situação e vê tudo num mapa. A **prefeitura** tem uma conta especial que muda a situação das denúncias (Aberta → Em andamento → Solucionada), e cada mudança fica guardada num **histórico**.

O trabalho pedia um **CRUD** com banco de dados. As 4 operações estão na tabela **denúncias**:

| Operação | Em português | No site | No HTTP | No SQL |
|---|---|---|---|---|
| **C**reate | Adicionar | Registrar denúncia | `POST /api/denuncias` | `INSERT` |
| **R**ead | Buscar | Lista com filtros, mapa, detalhe | `GET /api/denuncias` | `SELECT` |
| **U**pdate | Atualizar | Editar / mudar situação | `PUT` ou `PATCH /api/denuncias/5` | `UPDATE` |
| **D**elete | Remover | Botão "Remover" | `DELETE /api/denuncias/5` | `DELETE` |

> **Frase pronta:** "É um sistema de denúncias de problemas públicos. O site é o front-end, o `server.js` é o back-end em Node.js, e os dados ficam num banco SQL. As quatro operações do CRUD são feitas na tabela de denúncias."

---

## 2. As três partes do sistema

```
  NAVEGADOR (front-end)          SERVIDOR (back-end)            BANCO DE DADOS
  pasta public/                  server.js                       5 tabelas
  HTML + CSS + JavaScript   →    recebe o pedido,           →    SQLite (no computador)
  o que a pessoa vê              confere login e dados,          ou PostgreSQL/Supabase
                            ←    roda o SQL e devolve JSON  ←    (na internet)
```

1. **Front-end (pasta `public/`)**: as páginas. Elas **não acessam o banco direto**. Quando precisam de dados, pedem ao servidor com `fetch` (em JavaScript).
2. **Back-end (`server.js`)**: um programa em **Node.js** que fica ligado esperando pedidos. Ele faz duas coisas: entrega os arquivos do site (HTML, CSS, imagens) e responde à **API** (endereços que começam com `/api/`).
3. **Banco de dados**: onde as denúncias ficam guardadas de verdade. Quem conversa com ele é só o servidor, usando SQL.

> **Por que o navegador não fala direto com o banco?** Segurança. Se o banco ficasse aberto para o navegador, qualquer pessoa poderia apagar tudo. O servidor é o "porteiro": confere quem está logado, valida os dados e só então roda o SQL.

**Tecnologias:**
- **Front-end:** HTML, CSS e JavaScript puro (sem framework). O mapa usa a biblioteca **Leaflet** com o mapa do **OpenStreetMap**.
- **Back-end:** **Node.js**, usando só módulos que já vêm com ele (`node:http` para o servidor, `node:sqlite` para o SQLite, `node:crypto` para senhas). A única biblioteca instalada é a **`pg`**, que conecta no PostgreSQL.
- **Banco:** **SQLite** no computador e **PostgreSQL** (no **Supabase**) na internet. Os dois usam SQL.
- **Hospedagem:** código no **GitHub**, servidor no **Render**, banco no **Supabase**.

---

## 3. O caminho de uma denúncia (do clique até o banco e de volta)

Essa é a pergunta mais provável: *"o que acontece quando eu clico em Registrar?"*. Sigam os passos abrindo os arquivos:

1. **A pessoa preenche o formulário** em `public/nova-denuncia.html` e clica em **Registrar**.
2. O JavaScript da página junta os campos num objeto (título, descrição, endereço, cidade, categoria, posição no mapa, foto) e chama **`api.adicionarDenuncia(dados)`**.
3. Essa função está em **`public/app.js`**. Ela usa a função **`chamarApi`**, que faz um **`fetch`**: manda um pedido **`POST /api/denuncias`** com os dados em **JSON**.
4. O pedido chega no **`server.js`**, na função **`tratarApi`**. Ela olha o endereço (`/api/denuncias`) e o método (`POST`) e decide o que fazer.
5. O servidor confere se a pessoa **está logada** (`usuarioLogado`, que lê o cookie de sessão). Se não estiver, responde **401**. (A própria página já avisa antes: "entre ou crie uma conta".)
6. Confere se os **dados são válidos** (`validarDenuncia`): campos obrigatórios preenchidos, tamanho máximo, cidade e categoria que existem no banco. Se algo estiver errado, responde **400** com a mensagem de erro.
7. Chama **`adicionarDenuncia`**, que roda o SQL: `INSERT INTO denuncias (...) VALUES (?, ?, ...)`. Depois grava a primeira linha do **histórico** ("Denúncia registrada").
8. O SQL passa por **`banco/conexao.js`**, que entrega o comando para o banco certo (SQLite ou PostgreSQL).
9. O servidor busca a denúncia recém-criada e devolve em JSON com o código **201 (Created)**.
10. A página recebe a resposta e abre a página da denúncia nova (`denuncia.html?id=...`).

O mesmo caminho vale para **buscar**, **atualizar** e **remover**: página → `app.js` (`api.*`) → `fetch` → `server.js` (`tratarApi`) → função do CRUD → SQL → `conexao.js` → banco.

---

## 4. Como o banco conecta ao site

Tudo isso fica em **`banco/conexao.js`** (65 linhas). É a resposta para *"como o banco conecta?"*.

### 4.1 Qual banco é usado
A função **`abrirBanco()`** decide:
```js
if (process.env.DATABASE_URL) return abrirPostgres(process.env.DATABASE_URL);
return abrirSQLite(...banco/alocidadao.db);
```
- **Sem a variável `DATABASE_URL`** (no computador de vocês): usa **SQLite**, que é um banco dentro de **um arquivo só** (`banco/alocidadao.db`). Não precisa instalar nada; o Node já sabe abrir SQLite.
- **Com `DATABASE_URL`** (no Render, na internet): usa **PostgreSQL** hospedado no **Supabase**.

> **O que é `DATABASE_URL`?** Uma "variável de ambiente": um valor configurado fora do código, no painel do Render. Ela tem o endereço do banco, o usuário e a senha, no formato `postgresql://usuario:senha@servidor:5432/postgres`. **A senha não fica no código** (nem no GitHub), só nessa configuração.

### 4.2 Quando a conexão acontece
No `server.js`, a função **`iniciar()`** (no fim do arquivo) roda uma vez quando o servidor liga:
1. `db = await abrirBanco()` → abre a conexão;
2. o arquivo de estrutura (`schema.sqlite.sql` ou `schema.postgres.sql`) é executado: **cria as tabelas se ainda não existirem** (`CREATE TABLE IF NOT EXISTS`);
3. `popularBanco(db)` → se as tabelas estiverem vazias, coloca os dados iniciais;
4. `servidor.listen(3000)` → começa a aceitar pedidos.

A partir daí, a variável **`db`** fica aberta e todas as funções do servidor usam ela.

### 4.3 As três funções que o servidor usa
O `conexao.js` devolve sempre o **mesmo "kit"**, seja SQLite ou PostgreSQL:

| Função | Para que serve | Exemplo |
|---|---|---|
| `db.todas(sql, valores)` | `SELECT` que traz **várias linhas** | lista de denúncias |
| `db.uma(sql, valores)` | `SELECT` que traz **uma linha** (ou `null`) | uma denúncia pelo id |
| `db.executar(sql, valores)` | `INSERT`, `UPDATE`, `DELETE` | remover → `{ alteradas: 1 }` |

Por isso o `server.js` **não sabe qual banco está usando**. Isso se chama **camada de acesso a dados** (ou "adaptador").

### 4.4 Diferenças que o `conexao.js` esconde
- **Parâmetros:** no SQLite o lugar do valor é `?`; no PostgreSQL é `$1, $2...`. A função **`converter`** troca automaticamente cada `?` por `$1`, `$2`...
- **Biblioteca:** SQLite usa `DatabaseSync` (do próprio Node). PostgreSQL usa a biblioteca **`pg`** com um **`Pool`** (um conjunto de até 5 conexões reaproveitadas, para não abrir uma conexão nova a cada pedido).
- **Criptografia:** na internet a conexão com o banco usa **SSL** (criptografada).

### 4.5 O `?` e o SQL Injection
O servidor **nunca cola o texto do usuário dentro do SQL**. Ele escreve `WHERE id = ?` e manda o valor separado. O banco trata o valor como **dado**, nunca como comando. Isso impede **SQL Injection** (alguém digitar `'; DROP TABLE denuncias; --` num campo).

---

## 5. O banco de dados: 5 tabelas

A estrutura está em **`banco/schema.sqlite.sql`** (e a mesma em `schema.postgres.sql`).

| Tabela | Guarda | Colunas principais |
|---|---|---|
| **cidades** | as 417 cidades da Bahia | `id`, `nome`, `latitude`, `longitude` |
| **categorias** | os 9 tipos de problema | `id`, `nome`, `cor` |
| **usuarios** | moradores e a conta da prefeitura | `id`, `nome`, `email`, `senha_hash`, `papel` |
| **denuncias** | **a tabela principal (CRUD)** | `id`, `titulo`, `descricao`, `endereco`, `cidade_id`, `categoria_id`, `usuario_id`, `situacao`, `apoios`, `latitude`, `longitude`, `foto`, datas |
| **historico** | cada mudança de situação | `id`, `denuncia_id`, `autor`, `situacao`, `observacao`, `criado_em` |

**Relacionamentos (chaves estrangeiras):**
```
cidades 1 ──── N denuncias N ──── 1 categorias
                   │  N
usuarios 1 ────────┘
denuncias 1 ──── N historico
```
- `denuncias.cidade_id` aponta para `cidades.id` (uma cidade tem várias denúncias).
- `denuncias.categoria_id` aponta para `categorias.id`.
- `denuncias.usuario_id` aponta para `usuarios.id` (quem registrou).
- `historico.denuncia_id` aponta para `denuncias.id` com **`ON DELETE CASCADE`**: apagou a denúncia, o histórico dela é apagado junto, automaticamente.

**Regras que o próprio banco garante:**
- `PRIMARY KEY AUTOINCREMENT`: o `id` é criado sozinho (1, 2, 3...).
- `NOT NULL`: campo obrigatório. `UNIQUE`: não pode repetir (e-mail, nome da cidade).
- `CHECK (situacao IN ('Aberta','Em andamento','Solucionada'))`: só aceita essas três situações.
- `CHECK (papel IN ('cidadao','prefeitura'))`: só dois tipos de usuário.
- **Índices** em `cidade_id`, `categoria_id` e `denuncia_id` para as buscas ficarem rápidas.

**Por que separar cidades e categorias em tabelas?** É a **normalização**: o nome "Vitória da Conquista" é escrito uma vez só, na tabela de cidades, e a denúncia guarda só o número (`cidade_id`). Se o nome mudar, muda num lugar só, e não tem como digitar a cidade errada.

**Como a lista mostra o nome da cidade se a denúncia só tem o número?** Com **`JOIN`**. No `server.js`, a consulta `SELECT_DENUNCIAS` junta as três tabelas:
```sql
SELECT d.*, ci.nome AS cidade, ca.nome AS categoria, ca.cor AS categoria_cor
  FROM denuncias d
  JOIN cidades    ci ON ci.id = d.cidade_id
  JOIN categorias ca ON ca.id = d.categoria_id
```

---

## 6. Arquivo por arquivo

### Raiz do projeto

| Arquivo | O que faz |
|---|---|
| **`server.js`** | O **back-end**. Liga o servidor, entrega as páginas, tem a API e as 4 operações do CRUD. É o arquivo mais importante. |
| **`autenticacao.js`** | Tudo de **login**: transforma a senha em hash, confere a senha, cria e lê o cookie de sessão, limita tentativas de login. |
| **`package.json`** | A "ficha" do projeto Node: nome, versão, comando para iniciar (`npm start` → `node server.js`) e a dependência `pg`. |
| **`package-lock.json`** | Gerado automaticamente; trava as versões exatas das bibliotecas. Ninguém edita. |
| **`INICIAR.bat`** | Atalho do Windows: dois cliques → liga o servidor e abre o site no navegador. |
| **`render.yaml`** | Configuração da hospedagem no Render (comando de instalar, de iniciar, variáveis). |
| **`.gitignore`** | Lista o que **não** vai para o GitHub: `node_modules`, o arquivo do banco local e o `.env` (que tem senhas). |
| **`README.md`** | Explicação do projeto para quem abre o GitHub. |

### `server.js` por partes (do topo para baixo)

| Parte | O que é |
|---|---|
| `require(...)` no topo | Importa o servidor HTTP do Node, o acesso a arquivos e os nossos arquivos (`conexao`, `popular`, `autenticacao`). |
| `SELECT_DENUNCIAS` | A consulta base com `JOIN` (seção 5). |
| `podeEditar` | Regra de permissão: **só o autor da denúncia ou a prefeitura** podem editar/apagar. |
| `buscarDenuncias` | **BUSCAR**: monta o `WHERE` conforme os filtros (cidade, categoria, situação, texto, "minhas"). Para o texto usa `LIKE '%buraco%'`. Ordena por mais apoiadas ou mais recentes. |
| `adicionarDenuncia` | **ADICIONAR**: `INSERT` + primeira linha do histórico. |
| `atualizarDenuncia` | **ATUALIZAR**: `UPDATE`; se a situação mudou, grava no histórico. |
| `removerDenuncia` | **REMOVER**: `DELETE` (o histórico vai junto pelo `CASCADE`). |
| `alterarApoio` | Extra: botão ▲ (soma ou tira 1 apoio). |
| `estatisticas` | Extra: números do site com `COUNT` e `GROUP BY` (por cidade, por categoria, por situação). |
| `validarDenuncia` | Confere os dados antes de gravar. |
| `usuarioLogado`, `cadastrar`, `entrar` | Login e cadastro. |
| `servirArquivo` | Entrega os arquivos da pasta `public/` (e bloqueia quem tenta pegar arquivo fora dela). |
| `tratarApi` | O **"roteador"**: olha o endereço e o método e chama a função certa. Aqui ficam as respostas 200, 201, 400, 401, 403, 404. |
| `http.createServer(...)` | Cria o servidor: se o endereço começa com `/api/` vai para `tratarApi`, senão entrega um arquivo. |
| `iniciar()` | Abre o banco, cria tabelas, coloca dados iniciais e liga na porta 3000. |

### Pasta `banco/`

| Arquivo | O que faz |
|---|---|
| **`conexao.js`** | Abre o banco certo e oferece `todas`, `uma`, `executar` (seção 4). |
| **`schema.sqlite.sql`** | `CREATE TABLE` das 5 tabelas para o SQLite. |
| **`schema.postgres.sql`** | As mesmas tabelas para o PostgreSQL (muda só o tipo de algumas colunas: `SERIAL` no lugar de `AUTOINCREMENT`, `DOUBLE PRECISION` no lugar de `REAL`). |
| **`popular.js`** | Dados iniciais na **primeira vez**: 417 cidades, 9 categorias, a conta da prefeitura e 6 denúncias de exemplo. Se a tabela já tem dados, não faz nada. |
| **`cidades.json`** | Lista das 417 cidades da Bahia com latitude e longitude (usada pelo `popular.js`). |
| `alocidadao.db` | O arquivo do banco SQLite. **É criado sozinho** quando o servidor liga. Apagou? Na próxima vez ele é recriado com os dados iniciais. |

### Pasta `public/` (o que aparece no navegador)

| Arquivo | Página | Usa da API |
|---|---|---|
| **`app.js`** | **Não é página**: é o JavaScript que **todas** as páginas carregam. Tem o `chamarApi` / `api.*` (conversa com o servidor), o menu e o rodapé, quem está logado (`usuarioAtual`), os cartões de denúncia e os avisos. | todas |
| **`style.css`** | O visual de todas as páginas (cores do Enzo: azul-escuro e amarelo, versão para celular). | – |
| `index.html` | Início: números, categorias e últimas denúncias. | `buscarDenuncias`, `estatisticas` |
| `denuncias.html` | Lista com **filtros** e busca por texto. **(BUSCAR)** | `buscarDenuncias` |
| `nova-denuncia.html` | Formulário, mapa para marcar o local, botão "usar minha localização", foto. **(ADICIONAR)** | `adicionarDenuncia` |
| `denuncia.html` | Detalhe de uma denúncia com mapa e **histórico**; botões **Editar** e **Remover**. **(ATUALIZAR e REMOVER)** | `buscarDenuncia`, `atualizarDenuncia`, `removerDenuncia` |
| `mapa.html` | Mapa da Bahia com todas as denúncias (bolinhas coloridas por categoria). | `buscarDenuncias` |
| `estatisticas.html` | Gráficos de barras por cidade, categoria e situação. | `estatisticas` |
| `painel.html` | **Só a prefeitura**: lista para mudar a situação e escrever uma observação. | `mudarSituacao` |
| `entrar.html` | Entrar e criar conta. | `entrar`, `cadastrar` |
| `contato.html` | Formulário de contato **demonstrativo** (a mensagem não é salva). | – |
| `logo.png` | Logo do Enzo. | – |

**Detalhes que o professor pode perguntar:**
- **Foto:** a página reduz a imagem com um `canvas` e transforma em texto (**base64**). Esse texto é guardado na coluna `foto`. Limite: o servidor recusa pedidos acima de 6 MB.
- **Localização:** a pessoa clica no mapa (ou usa o GPS do navegador, `navigator.geolocation`) e a latitude/longitude vão junto com a denúncia.
- **Apoio (▲):** o navegador lembra em quais denúncias você já apoiou (`localStorage`), para não apoiar duas vezes no mesmo navegador.

---

## 7. Login e segurança (`autenticacao.js`)

1. **Senha nunca é guardada pura.** No cadastro, `gerarHashSenha` usa o algoritmo **scrypt** com um **sal** aleatório e guarda só o **hash** (uma "impressão digital" que não dá para desfazer). No login, `conferirSenha` calcula o hash de novo e compara.
2. **Sessão por cookie assinado.** Depois do login, o servidor manda um cookie `sessao` com o id do usuário e a validade (7 dias), **assinado com HMAC** (uma chave secreta que só o servidor conhece). Se alguém alterar o cookie, a assinatura não bate e o servidor ignora. O cookie é `HttpOnly` (o JavaScript da página não consegue ler).
3. **Permissões.** Ver: qualquer pessoa. Registrar: precisa estar logado. Editar/remover: só o autor ou a prefeitura (`podeEditar`). Painel: só a prefeitura (`papel = 'prefeitura'`).
4. **Contra chutar senha:** no máximo 10 tentativas de login a cada 15 minutos por IP (`podeTentarLogin`).
5. **Contra SQL Injection:** parâmetros `?` (seção 4.5).
6. **Contra CSRF** (outro site mandando pedidos em seu nome): pedidos que mudam dados precisam vir em JSON, senão o servidor responde 415.
7. **Contra XSS** (alguém escrever código na denúncia): o texto é mostrado com `escapeHtml`, então `<script>` aparece como texto e não roda.

---

## 8. Hospedagem (como o site está na internet)

```
GitHub (código)  →  Render (roda o server.js)  →  Supabase (banco PostgreSQL)
```
- **GitHub:** https://github.com/0lpz/alo-cidadao — onde o código fica guardado.
- **Render:** pega o código do GitHub, roda `npm install` e `node server.js`. O site: **https://alo-cidadao.onrender.com**. No plano grátis ele **"dorme"** depois de um tempo sem uso e leva uns **50 segundos** para acordar: abram uns minutos antes.
- **Supabase:** o banco PostgreSQL na nuvem (São Paulo). O Render se conecta nele pela `DATABASE_URL`.
- **Para atualizar o site** depois de mudar o código: enviar para o GitHub e, no Render, clicar em **Manual Deploy → Deploy latest commit**.

**Os dados do computador e da internet são diferentes:** o site da internet usa o banco do Supabase; o `INICIAR.bat` usa o arquivo SQLite do computador. Uma denúncia criada num não aparece no outro.

---

## 9. Abrir o site sem o link

**Dá para abrir só o `index.html` com dois cliques?** Abre, mas **fica vazio e quebrado**: as páginas pedem os dados ao servidor (`fetch('/api/...')`) e, aberto como arquivo, não existe servidor nem banco.

**O jeito certo, sem internet e sem link: `INICIAR.bat`.**
1. O computador precisa ter o **Node.js** instalado (https://nodejs.org, versão **LTS**, 22 ou mais nova). Só uma vez.
2. Descompactem o projeto e deem **dois cliques no `INICIAR.bat`**.
3. Ele liga o servidor e **abre o site sozinho** no navegador (`http://localhost:3000`). Não precisa instalar mais nada: o SQLite já vem no Node.
4. **Deixem a janela preta aberta** enquanto usam o site. Fechou a janela, o site desliga.
5. Conta da prefeitura no computador: `prefeitura@alocidadao.com` / `prefeitura123`.

> **Frase pronta:** "`localhost` quer dizer 'este computador'. O servidor está rodando aqui mesmo, na porta 3000, com o banco SQLite num arquivo dentro da pasta `banco`."

---

## 10. Perguntas que o professor pode fazer (com resposta)

**Sobre o sistema**

1. **"Explica o projeto."** → Seção 1 (frase pronta).
2. **"Qual a diferença entre front-end e back-end aqui?"** → Front-end é a pasta `public/` (HTML, CSS, JS que roda no navegador). Back-end é o `server.js` (Node.js), que roda no servidor, fala com o banco e devolve JSON.
3. **"O que é uma API? Onde está a de vocês?"** → É o conjunto de endereços que o front-end usa para pedir dados ao servidor. Está em `tratarApi`, no `server.js`. Exemplo: `GET /api/denuncias` devolve a lista em JSON. Dá para mostrar abrindo `https://alo-cidadao.onrender.com/api/denuncias` no navegador.
4. **"O que é JSON?"** → Um formato de texto para trocar dados: `{"titulo": "Buraco", "cidade": "Salvador"}`. O front manda e recebe JSON.
5. **"Por que Node.js?"** → É JavaScript também no servidor (a mesma linguagem do front-end) e já vem com servidor HTTP, SQLite e criptografia, então quase não precisamos instalar bibliotecas.
6. **"Vocês usaram algum framework?"** → Não. No servidor usamos o `http` do próprio Node (sem Express) e no front HTML/CSS/JS puro. A única biblioteca do servidor é a `pg` (para o PostgreSQL), e no mapa usamos a Leaflet.

**Sobre o banco**

7. **"Como o banco conecta no site?"** → Seção 4: o navegador não conecta no banco; quem conecta é o servidor, pelo `banco/conexao.js`. Sem `DATABASE_URL` abre o SQLite (arquivo), com `DATABASE_URL` abre o PostgreSQL do Supabase. O servidor usa `db.todas`, `db.uma` e `db.executar`.
8. **"Onde ficam os dados?"** → No computador: no arquivo `banco/alocidadao.db`. Na internet: no PostgreSQL do Supabase.
9. **"Quais tabelas e por quê?"** → Seção 5. 5 tabelas; cidades e categorias separadas por normalização; histórico separado porque uma denúncia tem várias mudanças (1 para N).
10. **"O que é chave primária e chave estrangeira? Mostra uma."** → Primária: o `id` de cada tabela, que identifica a linha. Estrangeira: `denuncias.cidade_id`, que aponta para `cidades.id`. Abrir `banco/schema.sqlite.sql`.
11. **"O que é JOIN? Onde vocês usam?"** → Junta tabelas pelo id. `SELECT_DENUNCIAS` no `server.js` junta denúncias com cidades e categorias para mostrar os nomes.
12. **"O que acontece com o histórico quando apaga a denúncia?"** → Apaga junto, pelo `ON DELETE CASCADE`.
13. **"Como as tabelas são criadas?"** → Quando o servidor liga, executa o arquivo `schema...sql` com `CREATE TABLE IF NOT EXISTS`. Na primeira vez cria; nas outras não faz nada. Depois o `popular.js` coloca os dados iniciais se as tabelas estiverem vazias.
14. **"Por que dois bancos (SQLite e PostgreSQL)?"** → SQLite é ótimo para rodar no computador sem instalar nada. Na internet o Render não guarda arquivos de forma permanente, então usamos um banco de verdade na nuvem (PostgreSQL). O `conexao.js` deixa o resto do código igual para os dois.
15. **"Mostra o SQL de cada operação do CRUD."** → No `server.js`: `INSERT` em `adicionarDenuncia`, `SELECT` em `buscarDenuncias`, `UPDATE` em `atualizarDenuncia`, `DELETE` em `removerDenuncia`.
16. **"Como funciona a busca por texto?"** → `LOWER(d.titulo) LIKE '%texto%'` (também na descrição e no endereço), com o texto em minúsculas para não diferenciar maiúscula e minúscula.
17. **"O que é SQL Injection e como vocês evitam?"** → Seção 4.5: parâmetros `?`.

**Sobre login e segurança**

18. **"Como é guardada a senha?"** → Hash scrypt com sal (seção 7). Mostrar a coluna `senha_hash` e a função `gerarHashSenha` em `autenticacao.js`.
19. **"Como o site sabe que eu estou logado?"** → Cookie de sessão assinado. A cada pedido, `usuarioLogado` lê o cookie (`lerSessao`), confere a assinatura e busca o usuário no banco.
20. **"Eu consigo apagar a denúncia de outra pessoa?"** → Não. O servidor responde 403 (`podeEditar`). Só o autor ou a prefeitura. E a regra fica **no servidor**, não só escondendo o botão na tela.
21. **"O que é a conta da prefeitura?"** → Um usuário com `papel = 'prefeitura'`, criado pelo `popular.js`. Ele pode mudar a situação de qualquer denúncia pelo painel.

**Sobre o código e o funcionamento**

22. **"O que acontece quando eu clico em Registrar?"** → Seção 3 (os 10 passos).
23. **"O que o `app.js` faz?"** → É o JavaScript comum a todas as páginas: monta menu e rodapé, sabe quem está logado e tem as funções `api.*` que chamam o servidor com `fetch`.
24. **"O que são esses números 200, 201, 400, 401, 403, 404?"** → Códigos de resposta HTTP: 200 ok, 201 criado, 400 dado inválido, 401 não está logado, 403 sem permissão, 404 não encontrado.
25. **"O que é GET, POST, PUT, PATCH, DELETE?"** → Métodos HTTP: GET busca, POST cria, PUT atualiza tudo, PATCH atualiza uma parte (só a situação), DELETE apaga.
26. **"Como o mapa funciona?"** → Biblioteca Leaflet com o mapa do OpenStreetMap. Cada denúncia tem latitude e longitude no banco; a página `mapa.html` busca as denúncias e coloca um marcador para cada uma.
27. **"E se o servidor cair?"** → O site para de funcionar (as páginas não conseguem os dados), mas os dados continuam salvos no banco. Ligou de novo, volta tudo.
28. **"O formulário de contato funciona?"** → É só demonstrativo: mostra o aviso mas não salva. *(Sejam honestos: o foco do trabalho é o CRUD de denúncias.)*
29. **"O que vocês melhorariam?"** → Recuperar senha por e-mail, notificar o morador quando a situação mudar, guardar fotos num serviço de arquivos em vez de no banco, mais de uma prefeitura (uma por cidade).

**Se não souber:** *"Boa pergunta. Isso a gente não implementou, mas seria feito assim…"* ou *"Deixa eu te mostrar no código"* e abrir o arquivo certo (a seção 6 diz onde está cada coisa).

---

## 11. Quem aprofunda o quê

Todos precisam saber as seções 1 a 4 e a 10. Além disso:

| Quem | Aprofunda | Arquivos para conhecer bem |
|---|---|---|
| **Willian** | Banco de dados e conexão | `banco/conexao.js`, `banco/schema.sqlite.sql`, `banco/popular.js`, o SQL das funções do CRUD no `server.js` |
| **Enzo** | Páginas e visual (front-end) | `public/app.js`, `public/nova-denuncia.html`, `public/denuncia.html`, `public/mapa.html`, `public/style.css` |
| **Arthur** | Servidor, login, segurança e hospedagem | `server.js` (`tratarApi`, `validarDenuncia`, `podeEditar`), `autenticacao.js`, `render.yaml` |

---

## 12. O que mostrar (roteiro rápido)

**No site** (https://alo-cidadao.onrender.com, ou `INICIAR.bat`):
1. **Início** e **Mapa**: as denúncias de exemplo.
2. **Criar conta** e **Registrar denúncia** com local no mapa → **ADICIONAR**.
3. **Denúncias**: filtrar por cidade e buscar uma palavra → **BUSCAR**.
4. Abrir a denúncia → **Editar** → **ATUALIZAR**.
5. Entrar como prefeitura → **Painel** → mudar para "Em andamento" com observação → ver o **histórico**.
6. **Remover** a denúncia de teste → **REMOVER**.

**No código** (nessa ordem):
1. `public/app.js` → `chamarApi` e `api` (como a página pede ao servidor).
2. `server.js` → `tratarApi` (as rotas) e as 4 funções do CRUD com o SQL.
3. `banco/conexao.js` → como o banco é aberto (`DATABASE_URL`).
4. `banco/schema.sqlite.sql` → as 5 tabelas e as chaves.
5. `autenticacao.js` → hash da senha e sessão.

> **Dica:** para abrir o código, usem o **VS Code** (abrir a pasta do projeto) ou mostrem pelo **GitHub**. No VS Code, `Ctrl + F` acha uma função pelo nome (ex.: `adicionarDenuncia`).

---

## 13. Glossário rápido

- **CRUD:** Create, Read, Update, Delete (adicionar, buscar, atualizar, remover).
- **Front-end / back-end:** o que roda no navegador / o que roda no servidor.
- **API:** endereços que o front usa para pedir e enviar dados ao servidor.
- **JSON:** formato de texto para trocar dados.
- **`fetch`:** função do JavaScript do navegador que faz um pedido ao servidor.
- **HTTP / métodos:** o "idioma" entre navegador e servidor (GET, POST, PUT, PATCH, DELETE).
- **SQL:** a linguagem do banco (`SELECT`, `INSERT`, `UPDATE`, `DELETE`).
- **SQLite:** banco que fica num arquivo só. **PostgreSQL:** banco "servidor", usado na internet. **Supabase:** serviço que hospeda o PostgreSQL.
- **Chave primária / estrangeira:** o id da linha / um id que aponta para outra tabela.
- **JOIN:** juntar tabelas. **Normalização:** não repetir dados, separar em tabelas.
- **Hash:** "impressão digital" da senha, que não dá para desfazer. **Sal:** valor aleatório misturado à senha antes do hash.
- **Cookie de sessão:** o "crachá" que o navegador mostra a cada pedido para provar que está logado.
- **Variável de ambiente:** configuração fora do código (ex.: `DATABASE_URL`).
- **localhost:3000:** o servidor rodando no próprio computador, na porta 3000.
- **Deploy:** publicar uma versão nova do site.
