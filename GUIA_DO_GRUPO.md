# Guia do grupo — Alô Cidadão (versão 2)

> Leiam tudo pelo menos uma vez. As partes **1 a 6** explicam como o projeto funciona. A parte **7** é o **roteiro da apresentação**: o que cada um fala, como falar e onde clicar. A parte **8** tem as perguntas que o professor pode fazer, já com as respostas.

---

## 1. O projeto em uma frase

O **Alô Cidadão** é um site onde o morador **registra problemas públicos da cidade** (buraco, poste apagado, esgoto, lixo...). Ele pode **acompanhar cada atualização até a solução** e ver tudo **em lista, no mapa e em gráficos**. A **prefeitura** tem um painel próprio para atualizar a situação de cada denúncia.

**De onde veio:** o Enzo Rafael fez o visual do site, mas os dados ficavam salvos só no navegador. Na versão 1 colocamos um **servidor** e um **banco de dados**. Na versão 2 (esta) acrescentamos:

| Novidade | O que é |
|---|---|
| 🔐 **Login** | Moradores criam conta. Só quem fez a denúncia (ou a prefeitura) pode editar ou apagar. |
| 🏛️ **Painel da prefeitura** | Tela onde a prefeitura muda a situação das denúncias e escreve uma observação. |
| 🕓 **Histórico** | Cada mudança vira um item numa linha do tempo, com data, situação e autor. |
| 🗺️ **Mapa geral** | Todas as denúncias como pontos no mapa da Bahia, coloridos pela categoria. |
| 🎨 **Design novo** | A mesma identidade do Enzo, mais moderna, com página própria para cada denúncia e versão para celular. |
| 🌐 **Hospedagem** | O site está na internet: https://alo-cidadao.onrender.com (Render + banco PostgreSQL no Supabase). |

---

## 2. As 4 operações (CRUD)

**CRUD** = **C**reate (adicionar), **R**ead (buscar), **U**pdate (atualizar), **D**elete (remover).

| Operação | Onde o usuário faz | SQL que roda |
|---|---|---|
| **Adicionar** | **"+ Registrar denúncia"** → formulário → **Publicar** | `INSERT INTO denuncias (...) VALUES (...)` |
| **Buscar** | Página **Denúncias**: texto + filtros de cidade, categoria e situação, e "Só as minhas" | `SELECT ... JOIN cidades JOIN categorias WHERE ...` |
| **Atualizar** | Abre a denúncia → **"Editar / atualizar situação"** (ou pelo **Painel da prefeitura**) | `UPDATE denuncias SET ...` e `INSERT INTO historico` |
| **Remover** | Abre a denúncia → **"Excluir denúncia"** | `DELETE FROM denuncias WHERE id = ?` |

---

## 3. Como as peças se conectam

```
┌──────────────────────┐  pedido (fetch)  ┌──────────────────────┐   SQL   ┌────────────────────────────┐
│     NAVEGADOR        │ ───────────────► │      SERVIDOR        │ ──────► │      BANCO DE DADOS        │
│   pasta public/      │                  │  server.js (Node.js) │         │ SQLite  (no computador)    │
│ HTML + CSS + JS      │ ◄─────────────── │  + autenticacao.js   │ ◄────── │ PostgreSQL (na internet)   │
└──────────────────────┘  resposta JSON   └──────────────────────┘ linhas  └────────────────────────────┘
       FRONT-END                                 BACK-END                        5 tabelas
```

- **Front-end (`public/`)**: as páginas. O `app.js` é usado por todas. Ele monta o menu e o rodapé, sabe quem está logado e tem as funções `api.adicionarDenuncia`, `api.buscarDenuncias`, `api.atualizarDenuncia` e `api.removerDenuncia`.
- **Back-end (`server.js`)**: recebe o pedido, **confere quem está logado e se tem permissão**, **valida os dados**, roda o SQL e devolve JSON.
- **Banco (`banco/`)**: o `conexao.js` escolhe o banco. **No computador usa SQLite** (um arquivo, não precisa instalar nada). **Na internet usa PostgreSQL** (Supabase). O resto do código é igual para os dois.

---

## 4. O banco de dados (5 tabelas)

Arquivos: `banco/schema.sqlite.sql` e `banco/schema.postgres.sql`. As tabelas são as mesmas; muda só o "dialeto" (por exemplo, `AUTOINCREMENT` no SQLite e `SERIAL` no PostgreSQL).

```
  CIDADES               CATEGORIAS               USUARIOS
┌────────────┐        ┌────────────┐         ┌───────────────┐
│ id (PK)    │        │ id (PK)    │         │ id (PK)       │
│ nome       │        │ nome       │         │ nome          │
│ latitude   │        │ cor        │         │ email (único) │
│ longitude  │        └─────▲──────┘         │ senha_hash    │
└─────▲──────┘              │                │ papel         │ ← cidadao / prefeitura
      │ 1:N                 │ 1:N            └──────▲────────┘
      │         ┌───────────┴─────────────┐         │ 1:N
      └─────────│ DENUNCIAS               │─────────┘
                │ id (PK)                 │
                │ cidade_id    (FK)       │
                │ categoria_id (FK)       │
                │ usuario_id   (FK)       │
                │ titulo, descricao       │
                │ endereco, situacao      │ ← Aberta / Em andamento / Solucionada
                │ apoios, latitude, foto  │
                │ criada_em, atualizada_em│
                └───────────▲─────────────┘
                            │ 1:N
                ┌───────────┴─────────────┐
                │ HISTORICO               │
                │ id (PK)                 │
                │ denuncia_id (FK)        │ ← ON DELETE CASCADE
                │ autor, situacao         │
                │ observacao, criado_em   │
                └─────────────────────────┘
```

| Tabela | Para que serve |
|---|---|
| **cidades** | As 417 cidades da Bahia. Permite **pesquisar por cidade** e centralizar o mapa. |
| **categorias** | Os 9 tipos de problema, com uma cor para etiquetas e gráficos. |
| **denuncias** | A tabela principal, que aparece na aba **Denúncias**. |
| **usuarios** | Moradores e a conta da prefeitura. A senha é guardada como **hash**. |
| **historico** | Uma linha para cada atualização de uma denúncia (a linha do tempo). |

**Conceitos que o professor pode perguntar:**
- **Chave primária (PK):** o `id`, número único de cada linha, criado pelo banco.
- **Chave estrangeira (FK):** `cidade_id`, `categoria_id`, `usuario_id` e `denuncia_id` apontam para o `id` de outra tabela. É isso que **relaciona** as tabelas.
- **1 para N:** uma cidade tem várias denúncias; uma denúncia tem vários registros de histórico.
- **JOIN:** junta as tabelas para mostrar o **nome** da cidade e da categoria, já que a denúncia guarda só os números (ids).
- **ON DELETE CASCADE:** quando uma denúncia é apagada, o histórico dela é apagado junto, automaticamente.
- **CHECK:** a coluna `situacao` só aceita os 3 valores permitidos; `papel` só aceita `cidadao` ou `prefeitura`.
- **Normalização:** guardar a cidade numa tabela separada evita repetir texto e erros como "Salvador" / "salvador" / "SSA".
- **COUNT + GROUP BY:** usados nas Estatísticas e no painel para contar denúncias por cidade, categoria e situação.

---

## 5. Passo a passo de cada operação

### ➕ ADICIONAR
1. O morador precisa estar logado. Sem login, o formulário aparece bloqueado, com um aviso.
2. Ele preenche título, cidade, categoria, descrição e endereço. Mapa e foto são opcionais.
3. O `app.js` faz `POST /api/denuncias`.
4. O `server.js` confere o login, roda `validarDenuncia()` (campos vazios, cidade e categoria existentes) e depois `adicionarDenuncia()`:
   `INSERT INTO denuncias ...` e `INSERT INTO historico (... 'Denúncia registrada.')`.
5. O navegador abre a página da nova denúncia.

### 🔎 BUSCAR
1. Na página **Denúncias**, cada letra digitada ou filtro trocado chama `api.buscarDenuncias(filtros)`.
2. Isso vira `GET /api/denuncias?cidade_id=336&busca=buraco`.
3. A função `buscarDenuncias()` **monta o WHERE só com os filtros usados**:
   ```sql
   SELECT ... FROM denuncias d
     JOIN cidades ci ON ci.id = d.cidade_id
     JOIN categorias ca ON ca.id = d.categoria_id
    WHERE d.cidade_id = ? AND LOWER(d.titulo) LIKE ?
    ORDER BY d.apoios DESC
   ```
4. O mapa, o início e o painel usam essa mesma busca.

### ✏️ ATUALIZAR
1. Na página da denúncia, **Editar / atualizar situação** abre um formulário já preenchido. Ele só aparece para o autor ou para a prefeitura.
2. Dá para corrigir os dados, mudar a **situação** e escrever **"O que mudou?"**.
3. `PUT /api/denuncias/7` → o servidor confere a **permissão** e roda:
   ```sql
   UPDATE denuncias SET titulo = ?, ..., situacao = ?, atualizada_em = ? WHERE id = ?
   ```
4. Se a situação mudou ou se escreveram uma observação → `INSERT INTO historico`. Por isso a linha do tempo cresce.
5. O **Painel da prefeitura** faz a mesma atualização, só da situação (`PATCH /api/denuncias/7/situacao`).

### 🗑 REMOVER
1. **Excluir denúncia** pede confirmação.
2. `DELETE /api/denuncias/7` → o servidor confere a permissão → `DELETE FROM denuncias WHERE id = ?`.
3. O histórico some junto (CASCADE).

---

## 6. Login e segurança (bom para impressionar)

| Proteção | Como funciona | Onde está |
|---|---|---|
| **Senha com hash** | A senha nunca é guardada. Guardamos um código (scrypt + "sal" aleatório) que não dá para desfazer. No login, o servidor calcula de novo e compara. | `autenticacao.js` |
| **Sessão assinada** | Depois do login, o navegador recebe um cookie com o id do usuário e uma **assinatura (HMAC)**. Se alguém alterar o cookie, a assinatura não bate. O cookie é `HttpOnly` (o JavaScript da página não consegue ler). | `autenticacao.js` |
| **Permissões** | Qualquer um pode ver e buscar. Para adicionar, precisa estar logado. Para editar ou apagar, precisa ser o autor ou a prefeitura. O servidor responde 401/403 se não for. | `server.js` (`podeEditar`) |
| **SQL Injection** | Os valores vão separados do comando SQL (os `?`). O texto digitado nunca vira comando. | `server.js` |
| **Limite de tentativas** | Mais de 10 tentativas de login erradas em 15 minutos bloqueia o IP por um tempo. | `autenticacao.js` |
| **Validação dupla** | O formulário confere os campos e o servidor confere de novo (alguém pode chamar a API sem passar pelo site). | `validarDenuncia()` |

---

## 7. ROTEIRO DA APRESENTAÇÃO (~13 minutos + perguntas)

| Ordem | Quem | Slides | O quê | Tempo |
|---|---|---|---|---|
| 1 | **Willian** | 1 a 5 | Abertura, problema, solução, tecnologias, banco de dados | ~3,5 min |
| 2 | **Enzo** | 6 + site | Design, criar conta, ADICIONAR, BUSCAR, mapa | ~4 min |
| 3 | **Arthur** | 7 + site, 8 e 9 | ATUALIZAR, painel, histórico, REMOVER, segurança, hospedagem | ~4,5 min |
| 4 | **Willian** | 10 e 11 | Resumo, próximos passos, obrigado e perguntas | ~1 min |

> O mesmo roteiro está nas **anotações de cada slide** do PowerPoint.

### Antes de começar (checklist do dia)
- [ ] **Usem o site da internet:** https://alo-cidadao.onrender.com. Abram o link **5 minutos antes**, porque o Render grátis "dorme" e demora uns 50 segundos para acordar.
- [ ] Deixem abertos o **PowerPoint** e o **navegador com o site, deslogado** (o Enzo cria a conta ao vivo). Troquem entre os dois com **Alt+Tab**.
- [ ] O **Arthur** precisa da senha da prefeitura do site da internet: ela está no arquivo **LEIA PRIMEIRO.txt** (não publiquem essa senha).
- [ ] Combinem quem passa os slides. Sugestão: quem está falando segura o controle ou o mouse.
- [ ] Zoom do navegador em **110–125%**, para a turma conseguir ler.
- [ ] **Plano B:** se a internet cair, rodem no computador (`INICIAR.bat`, depois http://localhost:3000). Lá a senha da prefeitura é `prefeitura123`. O mapa e as fontes podem não carregar, mas as 4 operações funcionam sem internet.
- [ ] **Abram o PowerPoint em "Modo de Exibição do Apresentador"** (aba Apresentação de Slides): assim quem fala vê as anotações com o roteiro na tela do computador, e a turma vê só o slide.
- [ ] Ensaiem pelo menos **uma vez cronometrando**.

### Dicas de como falar (para os três)
- **Fale com a turma, não com a tela.** Olhe para o professor e para os colegas; dê só uma olhada no slide.
- **Frases curtas.** Termine a frase antes de clicar. Clicar e falar ao mesmo tempo atrapalha.
- **Fale devagar**, principalmente os termos técnicos ("chave estrangeira", "hash"). Se esquecer o texto, use os **tópicos em negrito**: não precisa decorar palavra por palavra.
- **Mostre com o mouse** onde está o que você fala ("aqui em cima, o filtro de cidade").
- Na demonstração, **narre o que está fazendo**: "Agora eu vou clicar em Publicar…".
- **Passe a vez pelo nome:** "Agora o Enzo vai mostrar…". Fica profissional.
- Se algo der erro ao vivo: **mantenha a calma**, diga "vamos tentar de novo" e siga. Quem não está falando fica pronto para ajudar.

---

### 👤 WILLIAN — Abertura, problema, tecnologias e banco de dados (~3,5 min)
**Slides 1 a 5** · Tom: confiante e animado; você abre e define o clima.

**[Slide 1 — Capa]**
> "Bom dia *(ou boa tarde)*, professor, bom dia, pessoal. Nós somos o Willian, o Enzo e o Arthur, e vamos apresentar o **Alô Cidadão**."

**[Slide 2 — O problema]**
> "Todo mundo aqui já passou por uma rua esburacada, um poste apagado ou lixo acumulado. O problema é que o morador **não tem um lugar simples para reclamar e acompanhar** se aquilo vai ser resolvido. Ele liga, ninguém atende, e não fica registro de nada."

**[Slide 3 — A solução]**
> "Então criamos o Alô Cidadão: um site, no estilo do ReclameAqui, mas para **problemas públicos**. O morador **registra** o problema, **acompanha** cada atualização até a solução, vê tudo no **mapa**, e a **prefeitura** tem um painel próprio para responder."
> "O projeto começou com o visual que o Enzo criou. A gente colocou por trás um **servidor** e um **banco de dados de verdade**."

**[Slide 4 — Tecnologias]** *(mostre o desenho navegador → servidor → banco)*
> "Na parte que o usuário vê, o **front-end**, usamos HTML, CSS e JavaScript. O **back-end** é em **Node.js**: ele recebe os pedidos do site e conversa com o banco usando **SQL**."
> "Um detalhe legal: no computador o banco é **SQLite**, que é só um arquivo. Na internet ele usa **PostgreSQL**, no Supabase. **É o mesmo código para os dois**: um arquivo chamado `conexao.js` escolhe qual usar."

**[Slide 5 — Banco de dados]** *(aponte cada tabela enquanto fala)*
> "O banco tem **cinco tabelas**. As três principais são **cidades**, **categorias** e **denúncias**. A de cidades tem as 417 cidades da Bahia, e é ela que permite pesquisar por cidade. A de categorias tem os tipos de problema. E a de denúncias é a principal."
> "A denúncia não guarda o nome da cidade, guarda só o **número** dela. Isso é uma **chave estrangeira**: ela **liga** as tabelas. Na hora de mostrar, usamos **JOIN** para juntar e trazer o nome. Isso evita repetir texto e erro de digitação."
> "Na versão nova acrescentamos mais duas: **usuários**, para o login, e **histórico**, que guarda cada atualização da denúncia."

**Passagem:**
> "Agora o **Enzo** vai mostrar o site funcionando, começando pela operação de **adicionar**."

---

### 👤 ENZO — O design, ADICIONAR, BUSCAR e o mapa (~4 min)
**Slide 6, depois o site ao vivo** · Tom: orgulho do design. O visual foi você que criou, então fale com propriedade.

**[Slide 6 — O site / design]**
> "Eu criei o visual do site, com essa identidade azul-escuro e amarelo e a faixa de azulejo, que lembra a Bahia. Na versão nova a gente refinou: ficou mais moderno, **funciona no celular**, e cada denúncia ganhou uma página própria."

**[SITE — página inicial]** *(troque para o navegador)*
> "Essa é a página inicial. Aqui em cima tem os números gerais, que vêm direto do banco. Do lado, as últimas denúncias. E aqui embaixo, as categorias."

**[SITE — criar conta]** *(clique em **Entrar → Criar conta**)*
> "Para denunciar, primeiro a pessoa cria uma conta. Vou criar uma agora…" *(preencha nome, e-mail e senha)*
> "A senha não é guardada como eu digitei: o Arthur vai explicar isso daqui a pouco."

**[SITE — ADICIONAR]** *(clique em **+ Registrar denúncia**)*
> "Essa é a primeira operação: **ADICIONAR**. Eu coloco o título…" *(ex.: "Buraco em frente à escola")* "…escolho a **cidade** e a **categoria**, que vêm das tabelas do banco… escrevo a descrição e o endereço."
> "Quando eu escolho a cidade, o mapa vai para ela. Posso clicar e marcar o lugar exato." *(clique no mapa)*
> "Agora, **Publicar**." *(clique)* "Pronto: o servidor validou os dados e fez um **INSERT** no banco. Já abriu a página da denúncia, e o histórico mostra 'Denúncia registrada'."

**[SITE — BUSCAR]** *(clique em **Denúncias** no menu)*
> "Segunda operação: **BUSCAR**. Aqui estão todas as denúncias. Eu filtro por **cidade**…" *(escolha a cidade da denúncia criada)* "…por **categoria**…" *(escolha)* "…e posso digitar uma palavra." *(digite "buraco")*
> "Cada filtro desses faz um **SELECT** com **WHERE** no banco. A busca por palavra usa o **LIKE**, que encontra o texto em qualquer parte do título ou da descrição."
> "E como eu estou logado, aparece a opção **'Só as minhas'**, com as denúncias que eu fiz." *(marque e desmarque)*

**[SITE — MAPA]** *(clique em **Mapa**)*
> "Esse é o **mapa geral**: cada ponto é uma denúncia, a cor é a categoria e o tamanho é o número de apoios. Eu posso esconder categorias aqui do lado." *(desmarque uma)* "E clicando no ponto, abre um resumo." *(clique num ponto)*

**Passagem** *(continue no navegador e entregue o mouse)*:
> "Agora o **Arthur** vai mostrar como a denúncia é **atualizada** até ser resolvida, e como a gente **remove**."

---

### 👤 ARTHUR — ATUALIZAR, histórico, painel da prefeitura, REMOVER e segurança (~4,5 min)
**Site ao vivo (slide 7 tem o roteiro), depois slides 8 e 9** · Tom: calmo e técnico. Você mostra "como funciona por dentro".

**[SITE — ATUALIZAR como morador]** *(abra a denúncia que o Enzo criou)*
> "Terceira operação: **ATUALIZAR**. Como o Enzo é o autor, aparece o botão **Editar**. Eu posso corrigir os dados e mudar a situação." *(abra a edição, mude algo na descrição, salve)*
> "Isso faz um **UPDATE** na tabela de denúncias."

**[SITE — Painel da prefeitura]** *(menu do usuário → Sair; Entrar com `prefeitura@alocidadao.com` e a senha do **LEIA PRIMEIRO.txt** — no plano B, `prefeitura123`; depois menu do usuário → **Painel da prefeitura**)*
> "Agora eu entrei como a **prefeitura**. Ela tem esse painel: os números por situação, e a lista de denúncias. Vou pegar a denúncia do Enzo, mudar para **'Em andamento'** e escrever: *'Equipe enviada ao local'*." *(salve)*
> "Agora vou abrir a denúncia…" *(clique no título)* "…olha o **histórico**: aparece a mudança, com a data e quem fez. Toda atualização grava uma linha na tabela **histórico**."
> *(Volte ao painel e marque **Solucionada**, se der tempo.)* "E a barra de andamento aqui do lado vai completando."

**[SITE — REMOVER]** *(na página da denúncia)*
> "Última operação: **REMOVER**. Clico em **Excluir**, confirmo…" *(confirme)* "…e ela sumiu da lista e das estatísticas. É um **DELETE** no banco, e o histórico dela é apagado junto, automaticamente, por causa do **ON DELETE CASCADE**."

*(volte para o PowerPoint com Alt+Tab e vá para o slide 8)*

**[Slide 8 — Segurança]**
> "Agora, segurança. Primeiro: a senha **nunca** é guardada como a pessoa digitou. A gente guarda um **hash**, um código que não dá para desfazer. Se alguém roubar o banco, não vê as senhas."
> "Segundo: **permissões**. Qualquer um pode ver e buscar; para adicionar precisa estar logado; e só o **autor** ou a **prefeitura** podem editar e apagar. E quem confere isso é o **servidor**, não só o botão na tela."
> "Terceiro: proteção contra **SQL Injection**. O texto que o usuário digita nunca vira comando SQL, porque usamos parâmetros, esses pontos de interrogação."

**[Slide 9 — Hospedagem]**
> "E o site está na **internet**: o código fica no **GitHub**, o servidor roda no **Render** e o banco é um **PostgreSQL no Supabase**. Os dados ficam salvos mesmo se o servidor reiniciar."
> "Quem quiser pode abrir agora no celular: é só apontar a câmera para esse **QR code**." *(espere uns segundos)*

**Passagem:**
> "Para fechar, volto para o **Willian**."

---

### 👤 WILLIAN — Encerramento (~1 min)
**Slides 10 e 11**

**[Slide 10 — Resumo / próximos passos]**
> "Resumindo: o Alô Cidadão tem as **quatro operações**, adicionar, buscar, atualizar e remover, funcionando num **banco de dados com cinco tabelas relacionadas**, com login, histórico, mapa e painel da prefeitura."
> "Como próximos passos, a gente pensou em **enviar a denúncia direto para a prefeitura por e-mail**, **notificar** quem apoiou quando a situação mudar, e um **app de celular**."

**[Slide 11 — Obrigado]**
> "É isso. Obrigado pela atenção. Estamos abertos a perguntas."

**Na hora das perguntas:** quem souber responde. Regra combinada: **banco e tecnologias → Willian**, **telas e design → Enzo**, **código, segurança e hospedagem → Arthur**. Se ninguém souber: *"Boa pergunta. Não implementamos isso ainda, mas seria feito assim…"*

---

## 8. Perguntas que o professor pode fazer

**Onde ficam os dados?** No computador, no arquivo `banco/alocidadao.db` (SQLite). Na internet, num PostgreSQL no Supabase. Nos dois casos ficam salvos mesmo se fechar o navegador.

**Por que dois bancos?** O SQLite é prático para desenvolver e apresentar, porque não precisa instalar nada. O PostgreSQL é o banco "de verdade" para a internet. Como os dois falam SQL, o mesmo código funciona nos dois; o `conexao.js` só ajusta uma diferença (os parâmetros `?` viram `$1, $2` no Postgres).

**Qual a diferença entre PUT e PATCH?** O PUT atualiza a denúncia inteira (o formulário de edição). O PATCH atualiza só uma parte (no painel, só a situação).

**O que é uma API?** É o conjunto de endereços que o servidor atende. Cada operação tem um: `POST` adiciona, `GET` busca, `PUT` atualiza, `DELETE` remove.

**Como sabem quem está logado?** Pelo cookie de sessão assinado. O servidor confere a assinatura em cada pedido.

**O que acontece se eu apagar uma cidade que tem denúncias?** O banco não deixa, por causa da chave estrangeira. Isso se chama integridade referencial.

**E se apagarem um usuário?** As denúncias dele continuam, com `usuario_id` vazio (`ON DELETE SET NULL`). O histórico de uma denúncia apagada some junto com ela (`CASCADE`).

**Por que guardar o histórico numa tabela separada?** Porque uma denúncia tem **várias** atualizações (relação 1 para N). Numa coluna só, a gente perderia as anteriores.

**O que é hash de senha?** Uma "impressão digital" da senha que não dá para reverter. No login, calculamos de novo e comparamos. Usamos scrypt, que é lento de propósito para dificultar que alguém fique testando senhas.

**Qualquer um pode virar prefeitura?** Não. O cadastro sempre cria a conta como `cidadao`. A conta da prefeitura é criada pelo próprio sistema, com a senha definida por quem hospeda.

---

## 9. Hospedagem (resumo)

O site já está no ar:
- **Site:** https://alo-cidadao.onrender.com
- **Código:** https://github.com/0lpz/alo-cidadao (depois de enviar código novo, abra o serviço no Render e clique em **Manual Deploy → Deploy latest commit**)
- **Banco:** PostgreSQL no Supabase (projeto `alo-cidadao`, região São Paulo)
- **Servidor:** Render (serviço `alo-cidadao`; a variável `DATABASE_URL` liga o site ao Supabase)

O passo a passo para montar tudo do zero está no **README.md**.

O Render grátis "dorme" depois de 15 minutos sem visitas: abram o site **5 minutos antes** de apresentar.

---

## 10. Glossário

| Termo | Significado |
|---|---|
| **Front-end / Back-end** | O que roda no navegador / o que roda no servidor. |
| **SQL** | Linguagem para criar tabelas e ler/gravar dados. |
| **SQLite / PostgreSQL** | Dois bancos de dados SQL: um em arquivo, outro servidor completo. |
| **CRUD** | Create, Read, Update, Delete = Adicionar, Buscar, Atualizar, Remover. |
| **PK / FK** | Chave primária / chave estrangeira. |
| **JOIN** | Junta linhas de tabelas relacionadas. |
| **CASCADE** | Apaga automaticamente os registros ligados. |
| **API / rota** | Endereço que o servidor atende, ex.: `GET /api/denuncias`. |
| **JSON** | Formato de texto usado para trocar dados. |
| **Hash** | Código irreversível gerado a partir da senha. |
| **Cookie de sessão** | "Crachá" que o navegador guarda depois do login. |
| **Deploy / hospedagem** | Colocar o site na internet. |
