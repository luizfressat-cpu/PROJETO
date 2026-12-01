
<?php
require_once __DIR__ . "/iniciar_sessao.php";
require_once "conexao.php";

if (!isset($_SESSION["usuario_id"])) {
    header("Location: entrar.php");
    exit;
}

// Confere o perfil atual no banco.
try {
    $stmt = $pdo->prepare("
        SELECT nome, perfil
        FROM usuarios
        WHERE id = ?
        LIMIT 1
    ");

    $stmt->execute([(int) $_SESSION["usuario_id"]]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$usuario) {
        session_unset();
        session_destroy();
        header("Location: entrar.php");
        exit;
    }

    $perfil = (string) $usuario["perfil"];
    $_SESSION["perfil"] = $perfil;
    $_SESSION["usuario_nome"] = $usuario["nome"];

} catch (Throwable $e) {
    error_log("Erro ao validar usuário do painel: " . $e->getMessage());
    http_response_code(500);
    exit("Não foi possível validar seu acesso. Tente novamente.");
}

// Administradores e funcionários podem acessar.
if (!in_array($perfil, ["admin", "funcionario"], true)) {
    header("Location: dashboard.php");
    exit;
}

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

function h(mixed $valor): string
{
    return htmlspecialchars(
        (string) ($valor ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}

$nome = $_SESSION["usuario_nome"] ?? "Funcionário";

$erro = "";
$totalVagas = 0;
$vagasLivres = 0;
$vagasOcupadas = 0;

$estabelecimentosPainel = [];

try {
    // Estatísticas gerais de todos os estacionamentos.
    $stmt = $pdo->query("
        SELECT
            COUNT(*) AS total,
            COALESCE(
                SUM(CASE WHEN status = 'livre' THEN 1 ELSE 0 END),
                0
            ) AS livres,
            COALESCE(
                SUM(CASE WHEN status = 'ocupada' THEN 1 ELSE 0 END),
                0
            ) AS ocupadas
        FROM vagas
    ");

    $estatisticas = $stmt->fetch(PDO::FETCH_ASSOC);

    $totalVagas = (int) ($estatisticas["total"] ?? 0);
    $vagasLivres = (int) ($estatisticas["livres"] ?? 0);
    $vagasOcupadas = (int) ($estatisticas["ocupadas"] ?? 0);

    // Busca todos os estabelecimentos e suas estatísticas.
    $stmt = $pdo->query("
        SELECT
            e.id,
            e.nome,
            COUNT(v.id) AS total_vagas,
            COALESCE(
                SUM(CASE WHEN v.status = 'livre' THEN 1 ELSE 0 END),
                0
            ) AS vagas_livres,
            COALESCE(
                SUM(CASE WHEN v.status = 'ocupada' THEN 1 ELSE 0 END),
                0
            ) AS vagas_ocupadas
        FROM estabelecimentos e
        LEFT JOIN vagas v
            ON v.estabelecimento_id = e.id
        GROUP BY e.id, e.nome
        ORDER BY e.nome ASC
    ");

    $estabelecimentos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($estabelecimentos as $estabelecimento) {
        $id = (int) $estabelecimento["id"];

        $estabelecimentosPainel[$id] = [
            "id" => $id,
            "nome" => $estabelecimento["nome"],
            "total_vagas" => (int) $estabelecimento["total_vagas"],
            "vagas_livres" => (int) $estabelecimento["vagas_livres"],
            "vagas_ocupadas" => (int) $estabelecimento["vagas_ocupadas"],
            "vagas" => [],
            "veiculos" => []
        ];
    }

    // Busca as vagas vinculadas a cada estabelecimento.
    $stmt = $pdo->query("
        SELECT
            v.id,
            v.numero,
            v.status,
            v.estabelecimento_id
        FROM vagas v
        INNER JOIN estabelecimentos e
            ON e.id = v.estabelecimento_id
        ORDER BY e.nome ASC, v.numero ASC
    ");

    $vagas = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($vagas as $vaga) {
        $estabelecimentoId = (int) $vaga["estabelecimento_id"];

        if (isset($estabelecimentosPainel[$estabelecimentoId])) {
            $estabelecimentosPainel[$estabelecimentoId]["vagas"][] = $vaga;
        }
    }

    // Busca veículos estacionados e identifica seu estabelecimento.
    $stmt = $pdo->query("
        SELECT
            e.id,
            e.entrada,
            v.numero AS vaga,
            v.estabelecimento_id,
            est.nome AS estabelecimento,
            ve.placa,
            ve.modelo,
            ve.cor
        FROM estacionamentos e
        INNER JOIN vagas v
            ON v.id = e.vaga_id
        INNER JOIN estabelecimentos est
            ON est.id = v.estabelecimento_id
        INNER JOIN veiculos ve
            ON ve.id = e.veiculo_id
        WHERE e.saida IS NULL
        ORDER BY est.nome ASC, e.entrada DESC
    ");

    $veiculosEstacionados = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($veiculosEstacionados as $veiculo) {
        $estabelecimentoId = (int) $veiculo["estabelecimento_id"];

        if (isset($estabelecimentosPainel[$estabelecimentoId])) {
            $estabelecimentosPainel[$estabelecimentoId]["veiculos"][] = $veiculo;
        }
    }

} catch (Throwable $e) {
    error_log("Erro no painel do funcionário: " . $e->getMessage());

    $erro = "Não foi possível carregar os dados. Confira a conexão e as tabelas do banco.";
}
?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Painel do funcionário | Park Point</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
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

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: var(--fundo);
            color: var(--texto);
        }

        nav {
            min-height: 72px;
            padding: 16px 5%;
            background: var(--branco);
            border-bottom: 1px solid var(--borda);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            flex-wrap: wrap;
        }

        .logo {
            color: var(--texto);
            text-decoration: none;
            font-size: 23px;
            font-weight: 800;
            white-space: nowrap;
        }

        .logo-p {
            color: var(--azul);
        }

        .menu {
            display: flex;
            align-items: center;
            gap: 20px;
            flex-wrap: wrap;
        }

        .menu a {
            color: var(--texto);
            text-decoration: none;
            font-size: 13px;
            font-weight: 500;
            transition: .2s;
        }

        .menu a:hover,
        .menu a.ativo {
            color: var(--azul-escuro);
        }

        .menu a.sair {
            color: var(--vermelho);
        }

        .container {
            width: min(100% - 40px, 1280px);
            margin: 35px auto;
        }

        .cabecalho {
            margin-bottom: 28px;
        }

        .cabecalho h1 {
            margin-bottom: 8px;
            font-size: 30px;
            font-weight: 700;
        }

        .cabecalho p {
            color: var(--cinza);
            line-height: 1.6;
            font-size: 14px;
        }

        .identificacao {
            display: inline-block;
            margin-top: 14px;
            padding: 7px 12px;
            border-radius: 20px;
            background: #E0F5FC;
            color: var(--azul-escuro);
            font-size: 12px;
            font-weight: 600;
        }

        .secao-titulo {
            margin: 30px 0 15px;
            font-size: 20px;
            font-weight: 600;
        }

        .paineis {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 16px;
            margin-bottom: 30px;
        }

        .painel-link {
            display: block;
            padding: 21px;
            background: var(--branco);
            color: var(--texto);
            text-decoration: none;
            border: 1px solid var(--borda);
            border-radius: 14px;
            box-shadow: 0 4px 16px rgba(23, 32, 51, .04);
            transition: .2s;
        }

        .painel-link:hover {
            border-color: var(--azul);
            transform: translateY(-3px);
            box-shadow: 0 8px 22px rgba(0, 174, 239, .12);
        }

        .painel-link.atual {
            border: 2px solid var(--azul);
            background: #F0FAFE;
        }

        .painel-icone {
            display: block;
            font-size: 26px;
            margin-bottom: 12px;
        }

        .painel-link strong {
            display: block;
            margin-bottom: 8px;
            font-size: 15px;
        }

        .painel-link p {
            color: var(--cinza);
            font-size: 13px;
            line-height: 1.6;
        }

        .marcador {
            display: inline-block;
            margin-top: 12px;
            padding: 5px 9px;
            border-radius: 20px;
            background: #E0F5FC;
            color: var(--azul-escuro);
            font-size: 11px;
            font-weight: 600;
        }

        .estatisticas {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 16px;
            margin-bottom: 28px;
        }

        .cartao {
            padding: 23px;
            background: var(--branco);
            border: 1px solid var(--borda);
            border-radius: 14px;
            box-shadow: 0 4px 16px rgba(23, 32, 51, .04);
        }

        .cartao p {
            color: var(--cinza);
            font-size: 13px;
        }

        .cartao h2 {
            color: var(--azul-escuro);
            font-size: 31px;
            font-weight: 700;
            margin-top: 10px;
        }

        .cartao.livres h2 {
            color: var(--verde);
        }

        .cartao.ocupadas h2 {
            color: var(--vermelho);
        }

        .estabelecimento {
            margin-bottom: 28px;
            padding: 25px;
            background: var(--branco);
            border: 1px solid var(--borda);
            border-radius: 16px;
            box-shadow: 0 4px 16px rgba(23, 32, 51, .04);
        }

        .estabelecimento-cabecalho {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            flex-wrap: wrap;
            padding-bottom: 18px;
            margin-bottom: 22px;
            border-bottom: 1px solid var(--borda);
        }

        .estabelecimento-cabecalho h2 {
            font-size: 20px;
            font-weight: 600;
        }

        .estabelecimento-cabecalho p {
            margin-top: 5px;
            color: var(--cinza);
            font-size: 12px;
        }

        .resumo-estabelecimento {
            display: flex;
            gap: 9px;
            flex-wrap: wrap;
        }

        .resumo-estabelecimento span {
            padding: 6px 10px;
            border-radius: 20px;
            background: #F1F5F9;
            color: var(--texto);
            font-size: 11px;
            font-weight: 600;
        }

        .resumo-estabelecimento .livre {
            background: #F0FDF4;
            color: var(--verde);
        }

        .resumo-estabelecimento .ocupada {
            background: #FEF2F2;
            color: var(--vermelho);
        }

        .subtitulo {
            margin: 22px 0 15px;
            font-size: 16px;
            font-weight: 600;
        }

        .grade-vagas {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(110px, 1fr));
            gap: 12px;
        }

        .vaga {
            text-align: center;
            padding: 16px 8px;
            border-radius: 10px;
            border: 1px solid;
        }

        .vaga strong {
            display: block;
            margin-bottom: 8px;
            font-size: 13px;
        }

        .vaga span {
            font-size: 11px;
            font-weight: 600;
        }

        .vaga.livre {
            background: #F0FDF4;
            border-color: #BBF7D0;
            color: var(--verde);
        }

        .vaga.ocupada {
            background: #FEF2F2;
            border-color: #FECACA;
            color: var(--vermelho);
        }

        .vaga.outra {
            background: #F1F5F9;
            border-color: #CBD5E1;
            color: var(--cinza);
        }

        .tabela-container {
            overflow-x: auto;
        }

        table {
            width: 100%;
            min-width: 760px;
            border-collapse: collapse;
        }

        th,
        td {
            padding: 14px 10px;
            border-bottom: 1px solid var(--borda);
            text-align: left;
            font-size: 13px;
        }

        th {
            color: var(--cinza);
            background: #F8FAFC;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
        }

        .btn-saida {
            padding: 11px 14px;
            border: none;
            border-radius: 9px;
            background: var(--azul);
            color: var(--branco);
            font-family: inherit;
            font-weight: 600;
            font-size: 12px;
            cursor: pointer;
            white-space: nowrap;
            transition: .2s;
        }

        .btn-saida:hover {
            background: var(--azul-escuro);
        }

        .vazio {
            padding: 18px 0;
            text-align: center;
            color: var(--cinza);
            font-size: 13px;
            line-height: 1.6;
        }

        .alerta {
            padding: 14px;
            margin-bottom: 22px;
            border-radius: 10px;
            background: #FFF7ED;
            color: #9A3412;
            font-size: 13px;
        }

        footer {
            padding: 22px;
            text-align: center;
            color: var(--cinza);
            font-size: 12px;
        }

        @media (max-width: 850px) {
            nav {
                flex-direction: column;
                align-items: flex-start;
            }
        }

        @media (max-width: 650px) {
            .estatisticas {
                grid-template-columns: 1fr;
            }

            .container {
                width: calc(100% - 28px);
                margin-top: 25px;
            }

            .estabelecimento {
                padding: 19px;
            }

            .cabecalho h1 {
                font-size: 25px;
            }

            nav {
                padding: 15px 20px;
            }

            .menu {
                gap: 12px;
            }
        }
    </style>
</head>

<body>

<nav>
    <a href="funcionario.php" class="logo">
        <span class="logo-p">P</span>ARK POINT
    </a>

    <div class="menu">
        <a href="funcionario.php" class="ativo">Painel do funcionário</a>

        <?php if ($perfil === "admin"): ?>
            <a href="admin.php">Painel administrativo</a>
        <?php endif; ?>

        <a href="vagas.php">Vagas</a>
        <a href="logout.php" class="sair">Sair</a>
    </div>
</nav>

<main class="container">

    <header class="cabecalho">
        <h1>Painel do funcionário</h1>

        <p>
            Olá, <?= h($nome) ?>!
            Gerencie as vagas e acompanhe entradas e saídas dos veículos.
        </p>

        <span class="identificacao">
            Acesso: <?= $perfil === "admin" ? "Administrador" : "Funcionário" ?>
        </span>
    </header>

    <h2 class="secao-titulo">Acesso rápido</h2>

    <div class="paineis">

        <a href="funcionario.php" class="painel-link atual">
            <span class="painel-icone">🅿️</span>
            <strong>Painel do funcionário</strong>
            <p>Consulte as vagas e registre a saída dos veículos.</p>
            <span class="marcador">Você está aqui</span>
        </a>

        <a href="vagas.php" class="painel-link">
            <span class="painel-icone">🚗</span>
            <strong>Consultar vagas</strong>
            <p>Veja a situação atual das vagas do estacionamento.</p>
        </a>

        <?php if ($perfil === "admin"): ?>
            <a href="admin.php" class="painel-link">
                <span class="painel-icone">⚙️</span>
                <strong>Painel administrativo</strong>
                <p>Acesse as ferramentas de administração do sistema.</p>
            </a>
        <?php endif; ?>

    </div>

    <?php if ($erro !== ""): ?>
        <div class="alerta">
            <?= h($erro) ?>
        </div>
    <?php endif; ?>

    <h2 class="secao-titulo">Visão geral do sistema</h2>

    <section class="estatisticas">

        <div class="cartao">
            <p>Total de vagas</p>
            <h2><?= $totalVagas ?></h2>
        </div>

        <div class="cartao livres">
            <p>Vagas livres</p>
            <h2><?= $vagasLivres ?></h2>
        </div>

        <div class="cartao ocupadas">
            <p>Vagas ocupadas</p>
            <h2><?= $vagasOcupadas ?></h2>
        </div>

    </section>

    <h2 class="secao-titulo">Estacionamentos cadastrados</h2>

    <?php if (empty($estabelecimentosPainel)): ?>

        <section class="estabelecimento">
            <p class="vazio">
                Nenhum estacionamento cadastrado no sistema.
            </p>
        </section>

    <?php else: ?>

        <?php foreach ($estabelecimentosPainel as $estabelecimento): ?>

            <section class="estabelecimento">

                <div class="estabelecimento-cabecalho">

                    <div>
                        <h2>🅿️ <?= h($estabelecimento["nome"]) ?></h2>
                        <p>
                            Acompanhamento individual deste estacionamento
                        </p>
                    </div>

                    <div class="resumo-estabelecimento">
                        <span>
                            <?= $estabelecimento["total_vagas"] ?> vagas
                        </span>

                        <span class="livre">
                            <?= $estabelecimento["vagas_livres"] ?> livres
                        </span>

                        <span class="ocupada">
                            <?= $estabelecimento["vagas_ocupadas"] ?> ocupadas
                        </span>
                    </div>

                </div>

                <h3 class="subtitulo">Mapa de vagas</h3>

                <?php if (empty($estabelecimento["vagas"])): ?>

                    <p class="vazio">
                        Este estacionamento ainda não possui vagas cadastradas.
                    </p>

                <?php else: ?>

                    <div class="grade-vagas">

                        <?php foreach ($estabelecimento["vagas"] as $vaga): ?>

                            <?php
                            $status = (string) $vaga["status"];

                            if ($status === "livre") {
                                $classe = "livre";
                                $descricao = "LIVRE";
                            } elseif ($status === "ocupada") {
                                $classe = "ocupada";
                                $descricao = "OCUPADA";
                            } else {
                                $classe = "outra";
                                $descricao = strtoupper($status);
                            }
                            ?>

                            <div class="vaga <?= h($classe) ?>">
                                <strong>
                                    Vaga <?= h($vaga["numero"]) ?>
                                </strong>

                                <span><?= h($descricao) ?></span>
                            </div>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>

                <h3 class="subtitulo">Veículos estacionados</h3>

                <?php if (empty($estabelecimento["veiculos"])): ?>

                    <p class="vazio">
                        Não há veículos estacionados neste estabelecimento.
                    </p>

                <?php else: ?>

                    <div class="tabela-container">

                        <table>

                            <thead>
                                <tr>
                                    <th>Placa</th>
                                    <th>Modelo</th>
                                    <th>Cor</th>
                                    <th>Vaga</th>
                                    <th>Entrada</th>
                                    <th>Ação</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php foreach ($estabelecimento["veiculos"] as $veiculo): ?>

                                    <tr>

                                        <td><?= h($veiculo["placa"]) ?></td>
                                        <td><?= h($veiculo["modelo"]) ?></td>
                                        <td><?= h($veiculo["cor"]) ?></td>
                                        <td><?= h($veiculo["vaga"]) ?></td>

                                        <td>
                                            <?php
                                            $timestamp = strtotime($veiculo["entrada"] ?? "");

                                            echo $timestamp
                                                ? date("d/m/Y H:i", $timestamp)
                                                : h($veiculo["entrada"]);
                                            ?>
                                        </td>

                                        <td>
                                            <form
                                                method="POST"
                                                action="cancelar-reserva.php"
                                                onsubmit="return confirm('Deseja registrar a saída deste veículo?');"
                                            >

                                                <input
                                                    type="hidden"
                                                    name="id"
                                                    value="<?= (int) $veiculo["id"] ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?= h($_SESSION["csrf_token"]) ?>"
                                                >

                                                <button class="btn-saida" type="submit">
                                                    Registrar saída
                                                </button>

                                            </form>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                <?php endif; ?>

            </section>

        <?php endforeach; ?>

    <?php endif; ?>

</main>

<footer>
    Park Point &copy; <?= date("Y") ?>
    — Sistema de gerenciamento de estacionamento
</footer>

</body>
</html>
