<?php
/* =========================================================
   api/_comum.php — o que TODOS os arquivos da API usam
   ---------------------------------------------------------
   • liga o banco (banco/conexao.php)
   • responde em JSON
   • lê os dados que a página mandou
   • sessão: quem está logado
   (O "_" no nome quer dizer: não é chamado direto pelo site.)
   ========================================================= */

require_once __DIR__ . '/../banco/conexao.php';

// Avisos do PHP vão para o log, nunca para a resposta (senão estragam o JSON)
ini_set('display_errors', '0');

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');

/* Qualquer erro inesperado vira uma resposta 500 em JSON */
set_exception_handler(function ($erro) {
    error_log((string) $erro);
    responder(500, ['erro' => 'Erro interno no servidor.']);
});

/* Responde em JSON e encerra o PHP */
function responder($status, $dados) {
    http_response_code($status);
    echo json_encode($dados, JSON_UNESCAPED_UNICODE);
    exit;
}

/* Método HTTP do pedido: GET, POST, PUT, PATCH ou DELETE */
function metodo() {
    return $_SERVER['REQUEST_METHOD'];
}

/* Lê o corpo do pedido (JSON) e devolve como array */
function lerCorpo() {
    $texto = file_get_contents('php://input');
    if ($texto === '' || $texto === false) return [];
    $dados = json_decode($texto, true);
    if (!is_array($dados)) responder(400, ['erro' => 'JSON inválido.']);
    return $dados;
}

/* Pedidos que mudam dados precisam vir em JSON, do nosso próprio site
   (proteção contra CSRF: outro site não consegue mandar JSON em seu nome) */
if (metodo() !== 'GET' && stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') === false) {
    responder(415, ['erro' => 'Envie os dados em JSON.']);
}

/* ---------- Sessão (login) ----------
   O PHP guarda no servidor quem está logado ($_SESSION) e manda ao navegador
   só um cookie com o número da sessão. */
$https = ($_SERVER['HTTPS'] ?? '') === 'on' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
ini_set('session.gc_maxlifetime', (string) (7 * 24 * 60 * 60));
session_name('sessao');
// Cookie num formato que o PHP não aceita (ex.: de uma versão antiga do site)? Descarta.
if (isset($_COOKIE['sessao']) && !preg_match('/^[A-Za-z0-9,-]{1,128}$/', $_COOKIE['sessao'])) {
    unset($_COOKIE['sessao']);
}
session_set_cookie_params([
    'lifetime' => 7 * 24 * 60 * 60,   // 7 dias
    'path'     => '/',
    'httponly' => true,               // o JavaScript da página não consegue ler o cookie
    'samesite' => 'Lax',
    'secure'   => $https,
]);
session_start();

/* Devolve o usuário logado (id, nome, email, papel) ou null */
function usuarioLogado() {
    if (empty($_SESSION['usuario_id'])) return null;
    $u = uma('SELECT id, nome, email, papel FROM usuarios WHERE id = ?', [$_SESSION['usuario_id']]);
    if ($u) $u['id'] = (int) $u['id'];
    return $u;
}

/* Data e hora agora, no fuso da Bahia: "2026-12-13 19:33:04" */
function agora() {
    return (new DateTime('now', new DateTimeZone('America/Bahia')))->format('Y-m-d H:i:s');
}

/* Os bancos às vezes devolvem números como texto ("7").
   Aqui garantimos que id, apoios, latitude... saiam como número no JSON. */
function numeros($linha) {
    foreach (['id', 'cidade_id', 'categoria_id', 'usuario_id', 'apoios', 'total'] as $c) {
        if (isset($linha[$c])) $linha[$c] = (int) $linha[$c];
    }
    foreach (['latitude', 'longitude'] as $c) {
        if (isset($linha[$c])) $linha[$c] = (float) $linha[$c];
    }
    return $linha;
}
