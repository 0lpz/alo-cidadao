<?php
/* =========================================================
   api/entrar.php — login
   POST api/entrar.php   { "email": "...", "senha": "..." }
   Confere a senha com password_verify e guarda o id na sessão.
   ========================================================= */
require_once __DIR__ . '/_comum.php';

if (metodo() !== 'POST') responder(405, ['erro' => 'Use POST.']);

/* Limite contra "chutar" senhas: 10 tentativas a cada 15 minutos por IP */
$ip = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '')[0];
$arquivoTentativas = sys_get_temp_dir() . '/alo_login_' . md5(trim($ip)) . '.json';
$t = is_file($arquivoTentativas) ? json_decode(file_get_contents($arquivoTentativas), true) : null;
if (!$t || time() - $t['desde'] > 15 * 60) $t = ['quantidade' => 0, 'desde' => time()];
$t['quantidade']++;
file_put_contents($arquivoTentativas, json_encode($t));
if ($t['quantidade'] > 10) responder(429, ['erro' => 'Muitas tentativas. Espere 15 minutos.']);

$dados = lerCorpo();
$email = strtolower(trim((string) ($dados['email'] ?? '')));
$linha = uma('SELECT id, nome, email, papel, senha_hash FROM usuarios WHERE email = ?', [$email]);

if (!$linha || !password_verify((string) ($dados['senha'] ?? ''), $linha['senha_hash'])) {
    responder(401, ['erro' => 'E-mail ou senha incorretos.']);
}

@unlink($arquivoTentativas);                 // acertou: zera as tentativas
session_regenerate_id(true);
$_SESSION['usuario_id'] = (int) $linha['id'];
unset($linha['senha_hash']);                 // o hash nunca sai do servidor
$linha['id'] = (int) $linha['id'];
responder(200, ['usuario' => $linha]);
