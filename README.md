# Alô Cidadão

Plataforma para registrar e acompanhar **denúncias de problemas públicos** (buracos, iluminação, esgoto, lixo...) nas cidades da Bahia. É inspirada no ReclameAqui.

Projeto acadêmico de **Willian, Enzo e Arthur**, feito a partir do site criado pelo Enzo Rafael.

**Tecnologias:** PHP 8 + MySQL (XAMPP) no computador · HTML, CSS e JavaScript nas páginas · PostgreSQL (Supabase) quando está na internet.

> **Para entender o código** (como o banco conecta, o que faz cada arquivo, perguntas do professor): leia o [COMO_FUNCIONA.md](COMO_FUNCIONA.md). Sobre o banco de dados: [BANCO_DE_DADOS.md](BANCO_DE_DADOS.md).

**O que o site faz:** cadastro e login de moradores; as 4 operações (adicionar, buscar, atualizar e remover denúncias); histórico de atualizações de cada denúncia; mapa geral; estatísticas; painel da prefeitura.

---

## Rodar no computador (XAMPP)

1. Instale o **XAMPP**: https://www.apachefriends.org (versão com PHP 8).
2. Copie a pasta **`alo-cidadao`** para dentro de **`C:\xampp\htdocs\`**.
   Fica assim: `C:\xampp\htdocs\alo-cidadao\index.html`
3. Abra o **XAMPP Control Panel** e clique em **Start** no **Apache** e no **MySQL**.
4. No navegador, abra **http://localhost/alo-cidadao**

Pronto. Na primeira visita o PHP **cria sozinho** o banco `alo_cidadao` no MySQL, as 5 tabelas, as 417 cidades, as categorias e 20 denúncias de exemplo.

- **Conta da prefeitura (só no computador):** `prefeitura@alocidadao.com` / `prefeitura123`
- **Ver as tabelas:** http://localhost/phpmyadmin → banco **alo_cidadao** (lado esquerdo).
- **Voltar o banco ao início:** no phpMyAdmin, apague o banco `alo_cidadao` (aba *Operações → Apagar o banco de dados*) e abra o site de novo.
- **Testar se o PHP e o banco estão funcionando:** http://localhost/alo-cidadao/api/saude.php

> O MySQL do XAMPP usa o usuário `root` sem senha. Se o seu tiver senha, mude em `banco/conexao.php` (linha `DB_SENHA`).

> **Não abra o `index.html` com dois cliques.** As páginas precisam do PHP, e o PHP só roda pelo Apache (`http://localhost/...`).

---

## Na internet (Render + Supabase)

Site no ar: **https://alo-cidadao.onrender.com**

O mesmo código usa **PostgreSQL** quando existe a variável `DATABASE_URL`, e **MySQL** quando ela não existe.

- **Render** roda o PHP com Apache (arquivo `Dockerfile`, que usa a imagem oficial `php:8.2-apache`).
- **Supabase** guarda o banco (PostgreSQL). As tabelas são criadas sozinhas na primeira vez.
- No Render, em **Environment**, ficam `DATABASE_URL` (conexão do Supabase, pelo *Session pooler*), `ADMIN_EMAIL` e `ADMIN_SENHA`.
- **Para atualizar o site** depois de enviar código novo ao GitHub: abra o serviço no Render e clique em **Manual Deploy → Deploy latest commit**.

**Plano grátis do Render:** quando o site fica 15 minutos sem visitas, ele "dorme". A primeira visita depois disso demora uns 50 segundos. **Abram o site uns 5 minutos antes de apresentar.**

---

## Estrutura

```
alo-cidadao/
├── index.html  denuncias.html  denuncia.html  nova-denuncia.html   ← as páginas
├── mapa.html  estatisticas.html  entrar.html  painel.html  contato.html
├── app.js       ← JavaScript comum (chama os arquivos PHP com fetch)
├── style.css    logo.png    vendor/leaflet/ (mapa)
├── api/         ← o back-end: cada arquivo PHP responde a uma ação
│   ├── _comum.php       ← liga o banco, responde em JSON, sessão (login)
│   ├── _crud.php        ← as 4 operações com SQL (INSERT, SELECT, UPDATE, DELETE)
│   ├── denuncias.php    ← adicionar / buscar / atualizar / remover
│   ├── situacao.php  apoio.php
│   ├── cadastro.php  entrar.php  sair.php  eu.php
│   └── cidades.php  categorias.php  estatisticas.php  saude.php
├── banco/
│   ├── conexao.php          ← conecta no MySQL (XAMPP) ou PostgreSQL (internet) com PDO
│   ├── schema.mysql.sql     ← criação das 5 tabelas (MySQL)
│   ├── schema.postgres.sql  ← as mesmas tabelas (PostgreSQL)
│   ├── popular.php          ← dados iniciais
│   └── cidades.json         ← 417 cidades da Bahia
├── Dockerfile  render.yaml  ← hospedagem na internet
└── .htaccess                ← proteções do Apache
```

## API (arquivos PHP)

| Operação | Pedido | SQL |
|---|---|---|
| **ADICIONAR** | `POST api/denuncias.php` | `INSERT INTO denuncias ...` |
| **BUSCAR** | `GET api/denuncias.php?cidade_id=&categoria_id=&situacao=&busca=&minhas=` | `SELECT ... JOIN ... WHERE ...` |
| **BUSCAR uma** | `GET api/denuncias.php?id=5` (inclui o histórico) | `SELECT ... WHERE id = ?` |
| **ATUALIZAR** | `PUT api/denuncias.php?id=5` | `UPDATE denuncias SET ...` + `INSERT INTO historico` |
| **REMOVER** | `DELETE api/denuncias.php?id=5` | `DELETE FROM denuncias WHERE id = ?` |
| Situação (painel) | `PATCH api/situacao.php?id=5` | `UPDATE` + `INSERT INTO historico` |
| Apoiar | `POST api/apoio.php?id=5` | `UPDATE denuncias SET apoios = ...` |
| Conta | `api/cadastro.php`, `api/entrar.php`, `api/sair.php`, `api/eu.php` | `usuarios` |
| Listas | `api/cidades.php`, `api/categorias.php`, `api/estatisticas.php`, `api/saude.php` | `SELECT`, `COUNT ... GROUP BY` |
