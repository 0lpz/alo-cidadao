<?php
/* =========================================================
   api/_crud.php — AS QUATRO OPERAÇÕES (CRUD) da tabela DENÚNCIAS
   ---------------------------------------------------------
     ADICIONAR  (Create) -> adicionarDenuncia()  -> INSERT
     BUSCAR     (Read)   -> buscarDenuncias()    -> SELECT
     ATUALIZAR  (Update) -> atualizarDenuncia()  -> UPDATE
     REMOVER    (Delete) -> removerDenuncia()    -> DELETE
   Quem chama estas funções é o api/denuncias.php.
   ========================================================= */

require_once __DIR__ . '/_comum.php';

const SITUACOES = ['Aberta', 'Em andamento', 'Solucionada'];

/* Consulta base: junta (JOIN) as tabelas para trazer, junto com a
   denúncia, o NOME da cidade e o NOME/COR da categoria. */
const SELECT_DENUNCIAS = "
  SELECT d.id, d.titulo, d.descricao, d.endereco, d.nome_denunciante, d.usuario_id,
         d.situacao, d.apoios, d.latitude, d.longitude, d.foto,
         d.criada_em, d.atualizada_em,
         d.cidade_id,    ci.nome AS cidade,
         d.categoria_id, ca.nome AS categoria, ca.cor AS categoria_cor
    FROM denuncias d
    JOIN cidades    ci ON ci.id = d.cidade_id
    JOIN categorias ca ON ca.id = d.categoria_id";

/* Quem pode editar/apagar: o autor da denúncia ou a prefeitura. */
function podeEditar($usuario, $denuncia) {
    return $usuario && ($usuario['papel'] === 'prefeitura' || $usuario['id'] === $denuncia['usuario_id']);
}

/* Acrescenta "pode_editar" para a página saber se mostra os botões */
function comPermissao($usuario, $denuncia) {
    $denuncia = numeros($denuncia);
    $denuncia['pode_editar'] = podeEditar($usuario, $denuncia);
    return $denuncia;
}

/* ---------- BUSCAR (Read): lista com filtros opcionais ---------- */
function buscarDenuncias($filtros, $usuario) {
    $condicoes = [];
    $valores = [];

    if (!empty($filtros['cidade_id']))    { $condicoes[] = 'd.cidade_id = ?';    $valores[] = (int) $filtros['cidade_id']; }
    if (!empty($filtros['categoria_id'])) { $condicoes[] = 'd.categoria_id = ?'; $valores[] = (int) $filtros['categoria_id']; }
    if (!empty($filtros['situacao']))     { $condicoes[] = 'd.situacao = ?';     $valores[] = $filtros['situacao']; }
    if (!empty($filtros['minhas']) && $usuario) { $condicoes[] = 'd.usuario_id = ?'; $valores[] = $usuario['id']; }
    if (!empty($filtros['busca'])) {
        $condicoes[] = '(LOWER(d.titulo) LIKE ? OR LOWER(d.descricao) LIKE ? OR LOWER(d.endereco) LIKE ?)';
        $termo = '%' . mb_strtolower($filtros['busca']) . '%';
        array_push($valores, $termo, $termo, $termo);
    }

    $where = $condicoes ? ' WHERE ' . implode(' AND ', $condicoes) : '';
    $ordem = ($filtros['ordem'] ?? '') === 'recentes' ? 'd.id DESC' : 'd.apoios DESC, d.id DESC';
    // Os "?" são preenchidos pelo banco: isso evita SQL Injection.
    $lista = todas(SELECT_DENUNCIAS . $where . " ORDER BY $ordem", $valores);
    return array_map(fn($d) => comPermissao($usuario, $d), $lista);
}

function buscarDenunciaPorId($id) {
    return uma(SELECT_DENUNCIAS . ' WHERE d.id = ?', [$id]);
}

function buscarHistorico($id) {
    return todas('SELECT autor, situacao, observacao, criado_em FROM historico WHERE denuncia_id = ? ORDER BY id', [$id]);
}

/* ---------- ADICIONAR (Create) ---------- */
function adicionarDenuncia($dados, $usuario) {
    $momento = agora();
    $id = inserir('INSERT INTO denuncias (titulo, descricao, endereco, nome_denunciante, usuario_id, cidade_id, categoria_id,
                                          latitude, longitude, foto, criada_em, atualizada_em)
                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [$dados['titulo'], $dados['descricao'], $dados['endereco'], $usuario['nome'], $usuario['id'],
         $dados['cidade_id'], $dados['categoria_id'], $dados['latitude'], $dados['longitude'], $dados['foto'],
         $momento, $momento]);

    registrarHistorico($id, $usuario, 'Aberta', 'Denúncia registrada.');
    return buscarDenunciaPorId($id);
}

/* ---------- ATUALIZAR (Update) ---------- */
function atualizarDenuncia($id, $dados, $usuario, $anterior) {
    executar('UPDATE denuncias
                 SET titulo = ?, descricao = ?, endereco = ?, cidade_id = ?, categoria_id = ?,
                     situacao = ?, atualizada_em = ?
               WHERE id = ?',
        [$dados['titulo'], $dados['descricao'], $dados['endereco'], $dados['cidade_id'], $dados['categoria_id'],
         $dados['situacao'], agora(), $id]);

    // Toda mudança de situação (ou observação escrita) entra no histórico
    if ($dados['situacao'] !== $anterior['situacao'] || $dados['observacao'] !== '') {
        registrarHistorico($id, $usuario, $dados['situacao'],
            $dados['observacao'] !== '' ? $dados['observacao'] : 'Situação alterada para "' . $dados['situacao'] . '".');
    }
    return buscarDenunciaPorId($id);
}

/* ---------- REMOVER (Delete) ---------- */
function removerDenuncia($id) {
    // O histórico é apagado junto automaticamente (ON DELETE CASCADE)
    return executar('DELETE FROM denuncias WHERE id = ?', [$id]) > 0;
}

function registrarHistorico($denunciaId, $usuario, $situacao, $observacao) {
    executar('INSERT INTO historico (denuncia_id, usuario_id, autor, situacao, observacao, criado_em) VALUES (?, ?, ?, ?, ?, ?)',
        [$denunciaId, $usuario['id'], $usuario['nome'], $situacao, $observacao, agora()]);
}

/* Extra: apoiar / retirar apoio (botão ▲) */
function alterarApoio($id, $delta) {
    executar('UPDATE denuncias SET apoios = CASE WHEN apoios + ? < 0 THEN 0 ELSE apoios + ? END WHERE id = ?', [$delta, $delta, $id]);
    return buscarDenunciaPorId($id);
}

/* Confere se os dados do formulário estão completos e válidos.
   Devolve uma mensagem de erro, ou null se estiver tudo certo.
   ($dados é passado por referência (&) para já sair "limpo".) */
function validarDenuncia(&$dados, $ehAtualizacao) {
    foreach (['titulo', 'descricao', 'endereco'] as $campo) {
        if (!isset($dados[$campo]) || !is_string($dados[$campo]) || trim($dados[$campo]) === '') return "O campo \"$campo\" é obrigatório.";
        $dados[$campo] = trim($dados[$campo]);
    }
    if (mb_strlen($dados['titulo']) > 150) return 'O título pode ter no máximo 150 caracteres.';
    if (mb_strlen($dados['descricao']) > 3000) return 'A descrição pode ter no máximo 3000 caracteres.';
    $dados['cidade_id'] = (int) ($dados['cidade_id'] ?? 0);
    $dados['categoria_id'] = (int) ($dados['categoria_id'] ?? 0);
    if (!uma('SELECT id FROM cidades WHERE id = ?', [$dados['cidade_id']])) return 'Escolha uma cidade válida.';
    if (!uma('SELECT id FROM categorias WHERE id = ?', [$dados['categoria_id']])) return 'Escolha uma categoria válida.';
    if ($ehAtualizacao && !in_array($dados['situacao'] ?? '', SITUACOES, true)) return 'Situação inválida.';
    $dados['observacao'] = isset($dados['observacao']) && is_string($dados['observacao']) ? mb_substr(trim($dados['observacao']), 0, 500) : '';
    $dados['latitude']  = isset($dados['latitude'])  && is_numeric($dados['latitude'])  ? (float) $dados['latitude']  : null;
    $dados['longitude'] = isset($dados['longitude']) && is_numeric($dados['longitude']) ? (float) $dados['longitude'] : null;
    $dados['foto'] = isset($dados['foto']) && is_string($dados['foto']) && preg_match('#^data:image/(jpeg|png|webp);base64,#', $dados['foto']) ? $dados['foto'] : null;
    return null;
}
