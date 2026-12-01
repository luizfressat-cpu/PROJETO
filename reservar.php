

<?php
require_once __DIR__ . "/iniciar_sessao.php";
require_once __DIR__ . "/conexao.php";

// Impede o armazenamento de dados da página em cache.
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

// Verifica a autenticação.
if (
    !isset($_SESSION["usuario_id"]) ||
    !filter_var($_SESSION["usuario_id"], FILTER_VALIDATE_INT) ||
    (int) $_SESSION["usuario_id"] < 1
) {
    header("Location: entrar.php");
    exit;
}

$usuario_id = (int) $_SESSION["usuario_id"];

// Consulta os dados atuais do usuário.
try {
    $stmt = $pdo->prepare("
        SELECT id, nome, perfil
        FROM usuarios
        WHERE id = ?
        LIMIT 1
    ");

    $stmt->execute([$usuario_id]);
    $usuarioAtual = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$usuarioAtual) {
        $_SESSION = [];
        session_destroy();

        header("Location: entrar.php");
        exit;
    }

    // Aceita somente os perfis previstos no sistema.
    $perfisPermitidos = ["cliente", "funcionario", "admin"];

    if (!in_array($usuarioAtual["perfil"], $perfisPermitidos, true)) {
        $_SESSION = [];
        session_destroy();

        header("Location: entrar.php");
        exit;
    }

    $nome = $usuarioAtual["nome"];
    $perfil = $usuarioAtual["perfil"];

    // Atualiza os dados da sessão.
    $_SESSION["usuario_nome"] = $nome;
    $_SESSION["perfil"] = $perfil;

} catch (PDOException $e) {
    error_log("Erro ao consultar usuário na reserva: " . $e->getMessage());

    http_response_code(500);
    exit("Não foi possível carregar os dados. Tente novamente.");
}

// Gera token CSRF.
if (
    empty($_SESSION["csrf_token"]) ||
    !is_string($_SESSION["csrf_token"])
) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$csrf_token = $_SESSION["csrf_token"];

// Escapa dados antes de exibi-los no HTML.
function h($valor) {
    return htmlspecialchars(
        (string) ($valor ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}

$erro = null;
$vaga = null;
$veiculos = [];
$estacionamentoAtivo = null;

// Valida o identificador da vaga.
$vaga_id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if ($vaga_id === false || $vaga_id === null || $vaga_id < 1) {

    $erro = "A vaga informada é inválida.";

} else {

    try {
        // Busca os dados da vaga e do estabelecimento.
        $stmt = $pdo->prepare("
            SELECT
                v.id,
                v.numero,
                v.status,
                v.estabelecimento_id,
                e.nome AS estabelecimento_nome,
                e.endereco,
                e.valor_hora
            FROM vagas v
            INNER JOIN estabelecimentos e
                ON e.id = v.estabelecimento_id
            WHERE v.id = ?
            LIMIT 1
        ");

        $stmt->execute([$vaga_id]);
        $vaga = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$vaga) {

            $erro = "Vaga não encontrada. Escolha outra vaga.";

        } elseif ($vaga["status"] !== "livre") {

            $erro = "Esta vaga não está mais disponível. Escolha outra vaga.";

        } elseif (
            !is_numeric($vaga["valor_hora"]) ||
            !is_finite((float) $vaga["valor_hora"]) ||
            (float) $vaga["valor_hora"] < 0
        ) {

            error_log("Valor por hora inválido na vaga ID: " . $vaga_id);
            $erro = "Não foi possível carregar os dados da vaga.";

        } else {

            // Busca somente veículos ativos pertencentes ao usuário.
            $stmt = $pdo->prepare("
                SELECT id, placa, modelo, cor
                FROM veiculos
                WHERE usuario_id = ?
                  AND ativo = 1
                ORDER BY id DESC
            ");

            $stmt->execute([$usuario_id]);
            $veiculos = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Verifica estacionamentos ativos, inclusive de veículos arquivados.
            $stmt = $pdo->prepare("
                SELECT
                    est.id,
                    est.vaga_id,
                    v.numero AS numero_vaga,
                    ve.placa,
                    ve.modelo
                FROM estacionamentos est
                INNER JOIN veiculos ve
                    ON ve.id = est.veiculo_id
                INNER JOIN vagas v
                    ON v.id = est.vaga_id
                WHERE ve.usuario_id = ?
                  AND est.saida IS NULL
                ORDER BY est.id DESC
                LIMIT 1
            ");

            $stmt->execute([$usuario_id]);
            $estacionamentoAtivo = $stmt->fetch(PDO::FETCH_ASSOC);
        }

    } catch (PDOException $e) {

        error_log("Erro ao carregar reserva: " . $e->getMessage());

        $erro = "Não foi possível carregar os dados. Tente novamente.";
    }
}

// Define o painel conforme o perfil atualizado.
if ($perfil === "admin") {
    $painel_url = "admin.php";
    $painel_nome = "Painel administrativo";
} elseif ($perfil === "funcionario") {
    $painel_url = "funcionario.php";
    $painel_nome = "Painel do funcionário";
} else {
    $painel_url = "dashboard.php";
    $painel_nome = "Painel do cliente";
}
?>


<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Reservar vaga | Park Point</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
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
        }

        nav {
            min-height: 70px;
            background: white;
            border-bottom: 1px solid var(--borda);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 18px;
            padding: 15px 5%;
            flex-wrap: wrap;
        }

        .logo {
            color: var(--texto);
            text-decoration: none;
            font-size: 23px;
            font-weight: 800;
        }

        .logo span {
            color: var(--azul);
        }

        .menu {
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
        }

        .menu a {
            color: var(--cinza);
            text-decoration: none;
            padding: 10px 12px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 500;
            transition: .2s;
        }

        .menu a:hover,
        .menu a.ativo {
            background: #EAF8FF;
            color: var(--azul-escuro);
        }

        .container {
            width: min(760px, 92%);
            margin: 35px auto 50px;
        }

        .voltar {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--cinza);
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 20px;
        }

        .voltar:hover {
            color: var(--azul-escuro);
        }

        .cabecalho {
            background: linear-gradient(135deg, #087EAD, #00AEEF);
            color: white;
            border-radius: 16px;
            padding: 28px;
            margin-bottom: 22px;
        }

        .cabecalho h1 {
            font-size: 26px;
            margin-bottom: 8px;
        }

        .cabecalho p {
            color: rgba(255, 255, 255, .9);
            font-size: 13px;
            line-height: 1.7;
        }

        .card {
            background: white;
            border: 1px solid var(--borda);
            border-radius: 16px;
            padding: 27px;
            box-shadow: 0 5px 18px rgba(16, 24, 39, .04);
        }

        .info {
            background: #F4FAFE;
            border: 1px solid #D8EEFA;
            border-radius: 12px;
            padding: 19px;
            margin-bottom: 24px;
        }

        .info h2 {
            font-size: 16px;
            margin-bottom: 14px;
        }

        .info p {
            color: var(--cinza);
            font-size: 13px;
            line-height: 1.8;
            margin: 7px 0;
            overflow-wrap: anywhere;
        }

        .info strong {
            color: var(--texto);
        }

        .preco {
            color: var(--azul-escuro) !important;
            font-weight: 700;
            font-size: 17px !important;
            margin-top: 12px !important;
        }

        .campo {
            margin-bottom: 20px;
        }

        label {
            display: block;
            font-weight: 600;
            font-size: 13px;
            margin-bottom: 9px;
            color: #334155;
        }

        select {
            width: 100%;
            padding: 14px;
            border: 1px solid #CBD5E1;
            border-radius: 10px;
            background: white;
            color: var(--texto);
            font-family: inherit;
            font-size: 13px;
            outline: none;
            transition: .2s;
        }

        select:focus {
            border-color: var(--azul);
            box-shadow: 0 0 0 3px rgba(0, 174, 239, .12);
        }

        .botao {
            display: flex;
            justify-content: center;
            align-items: center;
            width: 100%;
            border: none;
            border-radius: 10px;
            padding: 14px 18px;
            background: var(--azul);
            color: white;
            font-family: inherit;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            transition: .2s;
        }

        .botao:hover {
            background: var(--azul-escuro);
            transform: translateY(-2px);
        }

        .mensagem {
            padding: 17px;
            border-radius: 11px;
            margin-bottom: 20px;
            font-size: 13px;
            line-height: 1.7;
        }

        .mensagem.erro {
            background: #FEF2F2;
            border: 1px solid #FECACA;
            color: var(--vermelho);
        }

        .mensagem.alerta {
            background: #FFFBEB;
            border: 1px solid #FDE68A;
            color: #92400E;
        }

        .mensagem.sucesso {
            background: #F0FDF4;
            border: 1px solid #BBF7D0;
            color: var(--verde);
        }

        .mensagem p {
            margin-top: 8px;
        }

        .link {
            display: inline-block;
            margin-top: 12px;
            color: var(--azul-escuro);
            font-weight: 700;
            font-size: 13px;
            text-decoration: none;
        }

        .link:hover {
            text-decoration: underline;
        }

        .rodape-card {
            border-top: 1px solid var(--borda);
            padding-top: 17px;
            margin-top: 20px;
            color: var(--cinza);
            font-size: 12px;
            line-height: 1.7;
        }

        footer {
            text-align: center;
            padding: 22px 15px;
            color: var(--cinza);
            font-size: 12px;
        }

        @media (max-width: 650px) {
            nav {
                padding: 15px 4%;
            }

            .menu {
                width: 100%;
            }

            .menu a {
                padding: 9px;
            }

            .container {
                margin-top: 25px;
            }

            .cabecalho {
                padding: 23px 20px;
            }

            .cabecalho h1 {
                font-size: 23px;
            }

            .card {
                padding: 20px;
            }

            .info {
                padding: 16px;
            }
        }
    </style>
</head>

<body>

<nav>
    <a href="<?= h($painel_url) ?>" class="logo">
        <span>P</span>ARK POINT
    </a>

    <div class="menu">
        <a href="<?= h($painel_url) ?>"><?= h($painel_nome) ?></a>
        <a href="vagas.php" class="ativo">Vagas</a>

        <?php if ($perfil === "admin"): ?>
            <a href="cadastro-estacionamento.php">Estacionamentos</a>
        <?php elseif ($perfil === "funcionario"): ?>
            <a href="minhas-reservas.php">Reservas</a>
        <?php else: ?>
            <a href="meus-veiculos.php">Meus veículos</a>
            <a href="minhas-reservas.php">Minhas reservas</a>
            <a href="historico.php">Histórico</a>
        <?php endif; ?>

        <a href="logout.php">Sair</a>
    </div>
</nav>

<main class="container">

    <a href="vagas.php" class="voltar">
        ← Voltar para as vagas
    </a>

    <section class="cabecalho">
        <h1>Reservar vaga 🅿️</h1>

        <p>
            Olá, <?= h($nome) ?>! Confira os dados do estacionamento
            e selecione o veículo que deseja utilizar.
        </p>
    </section>

    <?php if ($erro): ?>

        <div class="mensagem erro">
            <strong><?= h($erro) ?></strong>

            <p>Volte à lista para consultar as vagas disponíveis.</p>

            <a href="vagas.php" class="link">
                Ver vagas disponíveis →
            </a>
        </div>

    <?php else: ?>

        <section class="card">

            <div class="info">
                <h2>Detalhes da vaga</h2>

                <p>
                    <strong>Estacionamento:</strong>
                    <?= h($vaga["estabelecimento_nome"]) ?>
                </p>

                <p>
                    <strong>Endereço:</strong>
                    <?= h($vaga["endereco"]) ?>
                </p>

                <p>
                    <strong>Número da vaga:</strong>
                    <?= h($vaga["numero"]) ?>
                </p>

                <p class="preco">
                    R$ <?= number_format((float) $vaga["valor_hora"], 2, ",", ".") ?> por hora
                </p>
            </div>

            <?php if ($estacionamentoAtivo): ?>

                <div class="mensagem alerta">
                    <strong>Você já possui um veículo estacionado.</strong>

                    <p>
                        Veículo:
                        <?= h($estacionamentoAtivo["modelo"] ?: "Modelo não informado") ?>
                        — <?= h($estacionamentoAtivo["placa"]) ?>
                    </p>

                    <p>
                        Vaga atual: <?= h($estacionamentoAtivo["numero_vaga"]) ?>.
                        Finalize esse estacionamento antes de iniciar outro.
                    </p>

                    <a href="minhas-reservas.php" class="link">
                        Consultar meu estacionamento →
                    </a>
                </div>

            <?php elseif (empty($veiculos)): ?>

                <div class="mensagem alerta">
                    <strong>Você ainda não possui veículos ativos cadastrados.</strong>

                    <p>
                        Cadastre um veículo para continuar com a reserva.
                    </p>

                    <a href="cadastro-veiculos.php" class="link">
                        Cadastrar veículo →
                    </a>
                </div>

            <?php else: ?>

                <form action="confirmar-reserva.php" method="POST">

                    <input
                        type="hidden"
                        name="vaga_id"
                        value="<?= (int) $vaga["id"] ?>"
                    >

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= h($csrf_token) ?>"
                    >

                    <div class="campo">
                        <label for="veiculo_id">Escolha o veículo</label>

                        <select name="veiculo_id" id="veiculo_id" required>
                            <option value="">Selecione um veículo</option>

                            <?php foreach ($veiculos as $veiculo): ?>
                                <option value="<?= (int) $veiculo["id"] ?>">
                                    <?= h($veiculo["placa"]) ?>
                                    <?= !empty($veiculo["modelo"]) ? " — " . h($veiculo["modelo"]) : "" ?>
                                    <?= !empty($veiculo["cor"]) ? " — " . h($veiculo["cor"]) : "" ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <button type="submit" class="botao">
                        Confirmar reserva
                    </button>

                    <div class="rodape-card">
                        Antes de confirmar, confira se selecionou o veículo correto.
                        A disponibilidade da vaga e a situação do veículo devem
                        ser verificadas novamente no processamento da reserva.
                    </div>

                </form>

            <?php endif; ?>

        </section>

    <?php endif; ?>

</main>

<footer>
    Park Point © <?= date("Y") ?> — Sistema de gerenciamento de estacionamento.
</footer>

</body>
</html>
