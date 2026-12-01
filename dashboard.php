

<?php
require_once __DIR__ . "/iniciar_sessao.php";
require_once __DIR__ . "/conexao.php";

// Evita cache de informações privadas.
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

// Verifica se o usuário está autenticado.
if (!isset($_SESSION["usuario_id"])) {
    header("Location: entrar.php");
    exit;
}

$usuario_id = (int) $_SESSION["usuario_id"];

$nome = "Usuário";
$perfil = "cliente";

$totalVeiculos = 0;
$totalAtivos = 0;
$estacionamentosAtivos = [];
$veiculos = [];

function h($valor): string
{
    return htmlspecialchars(
        (string) ($valor ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}

try {

    // Busca os dados atuais do usuário no banco.
    $stmt = $pdo->prepare("
        SELECT id, nome, perfil
        FROM usuarios
        WHERE id = ?
        LIMIT 1
    ");

    $stmt->execute([$usuario_id]);
    $usuarioAtual = $stmt->fetch(PDO::FETCH_ASSOC);

    // Se a conta não existir mais, encerra a sessão.
    if (!$usuarioAtual) {
        $_SESSION = [];
        session_destroy();

        header("Location: entrar.php");
        exit;
    }

    // Usa o perfil e o nome atualizados do banco.
    $nome = $usuarioAtual["nome"];
    $perfil = $usuarioAtual["perfil"];

    $_SESSION["usuario_nome"] = $nome;
    $_SESSION["perfil"] = $perfil;

    // Total de veículos cadastrados pelo usuário.
    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM veiculos
        WHERE usuario_id = ?
    ");

    $stmt->execute([$usuario_id]);
    $totalVeiculos = (int) $stmt->fetchColumn();

    // Estacionamentos ativos do usuário.
    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM estacionamentos e
        INNER JOIN veiculos v
            ON v.id = e.veiculo_id
        WHERE v.usuario_id = ?
          AND e.saida IS NULL
    ");

    $stmt->execute([$usuario_id]);
    $totalAtivos = (int) $stmt->fetchColumn();

    // Estacionamentos ativos mais recentes.
    $stmt = $pdo->prepare("
        SELECT
            e.id,
            e.entrada,
            v.placa,
            v.modelo,
            v.cor,
            vg.numero AS vaga_numero
        FROM estacionamentos e
        INNER JOIN veiculos v
            ON v.id = e.veiculo_id
        INNER JOIN vagas vg
            ON vg.id = e.vaga_id
        WHERE v.usuario_id = ?
          AND e.saida IS NULL
        ORDER BY e.entrada DESC
        LIMIT 5
    ");

    $stmt->execute([$usuario_id]);
    $estacionamentosAtivos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Veículos cadastrados pelo usuário.
    $stmt = $pdo->prepare("
        SELECT id, placa, modelo, cor
        FROM veiculos
        WHERE usuario_id = ?
        ORDER BY id DESC
        LIMIT 5
    ");

    $stmt->execute([$usuario_id]);
    $veiculos = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Throwable $e) {

    error_log(
        "Erro ao carregar dashboard: " . $e->getMessage()
    );

    http_response_code(500);

    exit(
        "Não foi possível carregar seu painel. "
        . "Tente novamente mais tarde."
    );
}
?>


<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Painel do cliente | Park Point</title>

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
            --azul-claro: #E8F7FD;
            --fundo: #F4F7FB;
            --texto: #172033;
            --secundario: #667085;
            --branco: #FFFFFF;
            --borda: #E2E8F0;
            --verde: #15803D;
            --sombra: 0 8px 25px rgba(15, 23, 42, 0.05);
        }

        body {
            font-family: "Poppins", sans-serif;
            background: var(--fundo);
            color: var(--texto);
            line-height: 1.6;
        }

        a {
            text-decoration: none;
        }

        /* NAVBAR */

        nav {
            width: 100%;
            min-height: 75px;
            padding: 12px 30px;
            background: var(--branco);
            border-bottom: 1px solid var(--borda);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            flex-wrap: wrap;
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 3px;
            color: var(--texto);
            font-size: 21px;
            font-weight: 800;
            white-space: nowrap;
        }

        .logo-p {
            color: var(--azul);
        }

        .menu {
            display: flex;
            align-items: center;
            gap: 5px;
            flex-wrap: wrap;
        }

        .menu a {
            color: #475569;
            font-size: 13px;
            font-weight: 600;
            padding: 10px 12px;
            border-radius: 9px;
            transition: 0.2s;
        }

        .menu a:hover,
        .menu a.ativo {
            background: var(--azul-claro);
            color: var(--azul-escuro);
        }

        .menu a.sair {
            color: #DC2626;
        }

        .menu a.sair:hover {
            background: #FEF2F2;
            color: #B91C1C;
        }

        /* CONTEÚDO */

        .container {
            max-width: 1200px;
            margin: auto;
            padding: 42px 25px;
        }

        .cabecalho {
            margin-bottom: 32px;
        }

        .cabecalho h1 {
            font-size: 29px;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .cabecalho p {
            color: var(--secundario);
            font-size: 14px;
            line-height: 1.8;
        }

        h2 {
            font-size: 19px;
            font-weight: 600;
            margin-bottom: 18px;
        }

        /* PAINÉIS */

        .paineis {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .painel-link {
            display: block;
            padding: 24px;
            background: var(--branco);
            color: var(--texto);
            border: 1px solid var(--borda);
            border-radius: 17px;
            box-shadow: var(--sombra);
            transition: 0.2s;
        }

        .painel-link:hover {
            border-color: var(--azul);
            transform: translateY(-3px);
            box-shadow: 0 12px 28px rgba(0, 174, 239, 0.10);
        }

        .painel-link.atual {
            border: 2px solid var(--azul);
            background: #F0FAFF;
        }

        .painel-icone {
            display: block;
            font-size: 27px;
            margin-bottom: 12px;
        }

        .painel-link strong {
            display: block;
            margin-bottom: 8px;
            font-size: 15px;
        }

        .painel-link p {
            color: var(--secundario);
            font-size: 12px;
            line-height: 1.7;
        }

        .marcador {
            display: inline-block;
            margin-top: 13px;
            padding: 5px 11px;
            border-radius: 20px;
            background: #DDF4FD;
            color: var(--azul-escuro);
            font-size: 10px;
            font-weight: 700;
        }

        /* ESTATÍSTICAS */

        .stats {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat {
            padding: 24px;
            background: var(--branco);
            border: 1px solid var(--borda);
            border-radius: 17px;
            box-shadow: var(--sombra);
        }

        .stat span {
            color: var(--secundario);
            font-size: 13px;
            font-weight: 500;
        }

        .stat strong {
            display: block;
            margin-top: 7px;
            color: var(--azul-escuro);
            font-size: 32px;
            font-weight: 700;
        }

        /* SEÇÕES */

        .secao {
            padding: 27px;
            margin-bottom: 25px;
            background: var(--branco);
            border: 1px solid var(--borda);
            border-radius: 17px;
            box-shadow: var(--sombra);
        }

        .secao h2 {
            margin-bottom: 20px;
        }

        /* BOTÕES */

        .botoes {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
        }

        .botao {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 12px 19px;
            border-radius: 10px;
            background: var(--azul);
            color: var(--branco);
            font-size: 13px;
            font-weight: 600;
            transition: 0.2s;
        }

        .botao:hover {
            background: var(--azul-escuro);
            transform: translateY(-2px);
        }

        .botao.escuro {
            background: var(--texto);
        }

        .botao.escuro:hover {
            background: #30415D;
        }

        /* ITENS */

        .item {
            padding: 17px 0;
            border-bottom: 1px solid var(--borda);
        }

        .item:last-child {
            border-bottom: none;
        }

        .item strong {
            display: block;
            margin-bottom: 6px;
            color: var(--texto);
            font-size: 14px;
            font-weight: 600;
        }

        .item p {
            margin: 4px 0;
            color: var(--secundario);
            font-size: 13px;
            line-height: 1.7;
        }

        .vazio {
            padding: 15px 0;
            color: var(--secundario);
            font-size: 13px;
            line-height: 1.8;
        }

        .vazio p {
            margin-bottom: 15px;
        }

        /* RODAPÉ */

        footer {
            padding: 25px;
            text-align: center;
            background: var(--branco);
            border-top: 1px solid var(--borda);
            color: var(--secundario);
            font-size: 12px;
        }

        /* RESPONSIVIDADE */

        @media (max-width: 900px) {
            nav {
                flex-direction: column;
                justify-content: center;
                padding: 15px;
            }

            .menu {
                justify-content: center;
            }

            .paineis {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 600px) {
            .container {
                padding: 30px 16px;
            }

            .cabecalho h1 {
                font-size: 24px;
            }

            .paineis,
            .stats {
                grid-template-columns: 1fr;
            }

            .secao {
                padding: 20px;
            }

            .menu {
                gap: 3px;
            }

            .menu a {
                font-size: 11px;
                padding: 8px;
            }

            .botoes {
                flex-direction: column;
            }

            .botao {
                width: 100%;
            }
        }
    </style>
</head>

<body>

<nav>
    <a href="dashboard.php" class="logo">
        <span class="logo-p">P</span>ARK POINT
    </a>

    <div class="menu">
        <a href="dashboard.php" class="ativo">Painel do cliente</a>
        <a href="vagas.php">Vagas</a>
        <a href="meus-veiculos.php">Meus veículos</a>
        <a href="minhas-reservas.php">Minhas reservas</a>
        <a href="historico.php">Histórico</a>

        <?php if ($perfil === "admin"): ?>
            <a href="admin.php">Administração</a>
            <a href="funcionario.php">Painel do funcionário</a>
        <?php elseif ($perfil === "funcionario"): ?>
            <a href="funcionario.php">Painel do funcionário</a>
        <?php endif; ?>

        <a href="logout.php" class="sair">Sair</a>
    </div>
</nav>

<main class="container">

    <header class="cabecalho">
        <h1>Olá, <?= h($nome) ?>!</h1>
        <p>
            Bem-vindo ao seu painel do Park Point.
            Acesse as opções abaixo para gerenciar seus veículos e estacionamentos.
        </p>
    </header>

    <h2>Trocar de painel</h2>

    <div class="paineis">

        <a href="dashboard.php" class="painel-link atual">
            <span class="painel-icone">👤</span>
            <strong>Painel do cliente</strong>
            <p>Consulte seus veículos, vagas e estacionamentos ativos.</p>
            <span class="marcador">Você está aqui</span>
        </a>

        <?php if ($perfil === "admin"): ?>
            <a href="admin.php" class="painel-link">
                <span class="painel-icone">⚙️</span>
                <strong>Painel administrativo</strong>
                <p>Consulte os dados gerais e os estacionamentos cadastrados.</p>
            </a>
        <?php endif; ?>

        <?php if ($perfil === "admin" || $perfil === "funcionario"): ?>
            <a href="funcionario.php" class="painel-link">
                <span class="painel-icone">🅿️</span>
                <strong>Painel do funcionário</strong>
                <p>Acompanhe as vagas e registre as saídas dos veículos.</p>
            </a>
        <?php endif; ?>

    </div>

    <div class="stats">

        <div class="stat">
            <span>Meus veículos</span>
            <strong><?= $totalVeiculos ?></strong>
        </div>

        <div class="stat">
            <span>Estacionamentos ativos</span>
            <strong><?= $totalAtivos ?></strong>
        </div>

    </div>

    <section class="secao">
        <h2>Acesso rápido</h2>

        <div class="botoes">
            <a href="vagas.php" class="botao">Consultar vagas</a>
            <a href="meus-veiculos.php" class="botao escuro">Meus veículos</a>
            <a href="minhas-reservas.php" class="botao escuro">Minhas reservas</a>
            <a href="historico.php" class="botao escuro">Histórico</a>
        </div>
    </section>

    <section class="secao">
        <h2>Estacionamentos ativos</h2>

        <?php if (!$estacionamentosAtivos): ?>

            <div class="vazio">
                <p>Você não possui veículos estacionados neste momento.</p>
                <a href="vagas.php" class="botao">Consultar vagas disponíveis</a>
            </div>

        <?php else: ?>

            <?php foreach ($estacionamentosAtivos as $est): ?>
                <div class="item">
                    <strong>
                        <?= h($est["modelo"]) ?> — <?= h($est["placa"]) ?>
                    </strong>

                    <p>Vaga: <?= h($est["vaga_numero"]) ?></p>
                    <p>Cor: <?= h($est["cor"]) ?></p>
                    <p>
                        Entrada:
                        <?php
                        if (!empty($est["entrada"])) {
                            echo h(date(
                                "d/m/Y H:i",
                                strtotime($est["entrada"])
                            ));
                        } else {
                            echo "Não informada";
                        }
                        ?>
                    </p>
                </div>
            <?php endforeach; ?>

        <?php endif; ?>
    </section>

    <section class="secao">
        <h2>Meus veículos</h2>

        <?php if (!$veiculos): ?>

            <div class="vazio">
                <p>Você ainda não cadastrou veículos.</p>
                <a href="cadastrar-veiculo.php" class="botao">Cadastrar veículo</a>
            </div>

        <?php else: ?>

            <?php foreach ($veiculos as $veiculo): ?>
                <div class="item">
                    <strong>
                        <?= h($veiculo["modelo"]) ?> — <?= h($veiculo["placa"]) ?>
                    </strong>
                    <p>Cor: <?= h($veiculo["cor"]) ?></p>
                </div>
            <?php endforeach; ?>

            <div class="botoes">
                <a href="meus-veiculos.php" class="botao">
                    Ver todos os veículos
                </a>
            </div>

        <?php endif; ?>
    </section>

</main>

<footer>
    Park Point — Sistema de gerenciamento de estacionamento
</footer>

</body>
</html>
