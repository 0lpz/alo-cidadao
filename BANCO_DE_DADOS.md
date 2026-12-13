# Alô Cidadão — o banco de dados, explicado

**Willian, Enzo e Arthur**

Este material é só sobre o **banco de dados**: onde os dados ficam, como o PHP se liga ao banco e o que acontece, linha por linha, quando alguém adiciona, busca, atualiza ou remove uma denúncia. Os exemplos são **reais**: foram gerados usando o site de verdade, com PHP e MySQL.

---

## 1. PHP + MySQL: quem faz o quê

| Peça | O que é | No Alô Cidadão |
|---|---|---|
| **Apache** | o servidor web: recebe o pedido do navegador e roda o arquivo `.php` | vem no XAMPP |
| **PHP** | a linguagem do back-end: recebe os dados, confere e roda o SQL | pasta `api/` |
| **PDO** | a parte do PHP que conecta no banco | `banco/conexao.php` |
| **MySQL** | o banco de dados, onde as tabelas ficam | vem no XAMPP (banco `alo_cidadao`) |
| **phpMyAdmin** | página para ver e mexer no MySQL pelo navegador | http://localhost/phpmyadmin |

> **Frase pronta:** "O navegador manda os dados para um arquivo PHP. O PHP confere, conecta no MySQL com o PDO e roda o SQL. A resposta volta em JSON e a página mostra."

---

## 2. Onde os dados ficam guardados (fisicamente)

Existem **dois lugares**, um para cada forma de rodar o site:

| Como o site está rodando | Banco usado | Onde os dados ficam |
|---|---|---|
| No computador (XAMPP, `http://localhost/alo-cidadao`) | **MySQL** | No MySQL do XAMPP, banco **`alo_cidadao`**. Os arquivos físicos ficam em `C:\xampp\mysql\data\alo_cidadao\`. Dá para ver tudo no **phpMyAdmin**. |
| Na internet (`https://alo-cidadao.onrender.com`) | **PostgreSQL** | Nos servidores do **Supabase**, em **São Paulo**, na nuvem. |

- **Os dois bancos são separados.** Uma denúncia criada no site da internet vai para o Supabase e **não aparece** no computador, e vice-versa.
- **Quem decide qual usar** é o `banco/conexao.php`: se existir a configuração `DATABASE_URL` (só existe no Render, na internet), usa o PostgreSQL; senão, usa o MySQL do XAMPP.
- **Por que PostgreSQL na internet?** O serviço gratuito que usamos para guardar o banco na nuvem (Supabase) é PostgreSQL. O PDO conecta nos dois do mesmo jeito e o SQL é o mesmo, então o resto do código não muda.

> **Frase pronta:** "Quando eu adiciono uma denúncia no site, ela vira uma **linha nova na tabela `denuncias`** do banco `alo_cidadao`, no MySQL. Dá para ver no phpMyAdmin."

---

## 3. Como o PHP se liga ao banco (a "ligação")

O navegador **nunca fala direto com o banco**. Sempre tem o PHP no meio:

```
 ┌─────────────┐  fetch (JSON)  ┌──────────────────┐  SQL (PDO)  ┌──────────────┐
 │  NAVEGADOR  │ ─────────────► │   arquivo PHP    │ ──────────► │    BANCO     │
 │  (páginas)  │ ◄───────────── │  api/denuncias   │ ◄────────── │ MySQL (XAMPP)│
 └─────────────┘ resposta JSON  │  .php            │   linhas    │ ou PostgreSQL│
  *.html, app.js                └──────────────────┘             └──────────────┘
                                 usa banco/conexao.php
```

**Os 4 arquivos da ligação:**

1. **`app.js`**: no navegador. A função `chamarApi` manda o pedido ao PHP com `fetch`. Ex.: `api.adicionarDenuncia(dados)` manda `POST api/denuncias.php`.
2. **`api/denuncias.php`**: recebe o pedido, vê o método (GET, POST, PUT, DELETE), confere login e dados.
3. **`api/_crud.php`**: as funções do CRUD, com o **SQL**.
4. **`banco/conexao.php`**: a conexão com o banco (PDO) e as funções que rodam o SQL:

| Função | Usada para | Devolve |
|---|---|---|
| `todas($sql, $valores)` | `SELECT` de várias linhas | uma lista de linhas |
| `uma($sql, $valores)` | `SELECT` de uma linha | uma linha (ou `null`) |
| `executar($sql, $valores)` | `UPDATE` e `DELETE` | quantas linhas mudaram |
| `inserir($sql, $valores)` | `INSERT` | o `id` da linha nova |

**Como a conexão é aberta (no `conexao.php`):**
```php
// No XAMPP: servidor localhost, porta 3306, usuário root, sem senha
$pdo = new PDO('mysql:host=localhost;port=3306;charset=utf8mb4', 'root', '', $opcoes);
$pdo->exec('CREATE DATABASE IF NOT EXISTS `alo_cidadao` ...');   // cria o banco na 1ª vez
$pdo->exec('USE `alo_cidadao`');
```
- **`new PDO(endereço, usuário, senha)`** abre a conexão. O "endereço" (DSN) diz o tipo do banco (`mysql:`), o servidor e a porta.
- **`charset=utf8mb4`** para os acentos (ç, ã, é) chegarem certos.
- **`PDO::ERRMODE_EXCEPTION`** (nas `$opcoes`): se o SQL der erro, o PHP para e avisa, em vez de seguir com dado errado.
- **Na internet**, o `DATABASE_URL` tem o "endereço com senha" do PostgreSQL (`postgresql://usuario:senha@servidor:5432/postgres`), e o PDO abre com `pgsql:` no lugar de `mysql:`. Essa senha fica **no painel do Render**, nunca no código nem no GitHub.

**Quando a conexão acontece:** a cada pedido. O PHP roda o arquivo do começo ao fim: abre a conexão na primeira consulta, usa para todas as consultas daquele pedido (a variável `static $pdo` guarda) e fecha sozinho no fim.

**Na primeira vez que o site abre** (`prepararBanco`, no `conexao.php`):
1. tenta `SELECT 1 FROM cidades` → deu erro, então as tabelas não existem;
2. roda o `banco/schema.mysql.sql` → **cria as 5 tabelas** (`CREATE TABLE`);
3. `popularBanco()` (`banco/popular.php`) → coloca 417 cidades, 9 categorias, a conta da prefeitura e 20 denúncias de exemplo.

Da segunda vez em diante, o `SELECT 1 FROM cidades` funciona e ele pula essa parte.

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
| Coluna | Tipo (MySQL) | O que é |
|---|---|---|
| `id` | `INT AUTO_INCREMENT`, **chave primária** | número da cidade (criado sozinho) |
| `nome` | `VARCHAR(100)`, único | "Jequié" |
| `latitude`, `longitude` | `DOUBLE` | posição do centro da cidade no mapa |

### `categorias`: os tipos de problema
| Coluna | Tipo | O que é |
|---|---|---|
| `id` | `INT AUTO_INCREMENT`, chave primária | |
| `nome` | `VARCHAR(60)`, único | "Iluminação pública" |
| `cor` | `VARCHAR(7)` | cor da bolinha no mapa, ex.: `#F5B700` |

### `usuarios`: moradores e a prefeitura
| Coluna | Tipo | O que é |
|---|---|---|
| `id` | `INT AUTO_INCREMENT`, chave primária | |
| `nome`, `email` | `VARCHAR` (e-mail único) | |
| `senha_hash` | `VARCHAR(255)` | a senha **transformada** (hash). A senha de verdade nunca é guardada |
| `papel` | `VARCHAR(20)` | `cidadao` ou `prefeitura` (o banco só aceita esses dois: `CHECK`) |
| `criado_em` | `DATETIME` | |

### `denuncias`: a tabela principal (onde acontece o CRUD)
| Coluna | Tipo | O que é |
|---|---|---|
| `id` | `INT AUTO_INCREMENT`, chave primária | número da denúncia |
| `titulo`, `endereco` | `VARCHAR`, obrigatórios | o que a pessoa escreveu |
| `descricao` | `TEXT`, obrigatório | texto longo |
| `nome_denunciante` | `VARCHAR(100)` | nome de quem registrou |
| `cidade_id` | `INT`, **chave estrangeira → cidades.id** | em qual cidade |
| `categoria_id` | `INT`, **chave estrangeira → categorias.id** | qual tipo de problema |
| `usuario_id` | `INT`, **chave estrangeira → usuarios.id** | quem registrou (dono) |
| `situacao` | `VARCHAR(20)`, padrão `'Aberta'` | `Aberta`, `Em andamento` ou `Solucionada` (só essas três: `CHECK`) |
| `apoios` | `INT`, padrão `1` | quantos ▲ recebeu |
| `latitude`, `longitude` | `DOUBLE` | o ponto marcado no mapa (pode ficar vazio) |
| `foto` | `MEDIUMTEXT` | a foto **transformada em texto** (base64) ou vazio |
| `criada_em`, `atualizada_em` | `DATETIME` | |

### `historico`: a linha do tempo de cada denúncia
| Coluna | Tipo | O que é |
|---|---|---|
| `id` | `INT AUTO_INCREMENT`, chave primária | |
| `denuncia_id` | `INT`, **chave estrangeira → denuncias.id**, `ON DELETE CASCADE` | de qual denúncia |
| `usuario_id` | `INT`, chave estrangeira → usuarios.id | quem fez a mudança |
| `autor` | `VARCHAR(100)` | nome de quem fez |
| `situacao` | `VARCHAR(20)` | a situação naquele momento |
| `observacao` | `VARCHAR(500)` | ex.: "Prefeitura avisada." |
| `criado_em` | `DATETIME` | quando aconteceu |

**Palavras que o professor pode usar:**
- **Chave primária (PK):** a coluna que identifica cada linha sem repetir. Aqui é sempre o `id`, criado automaticamente (`AUTO_INCREMENT`: 1, 2, 3…).
- **Chave estrangeira (FK):** uma coluna que guarda o `id` de **outra tabela**. Ex.: `denuncias.cidade_id = 213` quer dizer "a cidade 213", que é Jequié.
- **Relacionamento 1 para N:** uma cidade tem **várias** denúncias; cada denúncia tem **uma** cidade.
- **Normalização:** em vez de escrever "Jequié" em toda denúncia, guardamos só o número 213. O nome fica num lugar só (tabela `cidades`).
- **`ON DELETE CASCADE`:** apagou a denúncia, o banco apaga sozinho o histórico dela.
- **`CHECK`:** regra que o próprio banco confere (ex.: situação só pode ser uma das três).
- **`DEFAULT`:** valor padrão quando o PHP não manda (ex.: `situacao` começa como `Aberta`).
- **`InnoDB`:** o tipo de tabela do MySQL que aceita chaves estrangeiras. **`utf8mb4`:** aceita acentos e emojis.
- **Índice:** um "atalho" para buscar rápido. No MySQL, cada chave estrangeira já ganha um índice automático.

---

## 5. Para onde vai cada coisa quando alguém ADICIONA uma denúncia

Exemplo real: o usuário **Willian** (id 2) registrou "Poste apagado na Rua A" em **Jequié**, categoria **Iluminação pública**, marcando o ponto no mapa.

**Passo 1. O navegador manda isto para o PHP** (`POST api/denuncias.php`, em JSON):
```json
{ "titulo": "Poste apagado na Rua A",
  "descricao": "Poste sem luz há 2 semanas.",
  "endereco": "Rua A, 50 - Centro",
  "cidade_id": 213, "categoria_id": 2,
  "latitude": -13.857, "longitude": -40.083 }
```
Repare: a página manda o **número** da cidade (213) e da categoria (2), não o nome. É o `value` de cada opção do `<select>`.

**Passo 2. O PHP lê e confere.** O `api/denuncias.php` lê o JSON (`lerCorpo()` → `json_decode`), vê quem está logado (`$_SESSION['usuario_id']` = 2, Willian) e chama `validarDenuncia`: campos preenchidos, cidade 213 existe (`SELECT id FROM cidades WHERE id = ?`), categoria 2 existe.

**Passo 3. O PHP roda este SQL** (função `adicionarDenuncia`, em `api/_crud.php`):
```php
$id = inserir('INSERT INTO denuncias (titulo, descricao, endereco, nome_denunciante, usuario_id,
                                      cidade_id, categoria_id, latitude, longitude, foto,
                                      criada_em, atualizada_em)
               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
    [$dados['titulo'], $dados['descricao'], ..., $momento, $momento]);
```
Cada `?` é trocado pelo valor correspondente, na ordem. O MySQL cria o `id` sozinho (`AUTO_INCREMENT`) e o PHP pega com `lastInsertId()`: **21** (já existiam as 20 denúncias de exemplo).

**Passo 4. Esta linha nova aparece na tabela `denuncias`** (no phpMyAdmin: `alo_cidadao` → `denuncias` → Visualizar):

| id | titulo | nome_denunciante | cidade_id | categoria_id | usuario_id | situacao | apoios | latitude | longitude | foto | criada_em |
|---|---|---|---|---|---|---|---|---|---|---|---|
| **21** | Poste apagado na Rua A | Willian | **213** | **2** | **2** | Aberta | 1 | -13.857 | -40.083 | *NULL* | 2026-12-13 20:42:47 |

- `situacao` = "Aberta" e `apoios` = 1 **não foram enviados**: são o **valor padrão** (`DEFAULT`) da tabela.
- `foto` ficou `NULL` porque não mandamos foto. Se mandar, a página diminui a imagem e transforma em texto (base64, começa com `data:image/jpeg;base64,...`), e esse texto vai nessa coluna.

**Passo 5. Também entra uma linha no `historico`** (função `registrarHistorico`):
```sql
INSERT INTO historico (denuncia_id, usuario_id, autor, situacao, observacao, criado_em)
VALUES (21, 2, 'Willian', 'Aberta', 'Denúncia registrada.', '2026-12-13 20:42:47')
```

**Passo 6. O PHP busca a denúncia de volta com JOIN** (para mandar os nomes, não só os números) e responde **201 Created** com `echo json_encode(...)`. A página então abre `denuncia.html?id=21`.

> **Resumo para falar:** "O formulário vira JSON, vai pelo `fetch` até o `api/denuncias.php`. O PHP valida e faz um `INSERT` na tabela `denuncias`, que cria a linha 21, e um `INSERT` no `historico`. A cidade e a categoria ficam guardadas como número, que são chaves estrangeiras."

---

## 6. BUSCAR: como os dados saem do banco

Quando a página **Denúncias** abre, ela pede `GET api/denuncias.php`. Com filtros, por exemplo **cidade = Jequié** e o texto **"poste"**: `GET api/denuncias.php?cidade_id=213&busca=poste`. O PHP lê os filtros em **`$_GET`**.

A função `buscarDenuncias` monta o SQL juntando só os filtros que vieram:
```php
if (!empty($filtros['cidade_id'])) { $condicoes[] = 'd.cidade_id = ?'; $valores[] = (int) $filtros['cidade_id']; }
if (!empty($filtros['busca']))     { $condicoes[] = '(LOWER(d.titulo) LIKE ? OR ...)'; ... }
```
O SQL que vai para o banco fica assim:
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
- O PHP devolve a lista em **JSON** (`json_encode`), e a página desenha um cartão para cada linha.

Dá para ver essa resposta no navegador: **http://localhost/alo-cidadao/api/denuncias.php** (ou https://alo-cidadao.onrender.com/api/denuncias.php).

---

## 7. ATUALIZAR: o que muda no banco

O Willian (ou a prefeitura) editou a denúncia 21 e mudou a situação para **Em andamento**, com a observação "Prefeitura avisada.". O navegador manda `PUT api/denuncias.php?id=21`.

O PHP primeiro confere a **permissão** (`podeEditar`): só o dono (`usuario_id = 2`) ou a prefeitura. Senão responde **403**. Depois (função `atualizarDenuncia`):
```sql
UPDATE denuncias
   SET titulo = ?, descricao = ?, endereco = ?, cidade_id = ?, categoria_id = ?,
       situacao = ?, atualizada_em = ?
 WHERE id = ?          -- 21
```
**Antes e depois na tabela `denuncias`:**

| | id | situacao | atualizada_em |
|---|---|---|---|
| antes | 21 | Aberta | 20:42:47 |
| depois | 21 | **Em andamento** | *(hora da mudança)* |

Como a situação mudou, entra **mais uma linha** no `historico`:

| id | denuncia_id | usuario_id | autor | situacao | observacao |
|---|---|---|---|---|---|
| 32 | 21 | 2 | Willian | Aberta | Denúncia registrada. |
| **33** | **21** | **2** | **Willian** | **Em andamento** | **Prefeitura avisada.** |

O `UPDATE` **substitui** os valores na mesma linha (a 21 continua sendo a 21). O histórico é que guarda o passado.

O **painel da prefeitura** usa `PATCH api/situacao.php?id=21`, que muda só a situação, mas no fim chama a mesma `atualizarDenuncia`: `UPDATE` + `INSERT` no histórico.

---

## 8. REMOVER: o que sai do banco

Botão **Remover** → `DELETE api/denuncias.php?id=21` → o PHP confere a permissão e roda (função `removerDenuncia`):
```sql
DELETE FROM denuncias WHERE id = ?     -- 21
```
- A linha 21 **some** da tabela `denuncias`.
- As linhas 32 e 33 do `historico` **somem junto, sozinhas**, por causa do `ON DELETE CASCADE` na chave estrangeira `historico.denuncia_id`.
- Cidades, categorias e o usuário **não são apagados**: eles existem por conta própria.
- Não tem lixeira: apagou, apagou.

---

## 9. E o resto: o que vai e o que NÃO vai para o banco

| Coisa | Vai para onde |
|---|---|
| **Cadastro de usuário** | Linha nova em `usuarios` (`api/cadastro.php`). A senha vira hash com `password_hash`: `senha123` é guardada como `$2y$10$30PtdV7CY3fs...` (60 letras). `$2y$` quer dizer **bcrypt**, `10` é o "custo" e o resto é o sal + o hash. Ninguém consegue voltar do hash para a senha. |
| **Login** | Não grava nada no banco. O `api/entrar.php` confere a senha com `password_verify` e guarda o id em **`$_SESSION`** (a sessão fica no servidor; o navegador recebe só um cookie com o número da sessão). |
| **Foto da denúncia** | Coluna `foto` da tabela `denuncias`, como texto base64. |
| **Ponto no mapa** | Colunas `latitude` e `longitude` da denúncia. |
| **Apoio (▲)** | `UPDATE denuncias SET apoios = apoios + 1` (`api/apoio.php`). Para não apoiar duas vezes, o **navegador** lembra (no `localStorage`), não o banco. |
| **Estatísticas** | Não guarda nada: são calculadas na hora com `COUNT(*)` e `GROUP BY` (`api/estatisticas.php`). |
| **Formulário de contato** | Não vai para lugar nenhum (é só demonstração). |

---

## 10. O `?` no SQL (pergunta certa do professor)

O PHP **nunca cola** o texto da pessoa dentro do SQL. Ele escreve `?`, **prepara** o comando e manda o valor **separado**. Isso se chama **prepared statement**:
```php
$consulta = $pdo->prepare("SELECT * FROM usuarios WHERE email = ?");   // ✅ seguro
$consulta->execute([$email]);

// $pdo->query("SELECT * FROM usuarios WHERE email = '" . $email . "'"); // ❌ perigoso
```
Se alguém digitar `' OR '1'='1` no e-mail, com o `?` o banco procura um e-mail com esse texto estranho e não acha nada. Do jeito perigoso, isso mudaria o comando: é o **SQL Injection**.

No nosso código, as funções `todas`, `uma`, `executar` e `inserir` (do `conexao.php`) **sempre** usam `prepare` + `execute`. Então todo SQL do projeto é protegido.

---

## 11. Como MOSTRAR o banco para o professor

### Opção A: phpMyAdmin (o banco do computador)
1. No **XAMPP Control Panel**, **Start** no Apache e no MySQL.
2. Abram o site (`http://localhost/alo-cidadao`) e criem uma denúncia.
3. Abram **http://localhost/phpmyadmin** → no lado esquerdo, cliquem em **`alo_cidadao`**.
4. Cliquem na tabela **`denuncias`** → aba **Visualizar**: a denúncia nova está lá, na última linha.
5. Aba **Estrutura**: mostra as colunas, os tipos, a chave primária (ícone de chave) e os índices.
6. Banco `alo_cidadao` → aba **Designer**: desenha as 5 tabelas com as linhas das chaves estrangeiras (ótimo para mostrar os relacionamentos).
7. Aba **SQL**: dá para rodar os comandos da seção 12 na frente do professor.

> Depois de mudar algo no site, cliquem de novo na tabela no phpMyAdmin para ver a mudança.

### Opção B: o banco da internet (Supabase)
1. Entrem em https://supabase.com com a conta do projeto e abram o projeto **alo-cidadao**.
2. **Table Editor** → tabelas `denuncias`, `cidades`, `categorias`, `historico`.
3. Ou **SQL Editor** → colem um comando da seção 12 e cliquem em **Run**.
4. A tabela `usuarios` **não abre no Table Editor, de propósito**: o painel não tem permissão de ler a coluna das senhas. Para ver os usuários, usem no SQL Editor: `SELECT id, nome, email, papel FROM usuarios;`.

### Opção C: sem nada além do navegador
Abram **http://localhost/alo-cidadao/api/denuncias.php**: é o que o banco devolveu, em JSON. E **api/saude.php** mostra se o PHP conectou no banco (`"banco": "MySQL"`).

---

## 12. Comandos SQL para treinar (e mostrar no phpMyAdmin)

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

-- os usuários (repare que a senha é só o hash)
SELECT id, nome, email, papel, senha_hash FROM usuarios;
```

---

## 13. Perguntas sobre o banco (com resposta)

1. **"Que banco vocês usaram?"** → MySQL, no XAMPP. Na internet, PostgreSQL no Supabase. Os dois são bancos relacionais, usam SQL e têm as mesmas 5 tabelas.
2. **"Como o PHP se conecta ao banco?"** → Com o **PDO**, no `banco/conexao.php`: `new PDO('mysql:host=localhost;port=3306', 'root', '')`. Seção 3.
3. **"Por que PDO e não mysqli?"** → O PDO funciona com vários bancos (MySQL e PostgreSQL) com o mesmo código, e tem prepared statements com `?`. O `mysqli` só funciona com MySQL.
4. **"Onde fica a senha do banco?"** → No XAMPP o MySQL usa `root` sem senha (padrão do XAMPP, só no computador). Na internet, na variável `DATABASE_URL`, configurada no Render. Não está no código nem no GitHub (o `.env` está no `.gitignore`).
5. **"Quando adiciono uma denúncia, para onde ela vai?"** → Seção 5: vira uma linha nova na tabela `denuncias` do banco `alo_cidadao` (e uma no `historico`). Na internet, no Supabase.
6. **"Mostra essa denúncia no banco."** → Seção 11 (phpMyAdmin).
7. **"Quem cria as tabelas?"** → O próprio PHP, na primeira vez que o site abre: o `conexao.php` roda o `schema.mysql.sql`. Também dá para importar esse arquivo no phpMyAdmin (aba **Importar**).
8. **"De onde vieram as 417 cidades?"** → Do arquivo `banco/cidades.json`. O `popular.php` lê com `json_decode` e insere na primeira vez.
9. **"Qual a chave primária de denúncias? E as estrangeiras?"** → PK: `id`. FKs: `cidade_id`, `categoria_id`, `usuario_id`.
10. **"Por que a cidade é um número na denúncia?"** → Normalização: o nome fica só na tabela `cidades`; a denúncia guarda o `id`. O `JOIN` busca o nome na hora de mostrar.
11. **"O que é JOIN?"** → Juntar linhas de tabelas diferentes pela chave. Seção 6.
12. **"Se apagar a denúncia, o que acontece com o histórico?"** → É apagado junto (`ON DELETE CASCADE`).
13. **"E se tentar salvar uma situação que não existe?"** → O PHP recusa (400). E, mesmo que passasse, o `CHECK` do banco recusaria.
14. **"Como vocês guardam a senha?"** → `password_hash` (bcrypt), coluna `senha_hash`. No login, `password_verify`. Seção 9.
15. **"Onde fica a foto?"** → Na coluna `foto` (`MEDIUMTEXT`), como texto base64. *(Melhoria futura: salvar o arquivo numa pasta e guardar só o caminho no banco.)*
16. **"Como evitam SQL Injection?"** → Prepared statements: `prepare` + `execute` com `?`. Seção 10.
17. **"O que é UPDATE / DELETE sem WHERE?"** → Mudaria/apagaria **todas** as linhas. Por isso todos os nossos têm `WHERE id = ?`.
18. **"Como funciona a contagem das estatísticas?"** → `COUNT(*)` com `GROUP BY` (seção 12), calculado na hora em `api/estatisticas.php`.
19. **"Dá para ver o banco funcionando?"** → Sim: criar uma denúncia no site e mostrar a linha nova no phpMyAdmin.
20. **"Como o PHP pega o id da denúncia nova?"** → O MySQL cria o id com `AUTO_INCREMENT` e o PHP pega com `$pdo->lastInsertId()` (função `inserir`). No PostgreSQL usamos `RETURNING id`.
21. **"E se o MySQL estiver desligado?"** → O PDO não consegue conectar, o PHP responde erro 500 e as páginas mostram aviso. Os dados não se perdem: ficam no banco e voltam quando o MySQL liga de novo.
