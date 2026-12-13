<?php
/* api/eu.php — quem está logado agora? (ou null)
   GET api/eu.php */
require_once __DIR__ . '/_comum.php';

responder(200, ['usuario' => usuarioLogado()]);
