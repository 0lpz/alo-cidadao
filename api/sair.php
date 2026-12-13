<?php
/* api/sair.php — logout: apaga a sessão
   POST api/sair.php */
require_once __DIR__ . '/_comum.php';

$_SESSION = [];
session_destroy();
setcookie('sessao', '', ['expires' => time() - 3600, 'path' => '/']);
responder(200, ['ok' => true]);
