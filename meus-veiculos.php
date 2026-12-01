

<?php
require_once __DIR__ . "/iniciar_sessao.php";
require_once __DIR__ . "/conexao.php";

// Impede o armazenamento de dados privados no cache.
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

// Verifica a autenticação.
if (!isset($_SESSION["usuario_id"])) {
    header("Location: entrar.php");
    exit;
}

$usuario_id = (int) $_SESSION["usuario_id"];

$perfil = "cliente";
$nome = "Usuário";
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

    // Confere se a conta ainda existe e busca o perfil atualizado.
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

    $nome = $usuarioAtual["nome"];
    $perfil = $usuarioAtual["perfil"];

    $_SESSION["usuario_nome"] = $nome;
    $_SESSION["perfil"] = $perfil;

    // Gera o token CSRF utilizado no formulário de exclusão.
    if (
        !isset($_SESSION["csrf_token"]) ||
        !is_string($_SESSION["csrf_token"]) ||
        $_SESSION["csrf_token"] === ""
    ) {
        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
    }

    $csrf_token = $_SESSION["csrf_token"];

    // Busca somente os veículos ativos pertencentes ao usuário.
    $stmt = $pdo->prepare("
        SELECT id, placa, modelo, cor
        FROM veiculos
        WHERE usuario_id = ?
          AND ativo = 1
        ORDER BY id DESC
    ");

    $stmt->execute([$usuario_id]);
    $veiculos = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Throwable $e) {

    error_log(
        "Erro ao carregar veículos: " . $e->getMessage()
    );

    http_response_code(500);

    exit(
        "Não foi possível carregar seus veículos. "
        . "Tente novamente mais tarde."
    );
}

// Define o painel de acordo com o perfil atualizado.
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

    <title>Meus veículos | Park Point</title>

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
            --vermelho: #B91C1C;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: var(--fundo);
            color: var(--texto);
        }

        nav {
            min-height: 70px;
            background: var(--branco);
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
            letter-spacing: .5px;
        }

        .logo-p {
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
            width: min(1100px, 92%);
            margin: 35px auto 50px;
        }

        .cabecalho {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            flex-wrap: wrap;
            margin-bottom: 22px;
        }

        .cabecalho h1 {
            margin-bottom: 8px;
            font-size: 29px;
        }

        .cabecalho p {
            color: var(--cinza);
            line-height: 1.6;
            font-size: 14px;
        }

        .botoes-topo {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .botao {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 12px 18px;
            border: none;
            border-radius: 10px;
            background: var(--azul);
            color: white;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: .2s;
        }

        .botao:hover {
            background: var(--azul-escuro);
            transform: translateY(-2px);
        }

        .botao-secundario {
            background: white;
            color: var(--azul-escuro);
            border: 1px solid var(--borda);
        }

        .botao-secundario:hover {
            background: #EAF8FF;
            border-color: var(--azul);
        }

        .painel-seletor {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 28px;
        }

        .atalho {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 11px 15px;
            border: 1px solid var(--borda);
            border-radius: 10px;
            background: white;
            color: var(--texto);
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            transition: .2s;
        }

        .atalho:hover {
            border-color: var(--azul);
            color: var(--azul-escuro);
        }

        .resumo {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            flex-wrap: wrap;
            background: white;
            border: 1px solid var(--borda);
            border-radius: 14px;
            padding: 18px 22px;
            margin-bottom: 22px;
        }

        .resumo span {
            color: var(--cinza);
            font-size: 13px;
        }

        .resumo strong {
            font-size: 22px;
            color: var(--azul-escuro);
        }

        .veiculos-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 20px;
        }

        .veiculo-card {
            background: white;
            border: 1px solid var(--borda);
            border-radius: 16px;
            padding: 22px;
            box-shadow: 0 4px 15px rgba(16, 24, 39, .04);
            transition: .2s;
            min-width: 0;
        }

        .veiculo-card:hover {
            transform: translateY(-3px);
            border-color: #B7E8FF;
            box-shadow: 0 10px 24px rgba(16, 24, 39, .08);
        }

        .veiculo-topo {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 18px;
        }

        .veiculo-icone {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 48px;
            height: 48px;
            background: #EAF8FF;
            border-radius: 12px;
            font-size: 25px;
        }

        .etiqueta {
            padding: 6px 9px;
            border-radius: 20px;
            background: #EAF8FF;
            color: #007BB8;
            font-size: 10px;
            font-weight: 700;
        }

        .veiculo-modelo {
            margin-bottom: 12px;
            font-size: 19px;
            overflow-wrap: anywhere;
        }

        .veiculo-placa {
            display: inline-block;
            margin-bottom: 18px;
            padding: 8px 11px;
            border: 2px solid #D5DCE6;
            border-radius: 6px;
            background: #F8FAFC;
            color: var(--texto);
            font-weight: 700;
            letter-spacing: 1px;
            font-size: 13px;
        }

        .veiculo-info {
            border-top: 1px solid var(--borda);
            padding-top: 15px;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .info-linha {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            font-size: 13px;
        }

        .info-linha span:first-child {
            color: var(--cinza);
        }

        .info-linha span:last-child {
            color: var(--texto);
            font-weight: 600;
            text-align: right;
            overflow-wrap: anywhere;
        }

        .acoes {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }

        .acao {
            flex: 1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 10px 8px;
            border-radius: 9px;
            text-decoration: none;
            font-family: inherit;
            font-size: 12px;
            font-weight: 600;
            transition: .2s;
        }

        .editar {
            background: #EAF8FF;
            color: #007BB8;
        }

        .editar:hover {
            background: #D6F1FF;
        }

        .excluir {
            background: #FEF2F2;
            color: var(--vermelho);
        }

        .excluir:hover {
            background: #FEE2E2;
        }

        .vazio {
            background: white;
            border: 1px dashed #CBD5E1;
            border-radius: 16px;
            padding: 50px 22px;
            text-align: center;
        }

        .vazio-icone {
            font-size: 45px;
            margin-bottom: 14px;
        }

        .vazio h2 {
            margin-bottom: 10px;
            font-size: 21px;
        }

        .vazio p {
            max-width: 450px;
            margin: 0 auto 22px;
            color: var(--cinza);
            line-height: 1.7;
            font-size: 13px;
        }

        footer {
            text-align: center;
            padding: 22px;
            color: var(--cinza);
            font-size: 12px;
        }

        @media (max-width: 900px) {
            .veiculos-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 650px) {
            nav {
                padding: 16px 4%;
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

            .cabecalho h1 {
                font-size: 25px;
            }

            .botoes-topo {
                width: 100%;
            }

            .botoes-topo .botao {
                flex: 1;
            }

            .veiculos-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

<nav>
    <a href="<?= h($painel_url) ?>" class="logo">
        <span class="logo-p">P</span>ARK POINT
    </a>

    <div class="menu">
        <a href="<?= h($painel_url) ?>"><?= h($painel_nome) ?></a>
        <a href="vagas.php">Vagas</a>

        <?php if ($perfil === "admin"): ?>
            <a href="funcionario.php">Funcionário</a>
            <a href="cadastro-estacionamento.php">Estacionamentos</a>
        <?php elseif ($perfil === "funcionario"): ?>
            <a href="minhas-reservas.php">Reservas</a>
        <?php else: ?>
            <a href="meus-veiculos.php" class="ativo">Meus veículos</a>
            <a href="minhas-reservas.php">Reservas</a>
            <a href="historico.php">Histórico</a>
        <?php endif; ?>

        <a href="logout.php">Sair</a>
    </div>
</nav>

<main class="container">

    <header class="cabecalho">
        <div>
            <h1>Meus veículos 🚗</h1>
            <p>Gerencie os veículos cadastrados na sua conta.</p>
        </div>

        <div class="botoes-topo">
            <a href="catalogo-veiculos.php" class="botao botao-secundario">
                🔎 Explorar catálogo
            </a>

            <a href="cadastrar-veiculo.php" class="botao">
                + Adicionar veículo
            </a>
        </div>
    </header>

    <div class="painel-seletor">
        <a href="<?= h($painel_url) ?>" class="atalho">
            ← Voltar ao painel
        </a>

        <?php if ($perfil === "admin"): ?>
            <a href="funcionario.php" class="atalho">Painel do funcionário</a>
            <a href="dashboard.php" class="atalho">Painel do cliente</a>
        <?php elseif ($perfil === "funcionario"): ?>
            <a href="admin.php" class="atalho">Painel administrativo</a>
            <a href="dashboard.php" class="atalho">Painel do cliente</a>
        <?php endif; ?>
    </div>

    <section class="resumo">
        <span>Veículos ativos na sua conta</span>
        <strong><?= count($veiculos) ?></strong>
    </section>

    <?php if ($veiculos): ?>

        <div class="veiculos-grid">

            <?php foreach ($veiculos as $veiculo): ?>

                <article class="veiculo-card">

                    <div class="veiculo-topo">
                        <div class="veiculo-icone">🚗</div>
                        <span class="etiqueta">ATIVO</span>
                    </div>

                    <h2 class="veiculo-modelo">
                        <?= h($veiculo["modelo"]) ?>
                    </h2>

                    <div class="veiculo-placa">
                        <?= h($veiculo["placa"]) ?>
                    </div>

                    <div class="veiculo-info">

                        <div class="info-linha">
                            <span>Modelo</span>
                            <span><?= h($veiculo["modelo"]) ?></span>
                        </div>

                        <div class="info-linha">
                            <span>Cor</span>
                            <span><?= h($veiculo["cor"]) ?></span>
                        </div>

                    </div>

                    <div class="acoes">

                        <a
                            href="editar-veiculos.php?id=<?= (int) $veiculo["id"] ?>"
                            class="acao editar"
                        >✏️ Editar</a>

                        <form
                            action="excluir-veiculo.php"
                            method="POST"
                            style="flex: 1;"
                            onsubmit="return confirm('Deseja realmente remover este veículo da sua lista? O histórico será preservado.');"
                        >

                            <input
                                type="hidden"
                                name="id"
                                value="<?= (int) $veiculo["id"] ?>"
                            >

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= h($csrf_token) ?>"
                            >

                            <button
                                type="submit"
                                class="acao excluir"
                                style="width: 100%; border: none; cursor: pointer;"
                            >🗑️ Excluir</button>

                        </form>

                    </div>

                </article>

            <?php endforeach; ?>

        </div>

    <?php else: ?>

        <section class="vazio">
            <div class="vazio-icone">🚗</div>

            <h2>Nenhum veículo cadastrado</h2>

            <p>
                Cadastre seu primeiro veículo manualmente ou explore
                nosso catálogo para encontrar seu modelo.
            </p>

            <div class="botoes-topo" style="justify-content:center;">

                <a href="catalogo-veiculos.php" class="botao botao-secundario">
                    🔎 Explorar catálogo
                </a>

                <a href="cadastrar-veiculo.php" class="botao">
                    + Cadastrar veículo
                </a>

            </div>
        </section>

    <?php endif; ?>

</main>

<footer>
    Park Point © <?= date("Y") ?> — Sistema de gerenciamento de estacionamento
</footer>

</body>
</html>
