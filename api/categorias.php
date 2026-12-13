<?php
/* api/categorias.php — os 9 tipos de problema
   GET api/categorias.php */
require_once __DIR__ . '/_comum.php';

responder(200, array_map('numeros', todas('SELECT id, nome, cor FROM categorias ORDER BY id')));
