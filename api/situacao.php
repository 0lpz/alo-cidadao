<?php
/* =========================================================
   api/situacao.php — muda só a SITUAÇÃO (painel da prefeitura)
   PATCH api/situacao.php?id=5   { "situacao": "Em andamento", "observacao": "..." }
   É um ATUALIZAR (UPDATE) que mexe só na situação e grava no histórico.
   ========================================================= */

require_once __DIR__ . '/_crud.php';

if (metodo() !== 'PATCH') responder(405, ['erro' => 'Use PATCH.']);
$usuario = usuarioLogado();
$id = (int) ($_GET['id'] ?? 0);
$denuncia = $id ? buscarDenunciaPorId($id) : null;
if (!$denuncia) responder(404, ['erro' => 'Denúncia não encontrada.']);
$denuncia = numeros($denuncia);

if (!$usuario) responder(401, ['erro' => 'Entre na sua conta.']);
if (!podeEditar($usuario, $denuncia)) responder(403, ['erro' => 'Só quem registrou a denúncia ou a prefeitura pode alterá-la.']);

$corpo = lerCorpo();
$situacao = $corpo['situacao'] ?? '';
if (!in_array($situacao, SITUACOES, true)) responder(400, ['erro' => 'Situação inválida.']);

$dados = $denuncia;                          // mantém título, descrição, cidade...
$dados['situacao'] = $situacao;              // ...e troca só a situação
$dados['observacao'] = isset($corpo['observacao']) && is_string($corpo['observacao']) ? mb_substr(trim($corpo['observacao']), 0, 500) : '';
responder(200, comPermissao($usuario, atualizarDenuncia($id, $dados, $usuario, $denuncia)));
