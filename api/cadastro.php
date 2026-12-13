<?php
/* =========================================================
   api/cadastro.php — criar conta
   POST api/cadastro.php   { "nome": "...", "email": "...", "senha": "..." }
   A senha é guardada como HASH (password_hash), nunca pura.
   ========================================================= */
require_once __DIR__ . '/_comum.php';

if (metodo() !== 'POST') responder(405, ['erro' => 'Use POST.']);
$dados = lerCorpo();
$nome  = trim((string) ($dados['nome'] ?? ''));
$email = strtolower(trim((string) ($dados['email'] ?? '')));
$senha = (string) ($dados['senha'] ?? '');

if (mb_strlen($nome) < 2) responder(400, ['erro' => 'Informe seu nome.']);
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) responder(400, ['erro' => 'E-mail inválido.']);
if (strlen($senha) < 6) responder(400, ['erro' => 'A senha precisa ter pelo menos 6 caracteres.']);
if (uma('SELECT id FROM usuarios WHERE email = ?', [$email])) responder(400, ['erro' => 'Este e-mail já está cadastrado.']);

$id = inserir("INSERT INTO usuarios (nome, email, senha_hash, papel, criado_em) VALUES (?, ?, ?, 'cidadao', ?)",
    [$nome, $email, password_hash($senha, PASSWORD_DEFAULT), agora()]);

session_regenerate_id(true);       // sessão nova ao entrar
$_SESSION['usuario_id'] = $id;     // já fica logado
responder(201, ['usuario' => ['id' => $id, 'nome' => $nome, 'email' => $email, 'papel' => 'cidadao']]);
