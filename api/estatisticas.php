<?php
/* api/estatisticas.php — números do Início, Estatísticas e Painel (COUNT + GROUP BY)
   GET api/estatisticas.php */
require_once __DIR__ . '/_comum.php';

$numero = fn($sql) => (int) uma($sql)['n'];
$lista  = fn($sql) => array_map('numeros', todas($sql));

responder(200, [
    'total'        => $numero('SELECT COUNT(*) AS n FROM denuncias'),
    'solucionadas' => $numero("SELECT COUNT(*) AS n FROM denuncias WHERE situacao = 'Solucionada'"),
    'cidades'      => $numero('SELECT COUNT(DISTINCT cidade_id) AS n FROM denuncias'),
    'usuarios'     => $numero("SELECT COUNT(*) AS n FROM usuarios WHERE papel = 'cidadao'"),
    'porCidade'    => $lista('SELECT ci.nome, COUNT(*) AS total FROM denuncias d
                                JOIN cidades ci ON ci.id = d.cidade_id
                               GROUP BY ci.id, ci.nome ORDER BY total DESC, ci.nome LIMIT 10'),
    'porCategoria' => $lista('SELECT ca.nome, ca.cor, COUNT(*) AS total FROM denuncias d
                                JOIN categorias ca ON ca.id = d.categoria_id
                               GROUP BY ca.id, ca.nome, ca.cor ORDER BY total DESC'),
    'porSituacao'  => $lista('SELECT situacao AS nome, COUNT(*) AS total FROM denuncias
                               GROUP BY situacao ORDER BY total DESC'),
]);
