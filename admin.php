

<?php
require_once __DIR__ . "/iniciar_sessao.php";
require_once "conexao.php";

// Impede que informações administrativas fiquem armazenadas em cache.
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

// Verifica se o usuário está autenticado.
if (!isset($_SESSION["usuario_id"])) {
    header("Location: entrar.php");
    exit;
}

// Valida o ID da sessão.
$usuario_id = filter_var(
    $_SESSION["usuario_id"],
    FILTER_VALIDATE_INT,
    ["options" => ["min_range" => 1]]
);

if ($usuario_id === false || $usuario_id === null) {
    session_unset();
    session_destroy();

    header("Location: entrar.php");
    exit;
}

// Confere o perfil e o nome atualizados diretamente no banco.
try {
    $stmt = $pdo->prepare("
        SELECT nome, perfil
        FROM usuarios
        WHERE id = ?
        LIMIT 1
    ");

    $stmt->execute([$usuario_id]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$usuario) {
        session_unset();
        session_destroy();

        header("Location: entrar.php");
        exit;
    }

    $perfil = (string) $usuario["perfil"];

    // Atualiza os dados da sessão.
    $_SESSION["perfil"] = $perfil;
    $_SESSION["usuario_nome"] = $usuario["nome"];

} catch (Throwable $e) {
    error_log(
        "Erro ao validar administrador: " . $e->getMessage()
    );

    http_response_code(500);
    exit("Não foi possível validar seu acesso. Tente novamente.");
}

// Somente administradores podem acessar esta página.
if ($perfil !== "admin") {
    header("Location: dashboard.php");
    exit;
}

// Marca a navegação administrativa.
$_SESSION["navegacao_admin"] = true;

// Função para proteger a saída de dados HTML.
function h($valor): string
{
    return htmlspecialchars(
        (string) ($valor ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}

// Inicializa as estatísticas.
$totalUsuarios = 0;
$totalVeiculos = 0;
$totalEstabelecimentos = 0;
$totalVagas = 0;
$vagasLivres = 0;
$vagasOcupadas = 0;

$estabelecimentos = [];

try {

    // Total de usuários cadastrados.
    $totalUsuarios = (int) $pdo->query("
        SELECT COUNT(*)
        FROM usuarios
    ")->fetchColumn();

    // Total de veículos ativos.
    $totalVeiculos = (int) $pdo->query("
        SELECT COUNT(*)
        FROM veiculos
        WHERE ativo = 1
    ")->fetchColumn();

    // Total de estabelecimentos.
    $totalEstabelecimentos = (int) $pdo->query("
        SELECT COUNT(*)
        FROM estabelecimentos
    ")->fetchColumn();

    // Total de vagas.
    $totalVagas = (int) $pdo->query("
        SELECT COUNT(*)
        FROM vagas
    ")->fetchColumn();

    // Total de vagas livres.
    $vagasLivres = (int) $pdo->query("
        SELECT COUNT(*)
        FROM vagas
        WHERE status = 'livre'
    ")->fetchColumn();

    // Total de vagas ocupadas.
    $vagasOcupadas = (int) $pdo->query("
        SELECT COUNT(*)
        FROM vagas
        WHERE status = 'ocupada'
    ")->fetchColumn();

    // Lista os estabelecimentos e seus indicadores.
    $stmt = $pdo->query("
        SELECT
            e.id,
            e.nome,
            e.endereco,
            e.telefone,
            e.valor_hora,
            e.total_vagas,

            COUNT(v.id) AS vagas_cadastradas,

            COALESCE(
                SUM(
                    CASE
                        WHEN v.status = 'livre' THEN 1
                        ELSE 0
                    END
                ),
                0
            ) AS vagas_livres,

            COALESCE(
                SUM(
                    CASE
                        WHEN v.status = 'ocupada' THEN 1
                        ELSE 0
                    END
                ),
                0
            ) AS vagas_ocupadas

        FROM estabelecimentos e

        LEFT JOIN vagas v
            ON v.estabelecimento_id = e.id

        GROUP BY
            e.id,
            e.nome,
            e.endereco,
            e.telefone,
            e.valor_hora,
            e.total_vagas

        ORDER BY e.id DESC
    ");

    $estabelecimentos = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Throwable $e) {

    error_log(
        "Erro ao carregar painel administrativo: " . $e->getMessage()
    );

    http_response_code(500);
    exit(
        "Não foi possível carregar os dados administrativos. Tente novamente."
    );
}
?>


<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Administração | Park Point</title>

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
            font-size: 14px;
            line-height: 1.6;
        }

        .secao-titulo {
            margin: 30px 0 15px;
            font-size: 20px;
            font-weight: 600;
        }

        .paineis {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 16px;
            margin-bottom: 30px;
        }

        .painel-link {
            display: block;
            background: var(--branco);
            color: var(--texto);
            text-decoration: none;
            padding: 22px;
            border-radius: 14px;
            border: 1px solid var(--borda);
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
            font-size: 26px;
            display: block;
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

        .marcador-atual {
            display: inline-block;
            margin-top: 12px;
            padding: 5px 9px;
            border-radius: 20px;
            color: var(--azul-escuro);
            background: #E0F5FC;
            font-size: 11px;
            font-weight: 600;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 16px;
            margin-bottom: 30px;
        }

        .stat {
            background: var(--branco);
            border: 1px solid var(--borda);
            border-radius: 14px;
            padding: 22px;
            box-shadow: 0 4px 16px rgba(23, 32, 51, .04);
        }

        .stat span {
            color: var(--cinza);
            font-size: 13px;
        }

        .stat strong {
            display: block;
            color: var(--azul-escuro);
            font-size: 30px;
            font-weight: 700;
            margin-top: 10px;
        }

        .acoes,
        .secao {
            background: var(--branco);
            border: 1px solid var(--borda);
            border-radius: 16px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 4px 16px rgba(23, 32, 51, .04);
        }

        .acoes h2,
        .secao h2 {
            margin-bottom: 20px;
            font-size: 19px;
            font-weight: 600;
        }

        .botoes {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }

        .botao {
            display: inline-block;
            padding: 12px 17px;
            border-radius: 9px;
            background: var(--azul);
            color: var(--branco);
            text-decoration: none;
            font-family: inherit;
            font-weight: 600;
            font-size: 13px;
            border: none;
            transition: .2s;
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

        .estabelecimento {
            border: 1px solid var(--borda);
            border-radius: 13px;
            padding: 22px;
            margin-top: 16px;
            background: #FAFBFC;
        }

        .estabelecimento h3 {
            margin-bottom: 10px;
            font-size: 17px;
            font-weight: 600;
        }

        .endereco {
            color: var(--cinza);
            margin-bottom: 18px;
            line-height: 1.6;
            font-size: 13px;
        }

        .dados {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 12px;
        }

        .dado {
            background: var(--branco);
            border-radius: 9px;
            padding: 14px;
            border: 1px solid var(--borda);
            overflow-wrap: anywhere;
        }

        .dado span {
            display: block;
            color: var(--cinza);
            font-size: 12px;
            margin-bottom: 7px;
        }

        .dado strong {
            font-size: 14px;
            font-weight: 600;
        }

        .vagas-status {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 16px;
        }

        .status {
            padding: 8px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .status.livre {
            background: #F0FDF4;
            color: var(--verde);
        }

        .status.ocupada {
            background: #FEF2F2;
            color: var(--vermelho);
        }

        .vazio {
            text-align: center;
            padding: 35px 15px;
            color: var(--cinza);
            line-height: 1.6;
            font-size: 13px;
        }

        footer {
            text-align: center;
            padding: 22px;
            color: var(--cinza);
            font-size: 12px;
        }

        @media (max-width: 1000px) {
            .paineis {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .stats {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 850px) {
            nav {
                flex-direction: column;
                align-items: flex-start;
            }

            .menu {
                justify-content: flex-start;
            }
        }

        @media (max-width: 550px) {
            .paineis,
            .stats,
            .dados {
                grid-template-columns: 1fr;
            }

            .container {
                width: calc(100% - 28px);
                margin-top: 25px;
            }

            .acoes,
            .secao {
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

    <a href="admin.php" class="logo">
        <span class="logo-p">P</span>ARK POINT
    </a>

    <div class="menu">
        <a href="admin.php" class="ativo">Administração</a>
        <a href="funcionario.php">Painel do funcionário</a>
        <a href="dashboard.php">Painel do cliente</a>
        <a href="vagas.php">Vagas</a>
        <a href="cadastro-estacionamento.php">Novo estacionamento</a>
        <a href="logout.php" class="sair">Sair</a>
    </div>

</nav>

<main class="container">

    <header class="cabecalho">
        <h1>Área administrativa</h1>

        <p>
            Bem-vindo à administração do Park Point.
            Escolha abaixo qual área deseja acessar.
        </p>
    </header>

    <h2 class="secao-titulo">Navegação entre painéis</h2>

    <div class="paineis">

        <a href="admin.php" class="painel-link atual">
            <span class="painel-icone">⚙️</span>
            <strong>Painel administrativo</strong>
            <p>Consulte as estatísticas e acompanhe os estacionamentos cadastrados.</p>
            <span class="marcador-atual">Você está aqui</span>
        </a>

        <a href="funcionario.php" class="painel-link">
            <span class="painel-icone">🅿️</span>
            <strong>Painel do funcionário</strong>
            <p>Consulte as vagas, acompanhe veículos estacionados e registre saídas.</p>
        </a>

        <a href="dashboard.php" class="painel-link">
            <span class="painel-icone">👤</span>
            <strong>Painel do cliente</strong>
            <p>Acesse a área de veículos, vagas, reservas e histórico.</p>
        </a>

    </div>

    <h2 class="secao-titulo">Resumo do sistema</h2>

    <div class="stats">

        <div class="stat">
            <span>Usuários cadastrados</span>
            <strong><?= $totalUsuarios ?></strong>
        </div>

        <div class="stat">
            <span>Veículos ativos</span>
            <strong><?= $totalVeiculos ?></strong>
        </div>

        <div class="stat">
            <span>Estacionamentos cadastrados</span>
            <strong><?= $totalEstabelecimentos ?></strong>
        </div>

        <div class="stat">
            <span>Vagas livres</span>
            <strong><?= $vagasLivres ?></strong>
        </div>

    </div>

    <h2 class="secao-titulo">Ocupação das vagas</h2>

    <div class="stats">

        <div class="stat">
            <span>Total de vagas</span>
            <strong><?= $totalVagas ?></strong>
        </div>

        <div class="stat">
            <span>Vagas ocupadas</span>
            <strong><?= $vagasOcupadas ?></strong>
        </div>

        <div class="stat">
            <span>Vagas livres</span>
            <strong><?= $vagasLivres ?></strong>
        </div>

        <div class="stat">
            <span>Vagas sem esses status</span>
            <strong><?= max(0, $totalVagas - $vagasLivres - $vagasOcupadas) ?></strong>
        </div>

    </div>

    <section class="acoes">

        <h2>Ações rápidas</h2>

        <div class="botoes">

            <a href="cadastro-estacionamento.php" class="botao">
                + Novo estacionamento
            </a>

            <a href="vagas.php" class="botao escuro">
                Ver vagas
            </a>

            <a href="funcionario.php" class="botao escuro">
                Abrir painel do funcionário
            </a>

            <a href="dashboard.php" class="botao escuro">
                Abrir painel do cliente
            </a>

        </div>

    </section>

    <section class="secao">

        <h2>Estacionamentos cadastrados</h2>

        <?php if (!$estabelecimentos): ?>

            <div class="vazio">
                <p>Nenhum estacionamento foi cadastrado ainda.</p>

                <a href="cadastro-estacionamento.php" class="botao">
                    Cadastrar estacionamento
                </a>
            </div>

        <?php else: ?>

            <?php foreach ($estabelecimentos as $est): ?>

                <?php
                $totalVagasEst = (int) $est["vagas_cadastradas"];
                $livres = (int) $est["vagas_livres"];
                $ocupadas = (int) $est["vagas_ocupadas"];
                ?>

                <article class="estabelecimento">

                    <h3><?= h($est["nome"]) ?></h3>

                    <div class="endereco">
                        📍 <?= h($est["endereco"]) ?>
                    </div>

                    <div class="dados">

                        <div class="dado">
                            <span>Vagas cadastradas</span>
                            <strong><?= $totalVagasEst ?></strong>
                        </div>

                        <div class="dado">
                            <span>Valor por hora</span>
                            <strong>
                                R$ <?= number_format(
                                    (float) $est["valor_hora"],
                                    2,
                                    ",",
                                    "."
                                ) ?>
                            </strong>
                        </div>

                        <div class="dado">
                            <span>Telefone</span>
                            <strong><?= h($est["telefone"]) ?></strong>
                        </div>

                    </div>

                    <div class="vagas-status">

                        <span class="status livre">
                            <?= $livres ?> vagas livres
                        </span>

                        <span class="status ocupada">
                            <?= $ocupadas ?> vagas ocupadas
                        </span>

                    </div>

                </article>

            <?php endforeach; ?>

        <?php endif; ?>

    </section>

</main>

<footer>
    Park Point &copy; <?= date("Y") ?>
    — Sistema de gerenciamento de estacionamento
</footer>

</body>
</html>
