<?php
/* =========================================================
   banco/conexao.php — a LIGAÇÃO entre o PHP e o banco de dados
   ---------------------------------------------------------
   Usa o PDO, a forma padrão do PHP de falar com bancos.

   • No computador (XAMPP)  -> MySQL, banco "alo_cidadao"
   • Na internet (Render)   -> PostgreSQL no Supabase
                               (usado quando existe a variável DATABASE_URL)

   Os dois falam SQL. Este arquivo oferece sempre as mesmas funções
   para o resto do código:
       todas($sql, $valores)    -> lista de linhas   (SELECT)
       uma($sql, $valores)      -> uma linha ou null (SELECT ... WHERE id = ?)
       executar($sql, $valores) -> nº de linhas alteradas (UPDATE / DELETE)
       inserir($sql, $valores)  -> id da linha nova  (INSERT)
   ========================================================= */

/* ---------- Configuração do MySQL do XAMPP ----------
   No XAMPP o usuário é "root" e a senha é vazia.
   (Dá para trocar com variáveis de ambiente, sem mexer aqui.) */
define('DB_HOST',    getenv('DB_HOST')    ?: 'localhost');
define('DB_PORTA',   getenv('DB_PORTA')   ?: '3306');
define('DB_USUARIO', getenv('DB_USUARIO') ?: 'root');
define('DB_SENHA',   getenv('DB_SENHA') !== false ? getenv('DB_SENHA') : '');
define('DB_NOME',    getenv('DB_NOME')    ?: 'alo_cidadao');

/* Abre a conexão (uma vez por pedido) e devolve o objeto PDO. */
function conectar() {
    static $pdo = null;
    if ($pdo !== null) return $pdo;

    $opcoes = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // erro no SQL vira exceção
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // cada linha vem como array ['coluna' => valor]
        PDO::ATTR_EMULATE_PREPARES   => false,                  // o "?" é tratado pelo próprio banco
    ];

    $url = getenv('DATABASE_URL');
    if ($url) {
        // ----- PostgreSQL (Supabase) -----
        // DATABASE_URL = postgresql://usuario:senha@servidor:5432/postgres
        $p = parse_url($url);
        // Na internet a conexão é criptografada (SSL); num PostgreSQL do próprio computador, não.
        $local = in_array($p['host'], ['localhost', '127.0.0.1'], true);
        $dsn = sprintf('pgsql:host=%s;port=%s;dbname=%s;sslmode=%s',
            $p['host'], $p['port'] ?? 5432, ltrim($p['path'] ?? '/postgres', '/'), $local ? 'disable' : 'require');
        $pdo = new PDO($dsn, urldecode($p['user']), urldecode($p['pass']), $opcoes);
    } else {
        // ----- MySQL (XAMPP) -----
        $pdo = new PDO('mysql:host=' . DB_HOST . ';port=' . DB_PORTA . ';charset=utf8mb4',
            DB_USUARIO, DB_SENHA, $opcoes);
        // Cria o banco na 1ª vez (não precisa criar no phpMyAdmin)
        $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NOME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        $pdo->exec('USE `' . DB_NOME . '`');
    }

    prepararBanco($pdo);
    return $pdo;
}

function ehPostgres() {
    return conectar()->getAttribute(PDO::ATTR_DRIVER_NAME) === 'pgsql';
}

/* ---------- As funções que o resto do código usa ---------- */

// SELECT que traz várias linhas
function todas($sql, $valores = []) {
    $consulta = conectar()->prepare($sql);   // prepara o SQL com os "?"
    $consulta->execute($valores);            // o banco encaixa os valores (evita SQL Injection)
    return $consulta->fetchAll();
}

// SELECT que traz uma linha (ou null)
function uma($sql, $valores = []) {
    $consulta = conectar()->prepare($sql);
    $consulta->execute($valores);
    $linha = $consulta->fetch();
    return $linha === false ? null : $linha;
}

// UPDATE ou DELETE: devolve quantas linhas mudaram
function executar($sql, $valores = []) {
    $consulta = conectar()->prepare($sql);
    $consulta->execute($valores);
    return $consulta->rowCount();
}

// INSERT: devolve o id criado pelo banco
function inserir($sql, $valores = []) {
    if (ehPostgres()) {
        // No PostgreSQL pedimos o id de volta com RETURNING
        return (int) uma($sql . ' RETURNING id', $valores)['id'];
    }
    executar($sql, $valores);
    return (int) conectar()->lastInsertId();   // no MySQL: o último AUTO_INCREMENT
}

/* ---------- Primeira vez: cria as tabelas e os dados iniciais ---------- */
function prepararBanco($pdo) {
    try {
        $pdo->query('SELECT 1 FROM cidades LIMIT 1');   // a tabela já existe? então está pronto
        return;
    } catch (PDOException $e) {
        // não existe ainda: cria tudo abaixo
    }
    $arquivo = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'pgsql' ? 'schema.postgres.sql' : 'schema.mysql.sql';
    $sql = file_get_contents(__DIR__ . '/' . $arquivo);
    $sql = preg_replace('/^\s*--.*$/m', '', $sql);                 // tira os comentários
    foreach (array_filter(array_map('trim', explode(';', $sql))) as $comando) {
        $pdo->exec($comando);                                       // CREATE TABLE ...
    }
    require_once __DIR__ . '/popular.php';
    popularBanco();
}
