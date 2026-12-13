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
  ['Buraco na rua de acesso ao hospital', 'Buraco grande na entrada do hospital. Ambulâncias precisam desviar e os carros estão quebrando a suspensão.', 'Rua Barão de Cotegipe, próx. ao HGCA', 'Lucas Andrade', 'Feira de Santana', 'Buracos na via', 'Aberta', 48, -12.2601, -38.9590, 6,
    []],
  ['Poste piscando e com fios soltos', 'O poste da esquina fica piscando a noite toda e tem fios pendurados na altura das pessoas.', 'Rua Coronel Pessoa, esquina com a Av. Brasil', 'Juliana Reis', 'Itabuna', 'Iluminação pública', 'Em andamento', 26, -14.7850, -39.2810, 9,
    [['Em andamento', 'Coelba acionada. Técnicos vão isolar a fiação e trocar a lâmpada.']]],
  ['Calçada quebrada impede passagem de cadeirantes', 'Calçada toda quebrada em frente ao posto de saúde. Cadeirantes e idosos precisam andar pela rua.', 'Av. Santos Dumont, 800', 'Roberto Nunes', 'Lauro de Freitas', 'Calçadas/Acessibilidade', 'Aberta', 33, -12.8945, -38.3270, 4,
    []],
  ['Árvore com risco de queda sobre a fiação', 'Árvore grande inclinada sobre os fios depois do temporal. Se cair, derruba a energia da rua inteira.', 'Rua do Sol, Centro', 'Fernanda Costa', 'Alagoinhas', 'Poda/Árvores', 'Solucionada', 19, -12.1360, -38.4180, 25,
    [['Em andamento', 'Equipe de poda agendada junto com a Coelba.'], ['Solucionada', 'Galhos removidos e árvore escorada. Sem risco para a fiação.']]],
  ['Vazamento de água desperdiçando há dias', 'Cano estourado na calçada jorrando água limpa desde sexta-feira. Já formou uma poça enorme.', 'Rua Rio Grande do Sul, Pituba', 'Paulo Henrique', 'Salvador', 'Abastecimento de água', 'Solucionada', 41, -13.0010, -38.4580, 15,
    [['Solucionada', 'Embasa trocou o trecho do cano. Vazamento resolvido.']]],
  ['Faixa de pedestre apagada em frente à escola', 'A faixa de pedestre e a placa de "escola" sumiram. Os carros passam rápido na saída dos alunos.', 'Av. Jorge Amado, em frente à Escola Estadual', 'Patrícia Lima', 'Camaçari', 'Sinalização', 'Em andamento', 29, -12.6970, -38.3240, 10,
    [['Em andamento', 'Pintura da faixa incluída na programação desta semana.']]],
  ['Lixo e entulho jogados em terreno baldio', 'Terreno abandonado virou lixão. Tem entulho, sofá velho e muitos ratos aparecendo nas casas.', 'Rua Projetada B, bairro João Paulo II', 'Marcos Vinícius', 'Juazeiro', 'Coleta de lixo', 'Aberta', 22, -9.4180, -40.4990, 7,
    []],
  ['Esgoto voltando pelos ralos das casas', 'Quando chove, o esgoto volta pelos ralos das casas da rua toda. O cheiro fica insuportável.', 'Rua Getúlio Vargas, bairro Liberdade', 'Rita de Cássia', 'Teixeira de Freitas', 'Saneamento/Esgoto', 'Em andamento', 37, -17.5370, -39.7430, 14,
    [['Em andamento', 'Equipe fez a limpeza da rede. Obra de ampliação em estudo.']]],
  ['Asfalto cedendo na avenida principal', 'O asfalto está afundando perto da rotatória. Já tem uma rachadura grande atravessando a pista.', 'Av. Clériston Andrade', 'José Carlos', 'Barreiras', 'Buracos na via', 'Aberta', 18, -12.1460, -44.9940, 5,
    []],
  ['Praça escura e com bancos quebrados', 'A praça do bairro está sem luz e com os bancos quebrados. Os moradores deixaram de usar à noite.', 'Praça da Bandeira', 'Camila Ferreira', 'Santo Antônio de Jesus', 'Iluminação pública', 'Aberta', 12, -12.9630, -39.2610, 2,
    []],
  ['Placa de trânsito caída na BR', 'A placa de "PARE" do acesso à BR caiu e está no chão há dias. Os carros entram direto na rodovia.', 'Acesso à BR-367, bairro Mira Mar', 'Diego Santos', 'Porto Seguro', 'Sinalização', 'Solucionada', 9, -16.4400, -39.0700, 18,
    [['Solucionada', 'Placa recolocada e reforçada com base de concreto.']]],
  ['Rampa de acesso bloqueada por poste', 'A única rampa da esquina tem um poste bem no meio. Cadeira de rodas não passa.', 'Rua Landulfo Alves, Centro', 'Tereza Alves', 'Guanambi', 'Calçadas/Acessibilidade', 'Aberta', 14, -14.2250, -42.7820, 11,
    []],
  ['Falta d\'água toda tarde no bairro', 'Todos os dias a água acaba depois do meio-dia e só volta de madrugada.', 'Bairro Tancredo Neves', 'Antônio Silva', 'Paulo Afonso', 'Abastecimento de água', 'Aberta', 27, -9.4010, -38.2180, 3,
    []],
  ['Cachorros abandonados na entrada da cidade', 'Vários cães abandonados e doentes perto da rodoviária. Precisam de recolhimento e cuidado.', 'Rodoviária', 'Larissa Moura', 'Jacobina', 'Outros', 'Aberta', 16, -11.1830, -40.5140, 1,
    []],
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

    // 20 denúncias de exemplo, cada uma com o seu histórico
    if (contar('denuncias') === 0) {
        foreach (EXEMPLOS as $e) inserirExemplo($e);
    }
}

/* Grava UMA denúncia de exemplo e o histórico dela */
function inserirExemplo($e) {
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

