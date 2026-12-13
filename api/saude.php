<?php
/* api/saude.php — teste rápido: o PHP está rodando e o banco conecta?
   GET api/saude.php */
require_once __DIR__ . '/_comum.php';

uma('SELECT 1 AS ok');
responder(200, ['ok' => true, 'banco' => ehPostgres() ? 'PostgreSQL (internet)' : 'MySQL', 'php' => PHP_VERSION]);
