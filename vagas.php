
<?php
require_once __DIR__ . "/iniciar_sessao.php";
require_once __DIR__ . "/conexao.php";

// Impede o armazenamento de informações privadas no cache.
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
$estabelecimentos = [];
$estabelecimento = null;
$estabelecimento_id = 0;
$vagas = [];
$erro = "";

// Protege a saída de informações.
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

    // Encerra a sessão caso o usuário não exista mais.
    if (!$usuarioAtual) {
        header("Location: logout.php");
        exit;
    }

    $nome = $usuarioAtual["nome"];
    $perfil = $usuarioAtual["perfil"];

    // Atualiza os dados da sessão.
    $_SESSION["usuario_nome"] = $nome;
    $_SESSION["perfil"] = $perfil;

    // Busca os estacionamentos conforme o perfil.
    if ($perfil === "admin") {

        // Administrador visualiza somente seus próprios estabelecimentos.
        $stmt = $pdo->prepare("
            SELECT id, nome, endereco, valor_hora
            FROM estabelecimentos
            WHERE usuario_id = ?
            ORDER BY nome
        ");

        $stmt->execute([$usuario_id]);

    } else {

        // Clientes e funcionários visualizam todos os estabelecimentos.
        $stmt = $pdo->query("
            SELECT id, nome, endereco, valor_hora
            FROM estabelecimentos
            ORDER BY nome
        ");
    }

    $estabelecimentos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Seleciona o estabelecimento solicitado.
    if (!empty($estabelecimentos)) {

        $id_solicitado = filter_input(
            INPUT_GET,
            "estabelecimento",
            FILTER_VALIDATE_INT
        );

        $estabelecimento_id = (
            $id_solicitado !== false &&
            $id_solicitado !== null &&
            $id_solicitado > 0
        ) ? (int) $id_solicitado : (int) $estabelecimentos[0]["id"];

        // Confirma que o estabelecimento pertence à lista permitida.
        foreach ($estabelecimentos as $est) {

            if ((int) $est["id"] === $estabelecimento_id) {
                $estabelecimento = $est;
                break;
            }
        }

        // Seleciona o primeiro estabelecimento disponível
        // caso o solicitado não exista ou não esteja autorizado.
        if (!$estabelecimento) {
            $estabelecimento = $estabelecimentos[0];
            $estabelecimento_id = (int) $estabelecimento["id"];
        }

        // Busca somente as vagas do estabelecimento selecionado.
        $stmt = $pdo->prepare("
            SELECT id, numero, status
            FROM vagas
            WHERE estabelecimento_id = ?
            ORDER BY numero
        ");

        $stmt->execute([$estabelecimento_id]);

        $vagas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

} catch (Throwable $e) {

    error_log(
        "Erro ao carregar vagas: " . $e->getMessage()
    );

    http_response_code(500);

    $erro = "Não foi possível carregar os estacionamentos. Tente novamente.";

    $estabelecimentos = [];
    $estabelecimento = null;
    $vagas = [];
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
    <title>Vagas | Park Point</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        * {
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
            margin: 0;
            font-family: 'Poppins', sans-serif;
            background: var(--fundo);
            color: var(--texto);
        }

        nav {
            min-height: 70px;
            background: var(--branco);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            padding: 15px 5%;
            flex-wrap: wrap;
            border-bottom: 1px solid var(--borda);
            box-shadow: 0 2px 10px rgba(16, 24, 39, .04);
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
            gap: 8px;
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
            margin-bottom: 28px;
        }

        .cabecalho h1 {
            margin: 0 0 10px;
            font-size: 30px;
            font-weight: 700;
        }

        .cabecalho p {
            margin: 0;
            color: var(--cinza);
            line-height: 1.6;
            font-size: 14px;
        }

        .painel-seletor {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin: 22px 0;
        }

        .atalho {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 11px 15px;
            border: 1px solid var(--borda);
            border-radius: 10px;
            background: white;
            color: var(--texto);
            text-decoration: none;
            font-weight: 600;
            font-size: 13px;
            transition: .2s;
        }

        .atalho:hover {
            border-color: var(--azul);
            color: var(--azul-escuro);
            transform: translateY(-2px);
        }

        .cartao {
            background: white;
            border: 1px solid var(--borda);
            border-radius: 16px;
            padding: 24px;
            margin-bottom: 24px;
            box-shadow: 0 4px 15px rgba(16, 24, 39, .04);
        }

        .cartao h2 {
            margin-top: 0;
            font-size: 19px;
            font-weight: 700;
        }

        .estabelecimentos {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 18px;
        }

        .estabelecimento {
            padding: 12px 16px;
            background: white;
            border: 1px solid var(--borda);
            border-radius: 10px;
            color: var(--texto);
            text-decoration: none;
            font-weight: 600;
            font-size: 13px;
            transition: .2s;
        }

        .estabelecimento:hover {
            border-color: var(--azul);
            color: var(--azul-escuro);
        }

        .estabelecimento.ativo {
            background: var(--azul);
            border-color: var(--azul);
            color: white;
        }

        .detalhes h2 {
            margin: 0 0 14px;
        }

        .detalhes p {
            margin: 9px 0;
            color: var(--cinza);
            line-height: 1.5;
            font-size: 14px;
        }

        .legenda {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            margin: 20px 0;
        }

        .legenda-item {
            display: flex;
            align-items: center;
            gap: 8px;
            color: var(--cinza);
            font-size: 13px;
        }

        .bolinha {
            width: 12px;
            height: 12px;
            border-radius: 50%;
        }

        .bolinha.verde {
            background: var(--verde);
        }

        .bolinha.vermelha {
            background: var(--vermelho);
        }

        .estacionamento {
            background: #172033;
            padding: 28px;
            border-radius: 16px;
            box-shadow: 0 5px 18px rgba(16, 24, 39, .08);
        }

        .entrada {
            color: white;
            text-align: center;
            font-weight: 600;
            font-size: 13px;
            padding: 13px;
            margin-bottom: 25px;
            border: 1px dashed #718096;
            border-radius: 8px;
            letter-spacing: 1px;
        }

        .vagas {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 16px;
        }

        .vaga {
            min-height: 115px;
            padding: 12px;
            border-radius: 12px;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            text-align: center;
            font-weight: 600;
        }

        a.vaga {
            text-decoration: none;
        }

        .vaga.livre {
            background: var(--verde);
            transition: transform .2s, background .2s;
        }

        .vaga.livre:hover {
            background: #166534;
            transform: translateY(-3px);
        }

        .vaga.ocupada {
            background: var(--vermelho);
            cursor: not-allowed;
        }

        .numero {
            font-size: 28px;
            font-weight: 700;
        }

        .status {
            margin-top: 9px;
            font-size: 10px;
            line-height: 1.4;
            font-weight: 600;
        }

        .mensagem {
            padding: 30px 15px;
            text-align: center;
            color: white;
            line-height: 1.6;
            font-size: 14px;
        }

        .sem-estacionamento {
            text-align: center;
            padding: 45px 20px;
        }

        .sem-estacionamento p {
            color: var(--cinza);
            line-height: 1.6;
            font-size: 14px;
        }

        .botao {
            display: inline-block;
            padding: 12px 18px;
            border-radius: 9px;
            background: var(--azul);
            color: white;
            text-decoration: none;
            font-weight: 600;
            font-size: 13px;
            transition: .2s;
        }

        .botao:hover {
            background: var(--azul-escuro);
        }

        footer {
            text-align: center;
            padding: 22px;
            color: var(--cinza);
            font-size: 12px;
        }

        @media (max-width: 750px) {
            nav {
                padding: 16px 4%;
            }

            .menu {
                width: 100%;
            }

            .menu a {
                padding: 9px;
                font-size: 12px;
            }

            .vagas {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .estacionamento {
                padding: 18px;
            }

            .cabecalho h1 {
                font-size: 25px;
            }

            .cartao {
                padding: 18px;
            }
        }

        @media (max-width: 380px) {
            .vagas {
                gap: 10px;
            }

            .vaga {
                min-height: 100px;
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
        <a href="vagas.php" class="ativo">Vagas</a>

        <?php if ($perfil === "admin"): ?>
            <a href="funcionario.php">Funcionário</a>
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
    <header class="cabecalho">
        <h1>Encontre sua vaga</h1>
        <p>Escolha um estacionamento e veja quais vagas estão disponíveis.</p>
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

    <?php if ($erro !== ""): ?>

        <section class="cartao sem-estacionamento">
            <h2>Não foi possível carregar as vagas</h2>
            <p><?= h($erro) ?></p>
        </section>

    <?php elseif (!$estabelecimentos): ?>

        <section class="cartao sem-estacionamento">
            <h2>Nenhum estacionamento cadastrado</h2>
            <p>
                Ainda não há estacionamentos disponíveis para mostrar.
                <?php if ($perfil === "admin"): ?>
                    Cadastre um estacionamento para começar.
                <?php endif; ?>
            </p>

            <?php if ($perfil === "admin"): ?>
                <a href="cadastro-estacionamento.php" class="botao">
                    Cadastrar estacionamento
                </a>
            <?php endif; ?>
        </section>

    <?php else: ?>

        <section class="cartao">
            <h2>Escolha um estacionamento</h2>

            <div class="estabelecimentos">
                <?php foreach ($estabelecimentos as $est): ?>
                    <a
                        href="vagas.php?estabelecimento=<?= (int) $est["id"] ?>"
                        class="estabelecimento <?= ((int) $est["id"] === $estabelecimento_id) ? "ativo" : "" ?>"
                    >
                        <?= h($est["nome"]) ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="cartao detalhes">
            <h2><?= h($estabelecimento["nome"]) ?></h2>

            <p>📍 <?= h($estabelecimento["endereco"]) ?></p>

            <p>
                💰 R$ <?= number_format(
                    (float) $estabelecimento["valor_hora"],
                    2,
                    ",",
                    "."
                ) ?> por hora
            </p>
        </section>

        <div class="legenda">
            <div class="legenda-item">
                <span class="bolinha verde"></span>
                Vaga livre
            </div>

            <div class="legenda-item">
                <span class="bolinha vermelha"></span>
                Vaga ocupada
            </div>
        </div>

        <section class="estacionamento">
            <div class="entrada">ENTRADA / SAÍDA</div>

            <?php if (!$vagas): ?>
                <div class="mensagem">
                    Nenhuma vaga cadastrada neste estacionamento.
                </div>
            <?php else: ?>
                <div class="vagas">
                    <?php foreach ($vagas as $vaga): ?>
                        <?php if ($vaga["status"] === "livre"): ?>
                            <a
                                href="reservar.php?id=<?= (int) $vaga["id"] ?>"
                                class="vaga livre"
                                aria-label="Reservar vaga <?= h($vaga["numero"]) ?>"
                            >
                                <span class="numero"><?= h($vaga["numero"]) ?></span>
                                <span class="status">CLIQUE PARA RESERVAR</span>
                            </a>
                        <?php else: ?>
                            <div
                                class="vaga ocupada"
                                aria-label="Vaga <?= h($vaga["numero"]) ?> ocupada"
                            >
                                <span class="numero"><?= h($vaga["numero"]) ?></span>
                                <span class="status">OCUPADA</span>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

    <?php endif; ?>
</main>

<footer>
    Park Point © <?= date("Y") ?> — Sistema de gerenciamento de estacionamento
</footer>

</body>
</html>
