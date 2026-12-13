# Alô Cidadão — o banco de dados, explicado

**Willian, Enzo e Arthur**

Este material é só sobre o **banco de dados**: onde os dados ficam, como o site se liga ao banco e o que acontece, linha por linha, quando alguém adiciona, busca, atualiza ou remove uma denúncia. Os exemplos são **reais**: foram gerados usando o site de verdade.

---

## 1. Primeiro: o projeto NÃO usa PHP

Muitos projetos de escola usam **PHP + MySQL**. O nosso usa **Node.js** no lugar do PHP. A ideia é exatamente a mesma, só muda a linguagem do servidor:

| Num projeto com PHP | No Alô Cidadão |
|---|---|
| Arquivos `.php` no servidor | `server.js` (JavaScript rodando no **Node.js**) |
| `mysqli_connect(...)` ou `new PDO(...)` | `abrirBanco()` em `banco/conexao.js` |
| `$stmt = $conn->prepare("... WHERE id = ?")` | `db.uma("... WHERE id = ?", [id])` |
| `$_POST['titulo']` | `dados.titulo` (lido do pedido em JSON) |
| MySQL | **SQLite** (no computador) e **PostgreSQL** (na internet) |
| XAMPP / phpMyAdmin para ver o banco | **DB Browser for SQLite** ou o painel do **Supabase** |

> **Se o professor perguntar "cadê o PHP?":** "A gente não usou PHP. O papel do PHP, que é receber o formulário e conversar com o banco, é feito pelo `server.js` em Node.js. É a mesma ideia: o navegador manda os dados, o servidor roda o SQL e devolve a resposta."

---

## 2. Onde os dados ficam guardados (fisicamente)

Existem **dois lugares**, um para cada forma de rodar o site:

| Como o site está rodando | Banco usado | Onde os dados ficam |
|---|---|---|
| No computador (`INICIAR.bat`, `http://localhost:3000`) | **SQLite** | No arquivo **`banco/alocidadao.db`**, dentro da pasta do projeto. Tudo num arquivo só. |
| Na internet (`https://alo-cidadao.onrender.com`) | **PostgreSQL** | Nos servidores do **Supabase**, em **São Paulo**, na nuvem. |

- **O arquivo `alocidadao.db` é o banco inteiro**: as 5 tabelas com todas as linhas. Se você copiar esse arquivo para outro computador, levou o banco junto. Se apagar, na próxima vez que ligar o servidor ele é **recriado** com os dados iniciais (as denúncias novas são perdidas).
- **Os dois bancos são separados.** Uma denúncia criada no site da internet vai para o Supabase e **não aparece** no computador, e vice-versa.
- **Quem decide qual usar** é o arquivo `banco/conexao.js`: se existir a configuração `DATABASE_URL` (só existe no Render, na internet), usa o PostgreSQL; senão, usa o arquivo SQLite.

> **Frase pronta:** "Quando eu adiciono uma denúncia no site, ela vira uma **linha nova na tabela `denuncias`**. No computador, essa tabela está dentro do arquivo `banco/alocidadao.db`. Na internet, está no PostgreSQL do Supabase."

---

## 3. Como o site se liga ao banco (a "ligação")

O navegador **nunca fala direto com o banco**. Sempre tem o servidor no meio:

```
 ┌─────────────┐   fetch (JSON)   ┌─────────────┐   SQL    ┌──────────────┐
 │  NAVEGADOR  │ ───────────────► │  server.js  │ ───────► │    BANCO     │
 │  (páginas)  │ ◄─────────────── │  (Node.js)  │ ◄─────── │ SQLite ou    │
 └─────────────┘   resposta JSON  └─────────────┘  linhas  │ PostgreSQL   │
   public/*.html                  usa banco/conexao.js     └──────────────┘
   public/app.js
```

**Os 3 arquivos da ligação:**

1. **`public/app.js`**: no navegador. A função `chamarApi` manda o pedido ao servidor com `fetch`. Ex.: `api.adicionarDenuncia(dados)` manda `POST /api/denuncias`.
2. **`server.js`**: no servidor. Recebe o pedido, confere login e dados e chama a função do CRUD, que tem o SQL.
3. **`banco/conexao.js`**: abre a conexão com o banco **uma vez**, quando o servidor liga, e oferece 3 funções para o `server.js` usar:

| Função | Usada para | Devolve |
|---|---|---|
| `db.todas(sql, valores)` | `SELECT` de várias linhas | uma lista de linhas |
| `db.uma(sql, valores)` | `SELECT` de uma linha / `INSERT ... RETURNING id` | uma linha (ou `null`) |
| `db.executar(sql, valores)` | `UPDATE` e `DELETE` | quantas linhas mudaram |

**Como a conexão é aberta (no `conexao.js`):**
```js
async function abrirBanco() {
  if (process.env.DATABASE_URL) return abrirPostgres(process.env.DATABASE_URL); // internet
  return abrirSQLite(".../banco/alocidadao.db");                               // computador
}
```
- **SQLite:** `new DatabaseSync("alocidadao.db")`. É do próprio Node, não precisa instalar nada.
- **PostgreSQL:** `new Pool({ connectionString: DATABASE_URL })`, da biblioteca **`pg`**. O "pool" deixa até 5 conexões abertas e reaproveita, em vez de abrir uma nova a cada pedido.
- **`DATABASE_URL`** é o "endereço com senha" do banco: `postgresql://usuario:senha@servidor:5432/postgres`. Fica configurado **no painel do Render**, nunca no código nem no GitHub.

**O que acontece quando o servidor liga** (`iniciar()`, no fim do `server.js`):
1. `abrirBanco()` → conecta;
2. roda o `schema.sqlite.sql` (ou `schema.postgres.sql`) → **cria as 5 tabelas se ainda não existirem** (`CREATE TABLE IF NOT EXISTS`);
3. `popularBanco()` (`banco/popular.js`) → se as tabelas estiverem vazias, coloca 417 cidades, 9 categorias, a conta da prefeitura e 6 denúncias de exemplo;
4. começa a aceitar pedidos na porta 3000.

---

## 4. As 5 tabelas, coluna por coluna

```
  cidades (417)        categorias (9)        usuarios
      │ 1                  │ 1                  │ 1
      │                    │                    │
      └──────── N ──── denuncias ──── N ────────┘
                          │ 1
                          │
                          N
                      historico
```

### `cidades`: as 417 cidades da Bahia
| Coluna | Tipo | O que é |
|---|---|---|
| `id` | inteiro, **chave primária** | número da cidade (criado sozinho) |
| `nome` | texto, único | "Jequié" |
| `latitude`, `longitude` | número decimal | posição do centro da cidade no mapa |

### `categorias`: os tipos de problema
| Coluna | Tipo | O que é |
|---|---|---|
| `id` | inteiro, chave primária | |
| `nome` | texto, único | "Iluminação pública" |
| `cor` | texto | cor da bolinha no mapa, ex.: `#F5B700` |

### `usuarios`: moradores e a prefeitura
| Coluna | Tipo | O que é |
|---|---|---|
| `id` | inteiro, chave primária | |
| `nome`, `email` | texto (e-mail único) | |
| `senha_hash` | texto | a senha **transformada** (hash). A senha de verdade nunca é guardada |
| `papel` | texto | `cidadao` ou `prefeitura` (o banco só aceita esses dois: `CHECK`) |
| `criado_em` | data/hora | |

### `denuncias`: a tabela principal (onde acontece o CRUD)
| Coluna | Tipo | O que é |
|---|---|---|
| `id` | inteiro, chave primária | número da denúncia |
| `titulo`, `descricao`, `endereco` | texto, obrigatórios | o que a pessoa escreveu |
| `nome_denunciante` | texto | nome de quem registrou |
| `cidade_id` | inteiro, **chave estrangeira → cidades.id** | em qual cidade |
| `categoria_id` | inteiro, **chave estrangeira → categorias.id** | qual tipo de problema |
| `usuario_id` | inteiro, **chave estrangeira → usuarios.id** | quem registrou (dono) |
| `situacao` | texto | `Aberta`, `Em andamento` ou `Solucionada` (só essas três: `CHECK`) |
| `apoios` | inteiro | quantos ▲ recebeu (começa em 1) |
| `latitude`, `longitude` | decimal | o ponto marcado no mapa (pode ficar vazio) |
| `foto` | texto | a foto **transformada em texto** (base64) ou vazio |
| `criada_em`, `atualizada_em` | data/hora | |

### `historico`: a linha do tempo de cada denúncia
| Coluna | Tipo | O que é |
|---|---|---|
| `id` | inteiro, chave primária | |
| `denuncia_id` | inteiro, **chave estrangeira → denuncias.id**, `ON DELETE CASCADE` | de qual denúncia |
| `usuario_id` | inteiro, chave estrangeira → usuarios.id | quem fez a mudança |
| `autor` | texto | nome de quem fez |
| `situacao` | texto | a situação naquele momento |
| `observacao` | texto | ex.: "Prefeitura avisada." |
| `criado_em` | data/hora | quando aconteceu |

**Palavras que o professor pode usar:**
- **Chave primária (PK):** a coluna que identifica cada linha sem repetir. Aqui é sempre o `id`, criado automaticamente (1, 2, 3…).
- **Chave estrangeira (FK):** uma coluna que guarda o `id` de **outra tabela**. Ex.: `denuncias.cidade_id = 213` quer dizer "a cidade 213", que é Jequié.
- **Relacionamento 1 para N:** uma cidade tem **várias** denúncias; cada denúncia tem **uma** cidade.
- **Normalização:** em vez de escrever "Jequié" em toda denúncia, guardamos só o número 213. O nome fica num lugar só (tabela `cidades`).
- **`ON DELETE CASCADE`:** apagou a denúncia, o banco apaga sozinho o histórico dela.
- **`CHECK`:** regra que o próprio banco confere (ex.: situação só pode ser uma das três).
- **Índice:** um "atalho" para buscar rápido. Criamos índices em `cidade_id`, `categoria_id` e `denuncia_id`.

---

## 5. Para onde vai cada coisa quando alguém ADICIONA uma denúncia

Exemplo real: o usuário **Willian** (id 2) registrou "Poste apagado na Rua A" em **Jequié**, categoria **Iluminação pública**, marcando o ponto no mapa.

**Passo 1. O navegador manda isto para o servidor** (`POST /api/denuncias`, em JSON):
```json
{ "titulo": "Poste apagado na Rua A",
  "descricao": "Poste sem luz há 2 semanas.",
  "endereco": "Rua A, 50 - Centro",
  "cidade_id": 213, "categoria_id": 2,
  "latitude": -13.857, "longitude": -40.083 }
```
Repare: a página manda o **número** da cidade (213) e da categoria (2), não o nome. É o `value` de cada opção do `<select>`.

**Passo 2. O servidor confere** (`validarDenuncia`): campos preenchidos, cidade 213 existe (`SELECT id FROM cidades WHERE id = 213`), categoria 2 existe. E confere quem está logado pelo cookie: usuário 2, Willian.

**Passo 3. O servidor roda este SQL** (função `adicionarDenuncia`):
```sql
INSERT INTO denuncias (titulo, descricao, endereco, nome_denunciante, usuario_id,
                       cidade_id, categoria_id, latitude, longitude, foto,
                       criada_em, atualizada_em)
VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
RETURNING id
```
Cada `?` é trocado pelo valor correspondente, na ordem. O banco cria o `id` sozinho e devolve (`RETURNING id`): **7**.

**Passo 4. Esta linha nova aparece na tabela `denuncias`:**

| id | titulo | nome_denunciante | cidade_id | categoria_id | usuario_id | situacao | apoios | latitude | longitude | foto | criada_em |
|---|---|---|---|---|---|---|---|---|---|---|---|
| **7** | Poste apagado na Rua A | Willian | **213** | **2** | **2** | Aberta | 1 | -13.857 | -40.083 | *(vazio)* | 2026-12-13 19:33:04 |

- `situacao` = "Aberta" e `apoios` = 1 **não foram enviados**: são o **valor padrão** (`DEFAULT`) da tabela.
- `foto` ficou vazia porque não mandamos foto. Se mandar, a página diminui a imagem e transforma em texto (base64, começa com `data:image/jpeg;base64,...`), e esse texto vai nessa coluna.

**Passo 5. Também entra uma linha no `historico`:**
```sql
INSERT INTO historico (denuncia_id, usuario_id, autor, situacao, observacao, criado_em)
VALUES (7, 2, 'Willian', 'Aberta', 'Denúncia registrada.', '2026-12-13 19:33:04')
```

**Passo 6. O servidor busca a denúncia de volta com JOIN** (para mandar os nomes, não só os números) e responde **201 Created**. A página então abre `denuncia.html?id=7`.

> **Resumo para falar:** "O formulário vira JSON, vai pelo `fetch` até o `server.js`. Ele valida e faz um `INSERT` na tabela `denuncias`, que cria a linha 7, e um `INSERT` no `historico`. A cidade e a categoria ficam guardadas como número, que são chaves estrangeiras."

---

## 6. BUSCAR: como os dados saem do banco

Quando a página **Denúncias** abre, ela pede `GET /api/denuncias`. Com filtros, por exemplo **cidade = Jequié** e o texto **"poste"**: `GET /api/denuncias?cidade_id=213&busca=poste`.

O servidor (`buscarDenuncias`) monta o SQL juntando só os filtros que vieram:
```sql
SELECT d.id, d.titulo, d.situacao, d.apoios, ...,
       ci.nome AS cidade, ca.nome AS categoria, ca.cor AS categoria_cor
  FROM denuncias d
  JOIN cidades    ci ON ci.id = d.cidade_id
  JOIN categorias ca ON ca.id = d.categoria_id
 WHERE d.cidade_id = ?
   AND (LOWER(d.titulo) LIKE ? OR LOWER(d.descricao) LIKE ? OR LOWER(d.endereco) LIKE ?)
 ORDER BY d.apoios DESC, d.id DESC
-- valores: [213, '%poste%', '%poste%', '%poste%']
```
- **`JOIN`** junta as tabelas: a denúncia tem `cidade_id = 213`, e o JOIN busca na tabela `cidades` o nome "Jequié". Por isso a tela mostra o nome.
- **`LIKE '%poste%'`** encontra "poste" em qualquer parte do texto. `LOWER` deixa tudo minúsculo para "Poste" e "poste" serem iguais.
- **`ORDER BY`**: mais apoiadas primeiro.
- A resposta vai para o navegador em **JSON**, e a página desenha um cartão para cada linha.

Dá para ver essa resposta no navegador: **https://alo-cidadao.onrender.com/api/denuncias**.

---

## 7. ATUALIZAR: o que muda no banco

O Willian (ou a prefeitura) editou a denúncia 7 e mudou a situação para **Em andamento**, com a observação "Prefeitura avisada.". O navegador manda `PUT /api/denuncias/7`.

O servidor primeiro confere a **permissão** (`podeEditar`): só o dono (`usuario_id = 2`) ou a prefeitura. Depois:
```sql
UPDATE denuncias
   SET titulo = ?, descricao = ?, endereco = ?, cidade_id = ?, categoria_id = ?,
       situacao = ?, atualizada_em = ?
 WHERE id = ?          -- 7
```
**Antes e depois na tabela `denuncias`:**

| | id | situacao | atualizada_em |
|---|---|---|---|
| antes | 7 | Aberta | 19:33:04 |
| depois | 7 | **Em andamento** | *(hora da mudança)* |

Como a situação mudou, entra **mais uma linha** no `historico`:

| id | denuncia_id | autor | situacao | observacao |
|---|---|---|---|---|
| 11 | 7 | Willian | Aberta | Denúncia registrada. |
| **12** | **7** | **Willian** | **Em andamento** | **Prefeitura avisada.** |

O `UPDATE` **substitui** os valores na mesma linha (a 7 continua sendo a 7). O histórico é que guarda o passado.

O **painel da prefeitura** usa `PATCH /api/denuncias/7/situacao`, que muda só a situação, mas no fim faz o mesmo `UPDATE` + `INSERT` no histórico.

---

## 8. REMOVER: o que sai do banco

Botão **Remover** → `DELETE /api/denuncias/7` → o servidor confere a permissão e roda:
```sql
DELETE FROM denuncias WHERE id = ?     -- 7
```
- A linha 7 **some** da tabela `denuncias`.
- As linhas 11 e 12 do `historico` **somem junto, sozinhas**, por causa do `ON DELETE CASCADE` na chave estrangeira `historico.denuncia_id`.
- Cidades, categorias e o usuário **não são apagados**: eles existem por conta própria.
- Não tem lixeira: apagou, apagou.

---

## 9. E o resto: o que vai e o que NÃO vai para o banco

| Coisa | Vai para onde |
|---|---|
| **Cadastro de usuário** | Linha nova em `usuarios`. A senha vira hash: `senha123` é guardada como `4b51ebe5...:a3d71cb4...` (o sal, dois pontos, o hash). Ninguém consegue voltar do hash para a senha. |
| **Login** | Não grava nada no banco. O servidor confere a senha e manda um **cookie** para o navegador (o "crachá" de quem está logado). |
| **Foto da denúncia** | Coluna `foto` da tabela `denuncias`, como texto base64. |
| **Ponto no mapa** | Colunas `latitude` e `longitude` da denúncia. |
| **Apoio (▲)** | `UPDATE denuncias SET apoios = apoios + 1`. Para não apoiar duas vezes, o **navegador** lembra (no `localStorage`), não o banco. |
| **Estatísticas** | Não guarda nada: são calculadas na hora com `COUNT(*)` e `GROUP BY`. |
| **Formulário de contato** | Não vai para lugar nenhum (é só demonstração). |

---

## 10. O `?` no SQL (pergunta certa do professor)

O servidor **nunca cola** o texto da pessoa dentro do SQL. Ele escreve `?` e manda o valor **separado**:
```js
db.uma("SELECT * FROM usuarios WHERE email = ?", [email]);   // ✅ seguro
// "SELECT * FROM usuarios WHERE email = '" + email + "'"     // ❌ perigoso
```
Se alguém digitar `' OR '1'='1` no e-mail, com o `?` o banco procura um e-mail com esse texto estranho e não acha nada. Do jeito perigoso, isso mudaria o comando: é o **SQL Injection**.

Detalhe: o SQLite usa `?`, e o PostgreSQL usa `$1, $2, $3`. O `conexao.js` tem uma função (`converter`) que troca cada `?` por `$1`, `$2`… automaticamente. Por isso o mesmo SQL do `server.js` funciona nos dois bancos.

---

## 11. Como MOSTRAR o banco para o professor

### Opção A: o banco do computador (arquivo SQLite)
1. Instalem o **DB Browser for SQLite** (grátis: https://sqlitebrowser.org).
2. Liguem o site com o `INICIAR.bat` e criem uma denúncia.
3. No DB Browser: **Abrir banco de dados** → escolham `banco/alocidadao.db` dentro da pasta do projeto.
4. Aba **"Navegar dados"** → escolham a tabela `denuncias`: a denúncia nova está lá, na última linha.
5. Aba **"Estrutura do banco"**: mostra as 5 tabelas e as colunas.
6. Aba **"Executar SQL"**: dá para rodar os comandos da seção 12 na frente do professor.

> Depois de mudar algo no site, cliquem em **atualizar** (F5) no DB Browser para ver a mudança.

### Opção B: o banco da internet (Supabase)
1. Entrem em https://supabase.com com a conta do projeto e abram o projeto **alo-cidadao**.
2. **Table Editor** → tabelas `denuncias`, `cidades`, `categorias`, `historico`.
3. Ou **SQL Editor** → colem um comando da seção 12 e cliquem em **Run**.
4. A tabela `usuarios` **não abre no Table Editor, de propósito**: o painel não tem permissão de ler a coluna das senhas. Para ver os usuários, usem no SQL Editor: `SELECT id, nome, email, papel FROM usuarios;`.

### Opção C: sem instalar nada
Abram no navegador **https://alo-cidadao.onrender.com/api/denuncias**: é o que o banco devolveu, em JSON.

---

## 12. Comandos SQL para treinar (e mostrar)

```sql
-- todas as denúncias, com o nome da cidade e da categoria
SELECT d.id, d.titulo, ci.nome AS cidade, ca.nome AS categoria, d.situacao
  FROM denuncias d
  JOIN cidades ci    ON ci.id = d.cidade_id
  JOIN categorias ca ON ca.id = d.categoria_id;

-- quantas denúncias por cidade
SELECT ci.nome, COUNT(*) AS total
  FROM denuncias d JOIN cidades ci ON ci.id = d.cidade_id
 GROUP BY ci.nome ORDER BY total DESC;

-- o histórico de uma denúncia
SELECT autor, situacao, observacao, criado_em FROM historico WHERE denuncia_id = 1;

-- só as abertas
SELECT titulo FROM denuncias WHERE situacao = 'Aberta';

-- buscar por texto
SELECT titulo FROM denuncias WHERE LOWER(titulo) LIKE '%buraco%';
```

---

## 13. Perguntas sobre o banco (com resposta)

1. **"Que banco vocês usaram?"** → SQLite no computador e PostgreSQL (no Supabase) na internet. Os dois são bancos relacionais, usam SQL e têm as mesmas 5 tabelas.
2. **"Por que dois?"** → SQLite roda sem instalar nada (é um arquivo), ótimo para testar. Na internet o servidor do Render não guarda arquivos para sempre, então usamos um banco na nuvem.
3. **"Como o site se conecta ao banco?"** → Seção 3. Navegador → `fetch` → `server.js` → `conexao.js` → banco. A conexão é aberta uma vez quando o servidor liga.
4. **"Onde fica a senha do banco?"** → Na variável `DATABASE_URL`, configurada no Render. Não está no código nem no GitHub (o `.env` está no `.gitignore`).
5. **"Quando adiciono uma denúncia, para onde ela vai?"** → Seção 5: vira uma linha nova na tabela `denuncias` (e uma no `historico`). No computador, no arquivo `alocidadao.db`; na internet, no Supabase.
6. **"Mostra essa denúncia no banco."** → Seção 11.
7. **"Quem cria as tabelas?"** → O próprio servidor, ao ligar, roda o `schema.sql` com `CREATE TABLE IF NOT EXISTS`.
8. **"De onde vieram as 417 cidades?"** → Do arquivo `banco/cidades.json`. O `popular.js` insere na primeira vez.
9. **"Qual a chave primária de denúncias? E as estrangeiras?"** → PK: `id`. FKs: `cidade_id`, `categoria_id`, `usuario_id`.
10. **"Por que a cidade é um número na denúncia?"** → Normalização: o nome fica só na tabela `cidades`; a denúncia guarda o `id`. O `JOIN` busca o nome na hora de mostrar.
11. **"O que é JOIN?"** → Juntar linhas de tabelas diferentes pela chave. Seção 6.
12. **"Se apagar a denúncia, o que acontece com o histórico?"** → É apagado junto (`ON DELETE CASCADE`).
13. **"E se tentar salvar uma situação que não existe?"** → O servidor recusa (400). E, mesmo que passasse, o `CHECK` do banco recusaria.
14. **"Como vocês guardam a senha?"** → Hash com scrypt e sal (coluna `senha_hash`). Seção 9.
15. **"Onde fica a foto?"** → Na coluna `foto`, como texto base64. *(Melhoria futura: guardar num serviço de arquivos e salvar só o link.)*
16. **"Como evitam SQL Injection?"** → Parâmetros `?`. Seção 10.
17. **"O que é UPDATE / DELETE sem WHERE?"** → Mudaria/apagaria **todas** as linhas. Por isso todos os nossos têm `WHERE id = ?`.
18. **"Como funciona a contagem das estatísticas?"** → `COUNT(*)` com `GROUP BY` (seção 12), calculado na hora.
19. **"Dá para ver o banco funcionando?"** → Sim: criar uma denúncia no site e mostrar a linha nova no DB Browser ou no Supabase.
20. **"E se o banco cair?"** → O site continua abrindo, mas não consegue listar nem salvar (aparece erro). Os dados não se perdem: ficam no banco e voltam quando ele volta.
