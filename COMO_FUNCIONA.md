# Alô Cidadão — como funciona (guia de estudo)

**Willian, Enzo e Arthur**

Este guia é para o dia em que o professor **abrir o site e o código** e fizer perguntas. Não é um seminário: ele vai perguntar *"como isso funciona?"*, *"onde está isso no código?"*, *"como o banco conecta no PHP?"*. Aqui está tudo o que vocês precisam saber para responder e para mostrar.

> **Banco de dados:** tem um material só sobre ele, com exemplos reais de onde cada dado vai: **BANCO_DE_DADOS.md** (ou o PDF "Banco de dados explicado").

> **Como estudar:** leiam as partes 1 a 4 juntos (é o essencial). Depois cada um aprofunda a sua área (parte 11), mas **todo mundo** precisa saber responder as perguntas da parte 10.

---

## 1. O projeto em 30 segundos

O **Alô Cidadão** é um site onde o morador da Bahia **registra problemas da cidade** (buraco, poste apagado, lixo, esgoto…), acompanha a situação e vê tudo num mapa. A **prefeitura** tem uma conta especial que muda a situação das denúncias (Aberta → Em andamento → Solucionada), e cada mudança fica guardada num **histórico**.

O trabalho pedia um **CRUD** em **PHP** com banco de dados. As 4 operações estão na tabela **denuncias**:

| Operação | Em português | No site | Pedido HTTP | No SQL |
|---|---|---|---|---|
| **C**reate | Adicionar | Registrar denúncia | `POST api/denuncias.php` | `INSERT` |
| **R**ead | Buscar | Lista com filtros, mapa, detalhe | `GET api/denuncias.php` | `SELECT` |
| **U**pdate | Atualizar | Editar / mudar situação | `PUT api/denuncias.php?id=5` | `UPDATE` |
| **D**elete | Remover | Botão "Remover" | `DELETE api/denuncias.php?id=5` | `DELETE` |

> **Frase pronta:** "É um sistema de denúncias de problemas públicos. As páginas são HTML, CSS e JavaScript; o back-end é em PHP, na pasta `api`; e os dados ficam no MySQL. As quatro operações do CRUD são feitas na tabela de denúncias, no arquivo `api/_crud.php`."

---

## 2. As três partes do sistema

```
  NAVEGADOR (front-end)          PHP (back-end)                 BANCO DE DADOS
  index.html, denuncias.html...  pasta api/                     5 tabelas
  HTML + CSS + JavaScript   →    recebe o pedido,          →    MySQL (XAMPP, no computador)
  o que a pessoa vê              confere login e dados,         ou PostgreSQL/Supabase
                            ←    roda o SQL e devolve JSON ←    (na internet)
```

1. **Front-end (as páginas `.html`, o `app.js` e o `style.css`)**: o que aparece no navegador. As páginas **não acessam o banco direto**. Quando precisam de dados, pedem ao PHP com `fetch` (em JavaScript).
2. **Back-end (pasta `api/`, em PHP)**: cada arquivo PHP responde a uma ação. Ex.: `api/denuncias.php` faz o CRUD, `api/entrar.php` faz o login. Quem roda o PHP é o **Apache** (o servidor web do XAMPP).
3. **Banco de dados**: onde as denúncias ficam guardadas de verdade. Quem conversa com ele é só o PHP, usando SQL pelo **PDO**.

> **Por que o navegador não fala direto com o banco?** Segurança. Se o banco ficasse aberto para o navegador, qualquer pessoa poderia apagar tudo. O PHP é o "porteiro": confere quem está logado, valida os dados e só então roda o SQL.

**Tecnologias:**
- **Front-end:** HTML, CSS e JavaScript puro (sem framework). O mapa usa a biblioteca **Leaflet** com o mapa do **OpenStreetMap**.
- **Back-end:** **PHP 8**, sem framework. Usa o **PDO** (já vem no PHP) para falar com o banco, `password_hash` para as senhas e `$_SESSION` para o login.
- **Banco:** **MySQL** (no XAMPP) no computador e **PostgreSQL** (no **Supabase**) na internet. Os dois usam SQL e o código é o mesmo.
- **Servidor web:** **Apache** (no XAMPP e também na internet).
- **Hospedagem:** código no **GitHub**, PHP + Apache no **Render**, banco no **Supabase**.

> **Os pedidos vão e voltam em JSON.** O JavaScript manda `{"titulo": "Buraco", ...}` e o PHP responde com `echo json_encode(...)`. Por isso as páginas são `.html` e o PHP fica só na pasta `api/`: o PHP cuida dos dados, o HTML cuida da tela.

---

## 3. O caminho de uma denúncia (do clique até o banco e de volta)

Essa é a pergunta mais provável: *"o que acontece quando eu clico em Registrar?"*. Sigam os passos abrindo os arquivos:

1. **A pessoa preenche o formulário** em `nova-denuncia.html` e clica em **Registrar**.
2. O JavaScript da página junta os campos num objeto (título, descrição, endereço, cidade, categoria, posição no mapa, foto) e chama **`api.adicionarDenuncia(dados)`**.
3. Essa função está em **`app.js`**. Ela usa a função **`chamarApi`**, que faz um **`fetch`**: manda um pedido **`POST api/denuncias.php`** com os dados em **JSON**.
4. O **Apache** recebe o pedido e roda o arquivo **`api/denuncias.php`**.
5. Logo no começo, o `denuncias.php` faz `require_once '_crud.php'`, que puxa o `_comum.php`, que puxa o **`banco/conexao.php`**. Pronto: o PHP já tem a conexão com o banco e a sessão de login.
6. O `denuncias.php` vê que o método é **POST** (`metodo() === 'POST'`) e confere se a pessoa **está logada** (`usuarioLogado()`, que lê o `$_SESSION`). Se não estiver, responde **401**.
7. Lê o JSON que chegou (`lerCorpo()`, que usa `json_decode`) e confere se os **dados são válidos** (`validarDenuncia`): campos obrigatórios, tamanho máximo, cidade e categoria que existem. Se algo estiver errado, responde **400** com a mensagem.
8. Chama **`adicionarDenuncia`** (em `api/_crud.php`), que roda o SQL: `INSERT INTO denuncias (...) VALUES (?, ?, ...)`. Depois grava a primeira linha do **histórico** ("Denúncia registrada").
9. O SQL passa pelas funções do **`banco/conexao.php`** (`inserir`, `executar`), que usam o **PDO** para mandar o comando ao banco.
10. O PHP busca a denúncia recém-criada e devolve em JSON com o código **201 (Created)** (`responder(201, ...)`).
11. A página recebe a resposta e abre a página da denúncia nova (`denuncia.html?id=...`).

O mesmo caminho vale para **buscar**, **atualizar** e **remover**: página → `app.js` (`api.*`) → `fetch` → `api/denuncias.php` → função do CRUD em `_crud.php` → SQL → `conexao.php` (PDO) → banco.

---

## 4. Como o banco conecta ao PHP

Tudo isso fica em **`banco/conexao.php`**. É a resposta para *"como o banco conecta?"*.

### 4.1 O PDO
**PDO** (PHP Data Objects) é a parte do PHP que conversa com bancos de dados. Para conectar, ele precisa de 3 coisas: o **endereço** do banco (o "DSN"), o **usuário** e a **senha**:
```php
$pdo = new PDO("mysql:host=localhost;port=3306;charset=utf8mb4", "root", "");
```
No XAMPP o MySQL fica em `localhost`, porta `3306`, usuário `root`, **sem senha**. Esses valores estão no topo do `conexao.php` (`DB_HOST`, `DB_PORTA`, `DB_USUARIO`, `DB_SENHA`, `DB_NOME`).

### 4.2 Qual banco é usado
A função **`conectar()`** decide:
```php
$url = getenv('DATABASE_URL');
if ($url) {            // na internet → PostgreSQL do Supabase
    $pdo = new PDO("pgsql:host=...;dbname=...;sslmode=require", $usuario, $senha);
} else {               // no computador → MySQL do XAMPP
    $pdo = new PDO("mysql:host=localhost;...", 'root', '');
}
```
- **Sem a variável `DATABASE_URL`** (no computador de vocês): usa o **MySQL do XAMPP**. Se o banco `alo_cidadao` ainda não existe, o PHP cria (`CREATE DATABASE IF NOT EXISTS alo_cidadao`).
- **Com `DATABASE_URL`** (no Render, na internet): usa **PostgreSQL** hospedado no **Supabase**.

> **O que é `DATABASE_URL`?** Uma "variável de ambiente": um valor configurado fora do código, no painel do Render. Ela tem o endereço do banco, o usuário e a senha, no formato `postgresql://usuario:senha@servidor:5432/postgres`. **A senha da internet não fica no código** (nem no GitHub), só nessa configuração.

### 4.3 Quando a conexão acontece
O PHP não fica "ligado" esperando: **cada pedido roda o arquivo PHP do começo ao fim**. Então a cada pedido:
1. o arquivo da `api/` faz `require_once` do `_comum.php`, que faz `require_once` do `banco/conexao.php`;
2. a primeira vez que alguma função precisa do banco, ela chama `conectar()`, que abre a conexão PDO. A variável `static $pdo` guarda a conexão para as outras consultas **do mesmo pedido**;
3. no fim do pedido o PHP fecha a conexão sozinho.

**Na primeira vez** que o site é aberto, o `conectar()` também chama **`prepararBanco()`**:
1. tenta `SELECT 1 FROM cidades`. Deu erro? Então as tabelas não existem;
2. executa o arquivo `banco/schema.mysql.sql` (ou `schema.postgres.sql`), que tem os `CREATE TABLE`;
3. chama `popularBanco()` (em `banco/popular.php`), que coloca as 417 cidades, as categorias, a conta da prefeitura e as denúncias de exemplo.

Por isso **não precisa importar nada no phpMyAdmin**: é só abrir o site.

### 4.4 As quatro funções que o CRUD usa
O `conexao.php` tem funções pequenas que todo o resto usa:

| Função | Para que serve | Exemplo |
|---|---|---|
| `todas($sql, $valores)` | `SELECT` que traz **várias linhas** | lista de denúncias |
| `uma($sql, $valores)` | `SELECT` que traz **uma linha** (ou `null`) | uma denúncia pelo id |
| `executar($sql, $valores)` | `UPDATE`, `DELETE` | remover → devolve `1` (linhas afetadas) |
| `inserir($sql, $valores)` | `INSERT` | devolve o **id** da linha nova |

Por dentro, todas fazem a mesma coisa:
```php
$comando = conectar()->prepare($sql);   // prepara o SQL com os "?"
$comando->execute($valores);            // manda os valores separados
return $comando->fetchAll();            // devolve as linhas
```
Por isso o resto do código **não sabe qual banco está usando** (MySQL ou PostgreSQL). Isso se chama **camada de acesso a dados**.

### 4.5 O `?` e o SQL Injection
O PHP **nunca cola o texto do usuário dentro do SQL**. Ele escreve `WHERE id = ?` e manda o valor separado (`prepare` + `execute`). Isso se chama **prepared statement** (consulta preparada). O banco trata o valor como **dado**, nunca como comando. Isso impede **SQL Injection** (alguém digitar `'; DROP TABLE denuncias; --` num campo).

---

## 5. O banco de dados: 5 tabelas

A estrutura está em **`banco/schema.mysql.sql`** (e a mesma em `schema.postgres.sql`, para a internet). No XAMPP dá para ver tudo no **phpMyAdmin**: http://localhost/phpmyadmin → banco **alo_cidadao**.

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
- `INT AUTO_INCREMENT PRIMARY KEY`: o `id` é criado sozinho (1, 2, 3...).
- `NOT NULL`: campo obrigatório. `UNIQUE`: não pode repetir (e-mail, nome da cidade).
- `CHECK (situacao IN ('Aberta','Em andamento','Solucionada'))`: só aceita essas três situações.
- `CHECK (papel IN ('cidadao','prefeitura'))`: só dois tipos de usuário.
- `ENGINE=InnoDB`: o tipo de tabela do MySQL que aceita chaves estrangeiras. `utf8mb4`: aceita acentos (ç, ã) e emojis.

**Por que separar cidades e categorias em tabelas?** É a **normalização**: o nome "Vitória da Conquista" é escrito uma vez só, na tabela de cidades, e a denúncia guarda só o número (`cidade_id`). Se o nome mudar, muda num lugar só, e não tem como digitar a cidade errada.

**Como a lista mostra o nome da cidade se a denúncia só tem o número?** Com **`JOIN`**. No `api/_crud.php`, a consulta `SELECT_DENUNCIAS` junta as três tabelas:
```sql
SELECT d.*, ci.nome AS cidade, ca.nome AS categoria, ca.cor AS categoria_cor
  FROM denuncias d
  JOIN cidades    ci ON ci.id = d.cidade_id
  JOIN categorias ca ON ca.id = d.categoria_id
```

---

## 6. Arquivo por arquivo

### Raiz do projeto (as páginas)

| Arquivo | Página | O que usa do PHP |
|---|---|---|
| **`app.js`** | **Não é página**: é o JavaScript que **todas** as páginas carregam. Tem o `chamarApi` / `api.*` (conversa com o PHP), o menu e o rodapé, quem está logado (`usuarioAtual`), os cartões de denúncia e os avisos. | todos |
| **`style.css`** | O visual de todas as páginas (cores do Enzo: azul-escuro e amarelo, versão para celular). | – |
| `index.html` | Início: números, categorias e últimas denúncias. | `denuncias.php`, `estatisticas.php` |
| `denuncias.html` | Lista com **filtros** e busca por texto. **(BUSCAR)** | `denuncias.php` (GET) |
| `nova-denuncia.html` | Formulário, mapa para marcar o local, botão "usar minha localização", foto. **(ADICIONAR)** | `denuncias.php` (POST) |
| `denuncia.html` | Detalhe de uma denúncia com mapa e **histórico**; botões **Editar** e **Remover**. **(ATUALIZAR e REMOVER)** | `denuncias.php?id=` (GET, PUT, DELETE) |
| `mapa.html` | Mapa da Bahia com todas as denúncias (bolinhas coloridas por categoria). | `denuncias.php` |
| `estatisticas.html` | Gráficos de barras por cidade, categoria e situação. | `estatisticas.php` |
| `painel.html` | **Só a prefeitura**: lista para mudar a situação e escrever uma observação. | `situacao.php` (PATCH) |
| `entrar.html` | Entrar e criar conta. | `entrar.php`, `cadastro.php` |
| `contato.html` | Formulário de contato **demonstrativo** (a mensagem não é salva). | – |
| `logo.png`, `vendor/leaflet/` | Logo do Enzo e a biblioteca do mapa. | – |

### Pasta `api/` (o back-end em PHP)

| Arquivo | O que faz |
|---|---|
| **`_comum.php`** | Usado por **todos** os outros. Liga o banco (`require` do `conexao.php`), define `responder()` (devolve JSON e o código HTTP), `lerCorpo()` (lê o JSON que a página mandou), inicia a **sessão** (`session_start`) e tem `usuarioLogado()`. O `_` no nome quer dizer "não é chamado direto pelo site". |
| **`_crud.php`** | **As 4 operações do CRUD com o SQL**: `buscarDenuncias` (SELECT com filtros), `adicionarDenuncia` (INSERT), `atualizarDenuncia` (UPDATE), `removerDenuncia` (DELETE). Também `podeEditar` (permissão), `validarDenuncia`, `registrarHistorico` e `alterarApoio`. **É o arquivo mais importante.** |
| **`denuncias.php`** | O "endereço" do CRUD. Olha o método (`GET`, `POST`, `PUT`, `DELETE`) e o `?id=` e chama a função certa do `_crud.php`. Aqui ficam as respostas 200, 201, 400, 401, 403, 404. |
| `situacao.php` | Muda só a situação (usado pelo painel da prefeitura) e grava no histórico. |
| `apoio.php` | Botão ▲: soma ou tira 1 apoio. |
| `cadastro.php` | Cria a conta (`INSERT INTO usuarios`) com a senha em hash (`password_hash`) e já deixa logado. |
| `entrar.php` | Login: busca o e-mail, confere a senha com `password_verify` e guarda o id em `$_SESSION`. Limita a 10 tentativas a cada 15 minutos. |
| `sair.php` | Logout: apaga a sessão (`session_destroy`). |
| `eu.php` | Diz quem está logado agora (o `app.js` chama ao abrir cada página). |
| `cidades.php`, `categorias.php` | Listas para os campos de escolha e o mapa. |
| `estatisticas.php` | Números do site com `COUNT` e `GROUP BY`. |
| `saude.php` | Teste: "o PHP está rodando e o banco conecta?". Abram para mostrar: `api/saude.php`. |

### Pasta `banco/`

| Arquivo | O que faz |
|---|---|
| **`conexao.php`** | Conecta no banco com o **PDO** e oferece `todas`, `uma`, `executar`, `inserir` (seção 4). Na primeira vez, cria as tabelas. |
| **`schema.mysql.sql`** | `CREATE TABLE` das 5 tabelas para o MySQL. Dá para importar no phpMyAdmin também. |
| **`schema.postgres.sql`** | As mesmas tabelas para o PostgreSQL (muda só o tipo de algumas colunas: `SERIAL` no lugar de `AUTO_INCREMENT`). |
| **`popular.php`** | Dados iniciais na **primeira vez**: 417 cidades, 9 categorias, a conta da prefeitura e 20 denúncias de exemplo. Se a tabela já tem dados, não faz nada. |
| **`cidades.json`** | Lista das 417 cidades da Bahia com latitude e longitude (usada pelo `popular.php`). |
| `.htaccess` | Proíbe abrir a pasta `banco/` pelo navegador. |

### Outros arquivos

| Arquivo | O que faz |
|---|---|
| `.htaccess` (raiz) | Regras do Apache: abre o `index.html` ao entrar na pasta e bloqueia arquivos que não são do site (`.env`, `.sql`, `.md`). |
| `Dockerfile` | Receita para rodar o site na internet: usa a imagem oficial **PHP 8.2 + Apache** e instala as extensões do PDO. |
| `render.yaml` | Configuração do Render (hospedagem). |
| `.gitignore` | O que **não** vai para o GitHub (ex.: `.env`, que tem senhas). |
| `README.md` | Explicação do projeto para quem abre o GitHub. |

**Detalhes que o professor pode perguntar:**
- **Foto:** a página reduz a imagem com um `canvas` (no máximo 800 pixels) e transforma em texto (**base64**). Esse texto é guardado na coluna `foto` (tipo `MEDIUMTEXT`).
- **Localização:** a pessoa clica no mapa (ou usa o GPS do navegador, `navigator.geolocation`) e a latitude/longitude vão junto com a denúncia.
- **Apoio (▲):** o navegador lembra em quais denúncias você já apoiou (`localStorage`), para não apoiar duas vezes no mesmo navegador.

---

## 7. Login e segurança

1. **Senha nunca é guardada pura.** No cadastro, `password_hash($senha, PASSWORD_DEFAULT)` gera um **hash bcrypt** (uma "impressão digital" que não dá para desfazer, com um **sal** aleatório dentro). Fica assim no banco: `$2y$10$...`. No login, `password_verify($senha, $hash)` confere.
2. **Sessão do PHP.** Depois do login, o PHP guarda o id do usuário em **`$_SESSION['usuario_id']`**. Os dados da sessão ficam **no servidor**; o navegador recebe só um cookie `sessao` com um número aleatório que identifica a sessão. A cada pedido, `session_start()` lê esse cookie e recupera o `$_SESSION`. O cookie é `HttpOnly` (o JavaScript da página não consegue ler) e dura 7 dias.
3. **Permissões.** Ver: qualquer pessoa. Registrar: precisa estar logado. Editar/remover: só o autor ou a prefeitura (`podeEditar`). Painel: só a prefeitura (`papel = 'prefeitura'`).
4. **Contra chutar senha:** no máximo 10 tentativas de login a cada 15 minutos por IP (`entrar.php`).
5. **Contra SQL Injection:** prepared statements com `?` (seção 4.5).
6. **Contra CSRF** (outro site mandando pedidos em seu nome): pedidos que mudam dados precisam vir em JSON, senão o PHP responde 415 (`_comum.php`).
7. **Contra XSS** (alguém escrever código na denúncia): o texto é mostrado com `escapeHtml` (no `app.js`), então `<script>` aparece como texto e não roda.
8. **Arquivos protegidos:** os `.htaccess` impedem abrir a pasta `banco/` e arquivos como `.env` pelo navegador.

---

## 8. Hospedagem (como o site está na internet)

```
GitHub (código)  →  Render (PHP + Apache, pelo Dockerfile)  →  Supabase (banco PostgreSQL)
```
- **GitHub:** https://github.com/0lpz/alo-cidadao — onde o código fica guardado.
- **Render:** pega o código do GitHub e monta um "computador" com PHP 8.2 e Apache (o arquivo `Dockerfile` é a receita). O site: **https://alo-cidadao.onrender.com**. No plano grátis ele **"dorme"** depois de um tempo sem uso e leva uns **50 segundos** para acordar: abram uns minutos antes.
- **Supabase:** o banco PostgreSQL na nuvem (São Paulo). O PHP se conecta nele pela `DATABASE_URL`.
- **Por que PostgreSQL na internet e não MySQL?** O Supabase (gratuito) oferece PostgreSQL. Como o PDO funciona com os dois e o SQL é o mesmo, o código não muda: só o `conexao.php` escolhe qual abrir.
- **Para atualizar o site** depois de mudar o código: enviar para o GitHub e, no Render, clicar em **Manual Deploy → Deploy latest commit**.

**Os dados do computador e da internet são diferentes:** o site da internet usa o banco do Supabase; o XAMPP usa o MySQL do computador. Uma denúncia criada num não aparece no outro.

---

## 9. Abrir o site no computador (sem o link)

**Dá para abrir só o `index.html` com dois cliques?** Abre, mas **fica vazio e quebrado**: as páginas pedem os dados ao PHP (`fetch('api/...')`), e o PHP só roda pelo Apache.

**O jeito certo, sem internet: XAMPP.**
1. Instalem o **XAMPP** (https://www.apachefriends.org). Só uma vez.
2. Copiem a pasta **`alo-cidadao`** para **`C:\xampp\htdocs\`** (fica `C:\xampp\htdocs\alo-cidadao\index.html`).
3. Abram o **XAMPP Control Panel** e cliquem em **Start** no **Apache** e no **MySQL** (os dois ficam verdes).
4. No navegador: **http://localhost/alo-cidadao**
5. Na primeira vez o PHP cria o banco e as tabelas sozinho. Conta da prefeitura no computador: `prefeitura@alocidadao.com` / `prefeitura123`.
6. Para **ver o banco**: http://localhost/phpmyadmin → **alo_cidadao** → clicar numa tabela (ex.: `denuncias`) → aba **Visualizar**.

> **Frase pronta:** "`localhost` quer dizer 'este computador'. O Apache do XAMPP roda o PHP, e o PHP conecta no MySQL do XAMPP, que fica na porta 3306."

---

## 10. Perguntas que o professor pode fazer (com resposta)

**Sobre o sistema**

1. **"Explica o projeto."** → Seção 1 (frase pronta).
2. **"Qual a diferença entre front-end e back-end aqui?"** → Front-end são as páginas `.html`, o `app.js` e o `style.css` (rodam no navegador). Back-end é a pasta `api/` em PHP, que roda no servidor (Apache), fala com o banco e devolve JSON.
3. **"O que é uma API? Onde está a de vocês?"** → É o conjunto de endereços que o front-end usa para pedir dados ao back-end. É a pasta `api/`: cada arquivo PHP é um endereço. Exemplo: `api/denuncias.php` devolve a lista em JSON. Dá para mostrar abrindo `http://localhost/alo-cidadao/api/denuncias.php` no navegador.
4. **"O que é JSON?"** → Um formato de texto para trocar dados: `{"titulo": "Buraco", "cidade": "Salvador"}`. O JavaScript manda JSON e o PHP responde com `json_encode`.
5. **"Por que as páginas são .html e não .php?"** → Separamos as funções: o HTML só monta a tela, e o PHP só cuida dos dados (banco, login, regras). As páginas pedem os dados ao PHP com `fetch`. Assim cada arquivo PHP tem uma tarefa só.
6. **"Vocês usaram algum framework?"** → Não. PHP puro com PDO (que já vem no PHP), e no front HTML/CSS/JS puro. Só a Leaflet no mapa.
7. **"O que é o XAMPP?"** → Um pacote que instala de uma vez o **Apache** (servidor web que roda o PHP), o **MySQL** (banco) e o **phpMyAdmin** (tela para ver o banco). A pasta do site fica em `C:\xampp\htdocs`.

**Sobre o banco**

8. **"Como o banco conecta no PHP?"** → Seção 4: pelo **PDO**, no `banco/conexao.php`. `new PDO("mysql:host=localhost;port=3306", "root", "")`. Na internet, se existe `DATABASE_URL`, conecta no PostgreSQL do Supabase. As funções `todas`, `uma`, `executar` e `inserir` usam `prepare` e `execute`.
9. **"Onde ficam os dados?"** → No computador: no MySQL do XAMPP, banco `alo_cidadao` (dá para ver no phpMyAdmin). Na internet: no PostgreSQL do Supabase.
10. **"Quais tabelas e por quê?"** → Seção 5. 5 tabelas; cidades e categorias separadas por normalização; histórico separado porque uma denúncia tem várias mudanças (1 para N).
11. **"O que é chave primária e chave estrangeira? Mostra uma."** → Primária: o `id` de cada tabela, que identifica a linha. Estrangeira: `denuncias.cidade_id`, que aponta para `cidades.id`. Abrir `banco/schema.mysql.sql` (ou no phpMyAdmin, aba **Estrutura**).
12. **"O que é JOIN? Onde vocês usam?"** → Junta tabelas pelo id. `SELECT_DENUNCIAS` no `api/_crud.php` junta denúncias com cidades e categorias para mostrar os nomes.
13. **"O que acontece com o histórico quando apaga a denúncia?"** → Apaga junto, pelo `ON DELETE CASCADE`.
14. **"Como as tabelas são criadas?"** → Na primeira vez que o site abre, o `conexao.php` (`prepararBanco`) vê que a tabela `cidades` não existe, executa o `schema.mysql.sql` (`CREATE TABLE`) e depois o `popular.php` coloca os dados iniciais.
15. **"Por que dois bancos (MySQL e PostgreSQL)?"** → No computador usamos o MySQL do XAMPP, como foi pedido. Na internet o serviço gratuito que usamos (Supabase) é PostgreSQL. O PDO fala com os dois e o SQL é o mesmo, então só o `conexao.php` muda.
16. **"Mostra o SQL de cada operação do CRUD."** → No `api/_crud.php`: `INSERT` em `adicionarDenuncia`, `SELECT` em `buscarDenuncias`, `UPDATE` em `atualizarDenuncia`, `DELETE` em `removerDenuncia`.
17. **"Como funciona a busca por texto?"** → `LOWER(d.titulo) LIKE '%texto%'` (também na descrição e no endereço), com o texto em minúsculas para não diferenciar maiúscula e minúscula.
18. **"O que é SQL Injection e como vocês evitam?"** → Seção 4.5: prepared statements (`prepare` + `execute` com `?`).

**Sobre login e segurança**

19. **"Como é guardada a senha?"** → Com `password_hash` (bcrypt), seção 7. Mostrar a coluna `senha_hash` no phpMyAdmin (começa com `$2y$`) e o `api/cadastro.php`.
20. **"Como o site sabe que eu estou logado?"** → Pela **sessão do PHP**. No login, o `entrar.php` faz `$_SESSION['usuario_id'] = id`. Nos outros pedidos, `session_start()` recupera a sessão pelo cookie e `usuarioLogado()` busca o usuário no banco.
21. **"Eu consigo apagar a denúncia de outra pessoa?"** → Não. O PHP responde 403 (`podeEditar`). Só o autor ou a prefeitura. E a regra fica **no PHP**, não só escondendo o botão na tela.
22. **"O que é a conta da prefeitura?"** → Um usuário com `papel = 'prefeitura'`, criado pelo `popular.php`. Ele pode mudar a situação de qualquer denúncia pelo painel.

**Sobre o código e o funcionamento**

23. **"O que acontece quando eu clico em Registrar?"** → Seção 3 (os 11 passos).
24. **"O que o `app.js` faz?"** → É o JavaScript comum a todas as páginas: monta menu e rodapé, sabe quem está logado e tem as funções `api.*` que chamam os arquivos PHP com `fetch`.
25. **"O que são esses números 200, 201, 400, 401, 403, 404?"** → Códigos de resposta HTTP: 200 ok, 201 criado, 400 dado inválido, 401 não está logado, 403 sem permissão, 404 não encontrado. No PHP: `http_response_code(...)`, dentro da função `responder`.
26. **"O que é GET, POST, PUT, PATCH, DELETE?"** → Métodos HTTP: GET busca, POST cria, PUT atualiza tudo, PATCH atualiza uma parte (só a situação), DELETE apaga. No PHP o método está em `$_SERVER['REQUEST_METHOD']`.
27. **"Por que não usaram `$_POST`?"** → Porque as páginas mandam os dados em JSON (não como formulário). O PHP lê o JSON com `file_get_contents('php://input')` e `json_decode` (função `lerCorpo`). Os filtros da busca vêm pela URL, em `$_GET`.
28. **"Como o mapa funciona?"** → Biblioteca Leaflet com o mapa do OpenStreetMap. Cada denúncia tem latitude e longitude no banco; a página `mapa.html` busca as denúncias e coloca um marcador para cada uma.
29. **"E se o MySQL estiver desligado?"** → O PHP não consegue conectar e as páginas mostram erro. Os dados continuam salvos; ligou o MySQL no XAMPP, volta tudo.
30. **"O formulário de contato funciona?"** → É só demonstrativo: mostra o aviso mas não salva. *(Sejam honestos: o foco do trabalho é o CRUD de denúncias.)*
31. **"O que vocês melhorariam?"** → Recuperar senha por e-mail, notificar o morador quando a situação mudar, guardar fotos numa pasta em vez de no banco, mais de uma prefeitura (uma por cidade).

**Se não souber:** *"Boa pergunta. Isso a gente não implementou, mas seria feito assim…"* ou *"Deixa eu te mostrar no código"* e abrir o arquivo certo (a seção 6 diz onde está cada coisa).

---

## 11. Quem aprofunda o quê

Todos precisam saber as seções 1 a 4 e a 10. Além disso:

| Quem | Aprofunda | Arquivos para conhecer bem |
|---|---|---|
| **Willian** | Banco de dados e conexão | `banco/conexao.php` (PDO), `banco/schema.mysql.sql`, `banco/popular.php`, o SQL do `api/_crud.php`, o phpMyAdmin |
| **Enzo** | Páginas e visual (front-end) | `app.js`, `nova-denuncia.html`, `denuncia.html`, `mapa.html`, `style.css` |
| **Arthur** | PHP, login, segurança e hospedagem | `api/denuncias.php`, `api/_comum.php` (`responder`, sessão), `api/entrar.php`, `api/cadastro.php`, `Dockerfile` |

---

## 12. O que mostrar (roteiro rápido)

**No site** (https://alo-cidadao.onrender.com, ou http://localhost/alo-cidadao no XAMPP):
1. **Início** e **Mapa**: as denúncias de exemplo.
2. **Criar conta** e **Registrar denúncia** com local no mapa → **ADICIONAR**.
3. **Denúncias**: filtrar por cidade e buscar uma palavra → **BUSCAR**.
4. Abrir a denúncia → **Editar** → **ATUALIZAR**.
5. Entrar como prefeitura → **Painel** → mudar para "Em andamento" com observação → ver o **histórico**.
6. **Remover** a denúncia de teste → **REMOVER**.
7. **No phpMyAdmin**, mostrar a denúncia nova aparecendo na tabela `denuncias` e o histórico na tabela `historico`.

**No código** (nessa ordem):
1. `app.js` → `chamarApi` e `api` (como a página pede ao PHP).
2. `api/denuncias.php` → como o PHP escolhe a operação pelo método (GET, POST, PUT, DELETE).
3. `api/_crud.php` → as 4 funções do CRUD com o SQL.
4. `banco/conexao.php` → o `new PDO(...)` e as funções `todas`, `uma`, `executar`, `inserir`.
5. `banco/schema.mysql.sql` → as 5 tabelas e as chaves.
6. `api/entrar.php` → `password_verify` e `$_SESSION`.

> **Dica:** para abrir o código, usem o **VS Code** (abrir a pasta do projeto) ou mostrem pelo **GitHub**. No VS Code, `Ctrl + Shift + F` acha uma função em todos os arquivos (ex.: `adicionarDenuncia`).

---

## 13. Glossário rápido

- **CRUD:** Create, Read, Update, Delete (adicionar, buscar, atualizar, remover).
- **Front-end / back-end:** o que roda no navegador / o que roda no servidor (o PHP).
- **PHP:** linguagem que roda no servidor. Cada pedido executa o arquivo `.php` e devolve uma resposta.
- **Apache:** o servidor web que recebe os pedidos do navegador e roda o PHP.
- **XAMPP:** pacote com Apache + MySQL + PHP + phpMyAdmin para o computador.
- **phpMyAdmin:** página para ver e mexer no banco MySQL pelo navegador.
- **PDO:** a parte do PHP que conecta em bancos de dados.
- **Prepared statement:** SQL com `?` preparado antes, com os valores mandados separados (evita SQL Injection).
- **API:** endereços que o front usa para pedir e enviar dados ao back-end (a pasta `api/`).
- **JSON:** formato de texto para trocar dados. `json_encode` / `json_decode` no PHP.
- **`fetch`:** função do JavaScript do navegador que faz um pedido ao servidor.
- **HTTP / métodos:** o "idioma" entre navegador e servidor (GET, POST, PUT, PATCH, DELETE).
- **SQL:** a linguagem do banco (`SELECT`, `INSERT`, `UPDATE`, `DELETE`).
- **MySQL:** o banco usado no XAMPP. **PostgreSQL:** outro banco SQL, usado na internet. **Supabase:** serviço que hospeda o PostgreSQL.
- **Chave primária / estrangeira:** o id da linha / um id que aponta para outra tabela.
- **JOIN:** juntar tabelas. **Normalização:** não repetir dados, separar em tabelas.
- **Hash:** "impressão digital" da senha, que não dá para desfazer (`password_hash`).
- **Sessão (`$_SESSION`):** onde o PHP lembra quem está logado. O navegador guarda só um cookie com o número da sessão.
- **Variável de ambiente:** configuração fora do código (ex.: `DATABASE_URL`).
- **localhost:** o próprio computador.
- **Deploy:** publicar uma versão nova do site.
