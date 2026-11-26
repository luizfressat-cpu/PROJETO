
<?php
require_once __DIR__ . "/iniciar_sessao.php";
require_once "conexao.php";

if (!isset($_SESSION["usuario_id"])) {
    header("Location: entrar.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: vagas.php");
    exit;
}

$usuario_id = (int) $_SESSION["usuario_id"];
$perfil = $_SESSION["perfil"] ?? "cliente";
$nome = $_SESSION["usuario_nome"] ?? "Usuário";

function h($valor) {
    return htmlspecialchars((string)($valor ?? ""), ENT_QUOTES, "UTF-8");
}

function paginaMensagem($titulo, $mensagem, $tipo = "erro") {
    global $perfil, $nome;

    $sucesso = ($tipo === "sucesso");
    $corPrincipal = $sucesso ? "#15803D" : "#B91C1C";
    $corFundo = $sucesso ? "#F0FDF4" : "#FEF2F2";
    ?>
    <!DOCTYPE html>
    <html lang="pt-BR">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?= h($titulo) ?> | Park Point</title>

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

        <style>
            * {
                box-sizing: border-box;
                margin: 0;
                padding: 0;
            }

            :root {
                --azul: #00AEEF;
                --azul-escuro: #087EAD;
                --fundo: #F4F7FB;
                --texto: #172033;
                --cinza: #667085;
                --branco: #FFFFFF;
                --borda: #E2E8F0;
                --verde: #15803D;
                --vermelho: #B91C1C;
            }

            body {
                font-family: 'Poppins', sans-serif;
                background: var(--fundo);
                color: var(--texto);
                min-height: 100vh;
                display: flex;
                flex-direction: column;
            }

            a {
                text-decoration: none;
            }

            .navbar {
                width: 100%;
                background: var(--branco);
                border-bottom: 1px solid var(--borda);
                box-shadow: 0 2px 10px rgba(16, 24, 39, .04);
            }

            .navbar-content {
                width: min(1400px, 92%);
                min-height: 70px;
                margin: auto;
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 20px;
                flex-wrap: wrap;
                padding: 12px 0;
            }

            .logo {
                color: var(--texto);
                font-size: 23px;
                font-weight: 800;
                letter-spacing: .5px;
                white-space: nowrap;
            }

            .logo span {
                color: var(--azul);
            }

            .nav {
                display: flex;
                align-items: center;
                flex-wrap: wrap;
                gap: 6px;
            }

            .nav a {
                color: var(--cinza);
                padding: 10px 12px;
                border-radius: 8px;
                font-size: 13px;
                font-weight: 500;
                transition: .2s;
                white-space: nowrap;
            }

            .nav a:hover {
                color: var(--azul-escuro);
                background: #EAF8FF;
            }

            .nav .sair {
                background: #FEF2F2;
                color: var(--vermelho);
            }

            .nav .sair:hover {
                background: #FEE2E2;
                color: var(--vermelho);
            }

            .container {
                width: min(650px, 92%);
                margin: 45px auto;
                flex: 1;
            }

            .voltar {
                display: inline-block;
                color: var(--cinza);
                font-weight: 600;
                font-size: 13px;
                margin-bottom: 18px;
                transition: .2s;
            }

            .voltar:hover {
                color: var(--azul-escuro);
            }

            .card {
                background: var(--branco);
                border: 1px solid var(--borda);
                border-radius: 16px;
                padding: 38px;
                text-align: center;
                box-shadow: 0 4px 15px rgba(16, 24, 39, .04);
            }

            .icone {
                width: 68px;
                height: 68px;
                margin: 0 auto 20px;
                display: flex;
                align-items: center;
                justify-content: center;
                border-radius: 50%;
                background: <?= $corFundo ?>;
                color: <?= $corPrincipal ?>;
                font-size: 32px;
                font-weight: 700;
            }

            h1 {
                font-size: 25px;
                font-weight: 700;
                margin-bottom: 12px;
                color: var(--texto);
            }

            .mensagem {
                color: var(--cinza);
                line-height: 1.8;
                font-size: 14px;
                overflow-wrap: anywhere;
            }

            .botoes {
                display: flex;
                gap: 12px;
                margin-top: 27px;
            }

            .botao {
                flex: 1;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                padding: 13px 16px;
                border-radius: 9px;
                background: var(--azul);
                color: white;
                font-size: 13px;
                font-weight: 600;
                transition: .2s;
            }

            .botao:hover {
                background: var(--azul-escuro);
                transform: translateY(-1px);
            }

            .botao.secundario {
                background: #F1F5F9;
                color: var(--texto);
                border: 1px solid var(--borda);
            }

            .botao.secundario:hover {
                background: #E2E8F0;
            }

            footer {
                text-align: center;
                color: var(--cinza);
                font-size: 12px;
                padding: 22px;
            }

            @media (max-width: 850px) {
                .navbar-content {
                    align-items: flex-start;
                    flex-direction: column;
                }

                .nav {
                    width: 100%;
                }
            }

            @media (max-width: 500px) {
                .nav {
                    gap: 4px;
                }

                .nav a {
                    font-size: 12px;
                    padding: 9px;
                }

                .container {
                    margin: 25px auto;
                }

                .card {
                    padding: 28px 20px;
                }

                h1 {
                    font-size: 22px;
                }

                .botoes {
                    flex-direction: column;
                }
            }
        </style>
    </head>

    <body>
        <header class="navbar">
            <div class="navbar-content">
                <a href="dashboard.php" class="logo">
                    <span>P</span>ARK POINT
                </a>

                <nav class="nav">
                    <?php if ($perfil === "admin"): ?>
                        <a href="admin.php">Painel administrativo</a>
                    <?php endif; ?>

                    <?php if ($perfil === "funcionario" || $perfil === "admin"): ?>
                        <a href="funcionario.php">Funcionário</a>
                    <?php endif; ?>

                    <a href="dashboard.php">Início</a>
                    <a href="vagas.php">Vagas</a>
                    <a href="minhas-reservas.php">Minhas reservas</a>
                    <a href="historico.php">Histórico</a>
                    <a href="logout.php" class="sair">Sair</a>
                </nav>
            </div>
        </header>

        <main class="container">
            <a href="vagas.php" class="voltar">← Voltar para as vagas</a>

            <section class="card">
                <div class="icone"><?= $sucesso ? "✓" : "!" ?></div>

                <h1><?= h($titulo) ?></h1>

                <p class="mensagem">
                    Olá, <?= h($nome) ?>!<br>
                    <?= h($mensagem) ?>
                </p>

                <div class="botoes">
                    <a href="minhas-reservas.php" class="botao">
                        Meus estacionamentos
                    </a>

                    <a href="vagas.php" class="botao secundario">
                        Ver vagas
                    </a>
                </div>
            </section>
        </main>

        <footer>
            © <?= date("Y") ?> Park Point — Sistema de gerenciamento de estacionamento.
        </footer>
    </body>
    </html>
    <?php
    exit;
}

// Validação do token CSRF.
$tokenSessao = $_SESSION["csrf_token"] ?? "";
$tokenFormulario = $_POST["csrf_token"] ?? "";

if (
    !is_string($tokenSessao) ||
    !is_string($tokenFormulario) ||
    $tokenSessao === "" ||
    !hash_equals($tokenSessao, $tokenFormulario)
) {
    paginaMensagem(
        "Sessão de segurança expirada",
        "Volte à lista de vagas e tente realizar a reserva novamente."
    );
}

// Validação dos identificadores.
$vaga_id = filter_var(
    $_POST["vaga_id"] ?? null,
    FILTER_VALIDATE_INT,
    ["options" => ["min_range" => 1]]
);

$veiculo_id = filter_var(
    $_POST["veiculo_id"] ?? null,
    FILTER_VALIDATE_INT,
    ["options" => ["min_range" => 1]]
);

if (
    $vaga_id === false || $vaga_id === null ||
    $veiculo_id === false || $veiculo_id === null
) {
    paginaMensagem(
        "Dados inválidos",
        "Não foi possível identificar a vaga ou o veículo selecionado."
    );
}

try {
    $pdo->beginTransaction();

    // 1. Bloqueia a linha do usuário e consulta seus dados atualizados.
    $stmt = $pdo->prepare("
        SELECT id, nome, perfil
        FROM usuarios
        WHERE id = ?
        FOR UPDATE
    ");

    $stmt->execute([$usuario_id]);

    $usuarioAtual = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$usuarioAtual) {
        $pdo->rollBack();

        paginaMensagem(
            "Usuário não encontrado",
            "Entre novamente na sua conta e tente outra vez."
        );
    }

    // Atualiza os dados utilizados na página de resposta.
    $perfil = $usuarioAtual["perfil"];
    $nome = $usuarioAtual["nome"];

    // 2. Confirma que o veículo pertence ao usuário e está ativo.
    $stmt = $pdo->prepare("
        SELECT id, placa, modelo, cor
        FROM veiculos
        WHERE id = ?
          AND usuario_id = ?
          AND ativo = 1
        LIMIT 1
        FOR UPDATE
    ");

    $stmt->execute([$veiculo_id, $usuario_id]);
    $veiculo = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$veiculo) {
        $pdo->rollBack();

        paginaMensagem(
            "Veículo indisponível",
            "O veículo não existe, não pertence à sua conta ou foi arquivado. Cadastre ou selecione um veículo ativo."
        );
    }

    // 3. Verifica se o usuário já possui estacionamento ativo.
    // Inclui veículos arquivados para não ignorar estacionamentos antigos ainda abertos.
    $stmt = $pdo->prepare("
        SELECT
            est.id,
            v.numero AS vaga_numero,
            est.veiculo_id,
            ve.placa
        FROM estacionamentos est
        INNER JOIN veiculos ve
            ON ve.id = est.veiculo_id
        INNER JOIN vagas v
            ON v.id = est.vaga_id
        WHERE ve.usuario_id = ?
          AND est.saida IS NULL
        LIMIT 1
        FOR UPDATE
    ");

    $stmt->execute([$usuario_id]);
    $ativo = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($ativo) {
        $pdo->rollBack();

        paginaMensagem(
            "Já existe um estacionamento ativo",
            "O veículo " . $ativo["placa"] .
            " já está estacionado na vaga " . $ativo["vaga_numero"] .
            ". Finalize esse estacionamento antes de iniciar outro."
        );
    }

    // 4. Bloqueia a vaga e verifica sua disponibilidade.
    $stmt = $pdo->prepare("
        SELECT
            v.id,
            v.numero,
            v.status,
            v.estabelecimento_id,
            est.nome AS estabelecimento_nome
        FROM vagas v
        INNER JOIN estabelecimentos est
            ON est.id = v.estabelecimento_id
        WHERE v.id = ?
        LIMIT 1
        FOR UPDATE
    ");

    $stmt->execute([$vaga_id]);
    $vaga = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$vaga) {
        $pdo->rollBack();

        paginaMensagem(
            "Vaga não encontrada",
            "A vaga selecionada não existe mais."
        );
    }

    if ($vaga["status"] !== "livre") {
        $pdo->rollBack();

        paginaMensagem(
            "Vaga indisponível",
            "Esta vaga já está ocupada. Escolha outra vaga livre."
        );
    }

    if (empty($vaga["estabelecimento_id"])) {
        $pdo->rollBack();

        paginaMensagem(
            "Estacionamento não identificado",
            "Esta vaga não está vinculada a um estabelecimento válido."
        );
    }

    // 5. Registra o estacionamento.
    $stmt = $pdo->prepare("
        INSERT INTO estacionamentos
            (veiculo_id, vaga_id, entrada, saida)
        VALUES
            (?, ?, NOW(), NULL)
    ");

    $stmt->execute([$veiculo_id, $vaga_id]);

    // 6. Atualiza o status da vaga.
    $stmt = $pdo->prepare("
        UPDATE vagas
        SET status = 'ocupada'
        WHERE id = ?
          AND status = 'livre'
    ");

    $stmt->execute([$vaga_id]);

    if ($stmt->rowCount() !== 1) {
        $pdo->rollBack();

        paginaMensagem(
            "Vaga indisponível",
            "Não foi possível confirmar a disponibilidade. Escolha outra vaga."
        );
    }

    // 7. Confirma a transação.
    $pdo->commit();

    paginaMensagem(
        "Estacionamento iniciado!",
        "O veículo " . $veiculo["placa"] .
        " foi registrado na vaga " . $vaga["numero"] .
        " do estacionamento " . $vaga["estabelecimento_nome"] . ".",
        "sucesso"
    );

} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log("Erro ao confirmar estacionamento: " . $e->getMessage());

    paginaMensagem(
        "Não foi possível confirmar",
        "Ocorreu um erro ao registrar o estacionamento. Tente novamente."
    );
}
?>
