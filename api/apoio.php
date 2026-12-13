<?php
/* =========================================================
   api/apoio.php — botão ▲ (apoiar ou retirar o apoio)
   POST api/apoio.php?id=5   { "delta": 1 }  ou  { "delta": -1 }
   ========================================================= */

require_once __DIR__ . '/_crud.php';

if (metodo() !== 'POST') responder(405, ['erro' => 'Use POST.']);
$id = (int) ($_GET['id'] ?? 0);
if (!$id || !buscarDenunciaPorId($id)) responder(404, ['erro' => 'Denúncia não encontrada.']);
$delta = lerCorpo()['delta'] ?? 0;
if ($delta !== 1 && $delta !== -1) responder(400, ['erro' => 'delta deve ser 1 ou -1.']);
responder(200, comPermissao(usuarioLogado(), alterarApoio($id, $delta)));
