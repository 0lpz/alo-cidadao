<?php
/* =========================================================
   api/denuncias.php — o CRUD das denúncias
   ---------------------------------------------------------
   BUSCAR     GET    api/denuncias.php?cidade_id=1&busca=buraco   (lista)
              GET    api/denuncias.php?id=5                       (uma, com histórico)
   ADICIONAR  POST   api/denuncias.php                            (precisa estar logado)
   ATUALIZAR  PUT    api/denuncias.php?id=5                       (autor ou prefeitura)
   REMOVER    DELETE api/denuncias.php?id=5                       (autor ou prefeitura)
   As funções com o SQL estão em api/_crud.php.
   ========================================================= */

require_once __DIR__ . '/_crud.php';

$usuario = usuarioLogado();
$id = isset($_GET['id']) ? (int) $_GET['id'] : null;

// ---- BUSCAR a lista (com filtros) ----
if (metodo() === 'GET' && $id === null) {
    responder(200, buscarDenuncias($_GET, $usuario));
}

// ---- ADICIONAR ----
if (metodo() === 'POST' && $id === null) {
    if (!$usuario) responder(401, ['erro' => 'Entre na sua conta para registrar uma denúncia.']);
    $dados = lerCorpo();
    $erro = validarDenuncia($dados, false);
    if ($erro) responder(400, ['erro' => $erro]);
    responder(201, comPermissao($usuario, adicionarDenuncia($dados, $usuario)));   // 201 = criado
}

// Daqui para baixo é sobre UMA denúncia: ela precisa existir
$denuncia = $id ? buscarDenunciaPorId($id) : null;
if (!$denuncia) responder(404, ['erro' => 'Denúncia não encontrada.']);
$denuncia = numeros($denuncia);

// ---- BUSCAR uma, com o histórico ----
if (metodo() === 'GET') {
    $resposta = comPermissao($usuario, $denuncia);
    $resposta['historico'] = buscarHistorico($id);
    responder(200, $resposta);
}

// Para alterar: precisa estar logado e ser o autor ou a prefeitura
if (!$usuario) responder(401, ['erro' => 'Entre na sua conta.']);
if (!podeEditar($usuario, $denuncia)) responder(403, ['erro' => 'Só quem registrou a denúncia ou a prefeitura pode alterá-la.']);

// ---- ATUALIZAR ----
if (metodo() === 'PUT') {
    $dados = lerCorpo();
    $erro = validarDenuncia($dados, true);
    if ($erro) responder(400, ['erro' => $erro]);
    responder(200, comPermissao($usuario, atualizarDenuncia($id, $dados, $usuario, $denuncia)));
}

// ---- REMOVER ----
if (metodo() === 'DELETE') {
    removerDenuncia($id);
    responder(200, ['mensagem' => 'Denúncia removida.']);
}

responder(405, ['erro' => 'Método não permitido.']);
