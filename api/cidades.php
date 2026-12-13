<?php
/* api/cidades.php — lista das 417 cidades (para os campos de escolha e o mapa)
   GET api/cidades.php */
require_once __DIR__ . '/_comum.php';

$cidades = array_map('numeros', todas('SELECT id, nome, latitude, longitude FROM cidades'));
// Ordena pelo nome ignorando acentos ("Água Fria" fica no A)
$semAcento = fn($t) => strtr(mb_strtolower($t), ['á'=>'a','à'=>'a','â'=>'a','ã'=>'a','é'=>'e','ê'=>'e','í'=>'i','ó'=>'o','ô'=>'o','õ'=>'o','ú'=>'u','ü'=>'u','ç'=>'c']);
usort($cidades, fn($a, $b) => strcmp($semAcento($a['nome']), $semAcento($b['nome'])));
responder(200, $cidades);
