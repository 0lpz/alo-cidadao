<?php
/* =========================================================
   banco/popular.php — dados iniciais
   Na primeira vez que o site roda, preenche as tabelas vazias:
   cidades, categorias, a conta da prefeitura e denúncias de exemplo.
   (É chamado pelo banco/conexao.php depois de criar as tabelas.)
   ========================================================= */

const CATEGORIAS = [
  ['Buracos na via', '#F2545B'],
  ['Iluminação pública', '#F5B700'],
  ['Saneamento/Esgoto', '#06A77D'],
  ['Coleta de lixo', '#2E86AB'],
  ['Sinalização', '#B98CE0'],
  ['Calçadas/Acessibilidade', '#E39A4A'],
  ['Abastecimento de água', '#4FA8E0'],
  ['Poda/Árvores', '#7FBF6A'],
  ['Outros', '#9AA7B0'],
];

// [título, descrição, endereço, denunciante, cidade, categoria, situação, apoios, lat, lng, dias atrás, histórico]
const EXEMPLOS = [
  ['Cratera profunda na Av. Paralela sentido Itapuã', 'Buraco com mais de 1 metro de diâmetro causando acidentes com motociclistas há três semanas.', 'Av. Luís Viana Filho, próx. ao shopping', 'Enzo Rafael', 'Salvador', 'Buracos na via', 'Em andamento', 142, -12.9789, -38.4526, 20,
    [['Em andamento', 'Equipe de manutenção vistoriou o local. Reparo previsto para a próxima semana.']]],
  ['Rua inteira sem iluminação no bairro Tomba', 'Cinco postes apagados há mais de um mês. À noite a rua fica totalmente escura e perigosa.', 'Rua Nova, bairro Tomba', 'Arthur', 'Feira de Santana', 'Iluminação pública', 'Aberta', 37, -12.2905, -38.9561, 12,
    []],
  ['Esgoto a céu aberto perto da escola', 'Vazamento de esgoto na porta da escola municipal, com mau cheiro e risco para as crianças.', 'Rua das Flores, 120 — Centro', 'Willian', 'Vitória da Conquista', 'Saneamento/Esgoto', 'Aberta', 58, -14.864, -40.839, 8,
    []],
  ['Lixo acumulado na praça central', 'A coleta não passa há duas semanas e o lixo está se acumulando na praça.', 'Praça Rui Barbosa', 'Maria Souza', 'Ilhéus', 'Coleta de lixo', 'Solucionada', 21, -14.796, -39.048, 30,
    [['Em andamento', 'Caminhão de coleta remanejado para o bairro.'], ['Solucionada', 'Praça limpa e coleta normalizada três vezes por semana.']]],
  ['Semáforo apagado em cruzamento movimentado', 'O semáforo do cruzamento está desligado desde a chuva de domingo. Risco alto de batidas.', 'Av. Olívia Flores com Rua Bahia', 'Carlos Lima', 'Vitória da Conquista', 'Sinalização', 'Aberta', 15, -14.871, -40.83, 3,
    []],
  ['Falta d\'água há 5 dias no bairro', 'Várias ruas do bairro estão sem abastecimento desde segunda-feira, sem aviso prévio.', 'Bairro Jardim Brasil', 'Ana Paula', 'Jequié', 'Abastecimento de água', 'Em andamento', 64, -13.858, -40.082, 5,
    [['Em andamento', 'Embasa informou troca de bomba na estação. Previsão de retorno em 48h.']]],
];

/* Data e hora no fuso da Bahia, "dias" atrás. Ex.: "2026-12-13 10:30:00" */
function dataAtras($dias) {
    $data = new DateTime('now', new DateTimeZone('America/Bahia'));
    $data->modify('-' . (int) $dias . ' days');
    return $data->format('Y-m-d H:i:s');
}

function contar($tabela) {
    return (int) uma("SELECT COUNT(*) AS n FROM $tabela")['n'];
}

function popularBanco() {
    // 417 cidades da Bahia (arquivo cidades.json)
    if (contar('cidades') === 0) {
        $cidades = json_decode(file_get_contents(__DIR__ . '/cidades.json'), true);
        foreach (array_chunk($cidades, 100) as $grupo) {         // de 100 em 100
            $marcadores = implode(', ', array_fill(0, count($grupo), '(?, ?, ?)'));
            $valores = [];
            foreach ($grupo as $c) array_push($valores, $c['nome'], $c['lat'], $c['lng']);
            executar("INSERT INTO cidades (nome, latitude, longitude) VALUES $marcadores", $valores);
        }
    }

    // 9 categorias
    if (contar('categorias') === 0) {
        foreach (CATEGORIAS as [$nome, $cor]) {
            executar('INSERT INTO categorias (nome, cor) VALUES (?, ?)', [$nome, $cor]);
        }
    }

    // Conta da prefeitura (administrador)
    if (!uma("SELECT id FROM usuarios WHERE papel = 'prefeitura'")) {
        $email = strtolower(getenv('ADMIN_EMAIL') ?: 'prefeitura@alocidadao.com');
        // No computador a senha é fácil (para a demonstração); na internet vem da configuração do Render.
        $senha = getenv('ADMIN_SENHA') ?: 'prefeitura123';
        inserir("INSERT INTO usuarios (nome, email, senha_hash, papel, criado_em) VALUES (?, ?, ?, 'prefeitura', ?)",
            ['Prefeitura (administração)', $email, password_hash($senha, PASSWORD_DEFAULT), dataAtras(0)]);
    }

    // 6 denúncias de exemplo, cada uma com o seu histórico
    if (contar('denuncias') === 0) {
        foreach (EXEMPLOS as $e) {
            [$titulo, $descricao, $endereco, $quem, $cidade, $categoria, $situacao, $apoios, $lat, $lng, $dias, $mudancas] = $e;
            $cidadeId    = uma('SELECT id FROM cidades WHERE nome = ?', [$cidade])['id'];
            $categoriaId = uma('SELECT id FROM categorias WHERE nome = ?', [$categoria])['id'];
            $criada = dataAtras($dias);

            $id = inserir('INSERT INTO denuncias (titulo, descricao, endereco, nome_denunciante, cidade_id, categoria_id,
                                                  situacao, apoios, latitude, longitude, criada_em, atualizada_em)
                           VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$titulo, $descricao, $endereco, $quem, $cidadeId, $categoriaId, $situacao, $apoios, $lat, $lng, $criada, $criada]);

            executar("INSERT INTO historico (denuncia_id, autor, situacao, observacao, criado_em) VALUES (?, ?, 'Aberta', 'Denúncia registrada.', ?)",
                [$id, $quem, $criada]);
            foreach ($mudancas as [$novaSituacao, $obs]) {
                $dias = max(0, $dias - 3);
                executar("INSERT INTO historico (denuncia_id, autor, situacao, observacao, criado_em) VALUES (?, 'Prefeitura (administração)', ?, ?, ?)",
                    [$id, $novaSituacao, $obs, dataAtras($dias)]);
            }
        }
    }
}
