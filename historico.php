

<?php
require_once __DIR__ . "/iniciar_sessao.php";
require_once __DIR__ . "/conexao.php";

// Impede o cache de informações privadas.
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

// Verifica se o usuário está autenticado.
if (!isset($_SESSION["usuario_id"])) {
    header("Location: entrar.php");
    exit;
}

$usuario_id = (int) $_SESSION["usuario_id"];

$perfil = "cliente";
$nome = "Usuário";
$historico = [];
$erro = null;

function h($valor): string
{
    return htmlspecialchars(
        (string) ($valor ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}

try {

    // Busca os dados atuais do usuário.
    $stmt = $pdo->prepare("
        SELECT id, nome, perfil
        FROM usuarios
        WHERE id = ?
        LIMIT 1
    ");

    $stmt->execute([$usuario_id]);
    $usuarioAtual = $stmt->fetch(PDO::FETCH_ASSOC);

    // Encerra a sessão se a conta não existir mais.
    if (!$usuarioAtual) {
        $_SESSION = [];
        session_destroy();

        header("Location: entrar.php");
        exit;
    }

    // Atualiza nome e perfil com os dados do banco.
    $nome = $usuarioAtual["nome"];
    $perfil = $usuarioAtual["perfil"];

    $_SESSION["usuario_nome"] = $nome;
    $_SESSION["perfil"] = $perfil;

    // Busca somente os estacionamentos finalizados
    // pertencentes aos veículos do usuário.
    $sql = "
        SELECT
            e.id,
            e.entrada,
            e.saida,
            v.numero AS vaga,
            ve.placa,
            ve.modelo,
            ve.cor
        FROM estacionamentos e
        INNER JOIN vagas v
            ON e.vaga_id = v.id
        INNER JOIN veiculos ve
            ON e.veiculo_id = ve.id
        WHERE ve.usuario_id = ?
          AND e.saida IS NOT NULL
        ORDER BY e.saida DESC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$usuario_id]);

    $historico = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Throwable $e) {

    error_log(
        "Erro ao carregar histórico: " . $e->getMessage()
    );

    http_response_code(500);

    $erro = "Não foi possível carregar o histórico. Tente novamente.";
}
?>


<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Histórico | Park Point</title>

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
        }

        body {
            min-height: 100vh;
            font-family: 'Poppins', sans-serif;
            background: var(--fundo);
            color: var(--texto);
        }

        a {
            text-decoration: none;
        }

        /* NAVBAR */

        .navbar {
            width: 100%;
            background: var(--branco);
            border-bottom: 1px solid var(--borda);
            box-shadow: 0 2px 12px rgba(15, 23, 42, 0.04);
        }

        .navbar-content {
            max-width: 1400px;
            min-height: 76px;
            margin: auto;
            padding: 14px 5%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            flex-wrap: wrap;
        }

        .logo {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            color: var(--texto);
            font-size: 22px;
            font-weight: 800;
            white-space: nowrap;
        }

        .logo-icon {
            width: 42px;
            height: 42px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            background: var(--azul);
            color: var(--branco);
            font-size: 24px;
        }

        .logo-point {
            color: var(--azul-escuro);
        }

        .nav {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            flex-wrap: wrap;
            gap: 5px;
        }

        .nav a {
            color: var(--cinza);
            padding: 9px 11px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            transition: 0.2s;
        }

        .nav a:hover,
        .nav a.ativo {
            background: #E8F7FD;
            color: var(--azul-escuro);
        }

        .nav a.sair {
            background: #FEF2F2;
            color: #B91C1C;
        }

        .nav a.sair:hover {
            background: #FEE2E2;
        }

        /* CONTEÚDO */

        .main {
            padding: 32px 5%;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
        }

        .voltar {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--azul-escuro);
            font-size: 13px;
            font-weight: 600;
            padding: 10px 15px;
            margin-bottom: 22px;
            border: 1px solid var(--borda);
            border-radius: 9px;
            background: var(--branco);
            transition: 0.2s;
        }

        .voltar:hover {
            background: #E8F7FD;
            border-color: var(--azul);
            transform: translateY(-1px);
        }

        .cabecalho {
            background: var(--branco);
            border: 1px solid var(--borda);
            border-radius: 16px;
            padding: 28px;
            margin-bottom: 25px;
            box-shadow: 0 4px 15px rgba(15, 23, 42, 0.04);
        }

        .cabecalho h1 {
            font-size: 27px;
            margin-bottom: 9px;
            color: var(--texto);
        }

        .cabecalho p {
            color: var(--cinza);
            font-size: 13px;
            line-height: 1.7;
        }

        /* RESUMO */

        .resumo {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 20px;
        }

        .resumo h2 {
            font-size: 19px;
            color: var(--texto);
        }

        .contador {
            background: #E8F7FD;
            color: var(--azul-escuro);
            padding: 8px 13px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
        }

        .erro {
            background: #FEF2F2;
            border: 1px solid #FECACA;
            color: #B91C1C;
            border-radius: 12px;
            padding: 16px;
            margin-bottom: 20px;
            font-size: 13px;
        }

        /* ESTADO VAZIO */

        .vazio {
            background: var(--branco);
            border: 1px solid var(--borda);
            border-radius: 15px;
            padding: 45px 25px;
            text-align: center;
            box-shadow: 0 4px 15px rgba(15, 23, 42, 0.04);
        }

        .vazio-icon {
            font-size: 42px;
            margin-bottom: 15px;
        }

        .vazio h2 {
            font-size: 20px;
            margin-bottom: 9px;
            color: var(--texto);
        }

        .vazio p {
            color: var(--cinza);
            font-size: 13px;
            line-height: 1.7;
            margin-bottom: 22px;
        }

        .botao {
            display: inline-block;
            background: var(--azul);
            color: var(--branco);
            padding: 12px 18px;
            border-radius: 9px;
            font-size: 13px;
            font-weight: 600;
            transition: 0.2s;
        }

        .botao:hover {
            background: var(--azul-escuro);
            transform: translateY(-1px);
        }

        /* REGISTROS */

        .lista {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px;
        }

        .registro {
            min-width: 0;
            background: var(--branco);
            border: 1px solid var(--borda);
            border-radius: 14px;
            padding: 23px;
            box-shadow: 0 4px 15px rgba(15, 23, 42, 0.04);
            transition: 0.2s;
        }

        .registro:hover {
            transform: translateY(-2px);
            border-color: #BAE6FD;
            box-shadow: 0 8px 20px rgba(15, 23, 42, 0.07);
        }

        .registro-topo {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 20px;
        }

        .vaga {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .vaga-icon {
            width: 46px;
            height: 46px;
            border-radius: 11px;
            background: #E8F7FD;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
        }

        .vaga-texto small,
        .dado small,
        .veiculo-info small {
            display: block;
            color: var(--cinza);
            font-size: 11px;
            margin-bottom: 5px;
        }

        .vaga-texto strong {
            color: var(--texto);
            font-size: 18px;
        }

        .status {
            background: #DCFCE7;
            color: var(--verde);
            padding: 7px 11px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 700;
        }

        .dados {
            border-top: 1px solid var(--borda);
            border-bottom: 1px solid var(--borda);
            padding: 17px 0;
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 15px;
        }

        .dado strong {
            display: block;
            color: #334155;
            font-size: 12px;
            line-height: 1.6;
            overflow-wrap: anywhere;
        }

        .veiculo {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-top: 18px;
        }

        .veiculo-icon {
            width: 42px;
            height: 42px;
            flex-shrink: 0;
            border-radius: 10px;
            background: #EFF6FF;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
        }

        .veiculo-info {
            min-width: 0;
        }

        .veiculo-info strong {
            display: block;
            color: #334155;
            font-size: 13px;
            overflow-wrap: anywhere;
        }

        .tempo {
            margin-top: 18px;
            padding: 12px 14px;
            background: #F1F5F9;
            border-radius: 10px;
            color: var(--cinza);
            font-size: 12px;
        }

        .tempo strong {
            color: var(--azul-escuro);
        }

        /* RODAPÉ */

        footer {
            text-align: center;
            padding: 22px 15px;
            color: #94A3B8;
            font-size: 12px;
        }

        /* RESPONSIVIDADE */

        @media (max-width: 950px) {
            .navbar-content {
                flex-direction: column;
                align-items: flex-start;
            }

            .nav {
                justify-content: flex-start;
                width: 100%;
            }

            .lista {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 600px) {
            .navbar-content {
                padding: 16px 5%;
            }

            .nav a {
                padding: 8px;
                font-size: 11px;
            }

            .main {
                padding: 22px 4% 30px;
            }

            .cabecalho {
                padding: 23px 19px;
            }

            .cabecalho h1 {
                font-size: 23px;
            }

            .registro {
                padding: 19px;
            }

            .dados {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

<header class="navbar">
    <div class="navbar-content">

        <a href="dashboard.php" class="logo">
            <span class="logo-icon">P</span>
            <span>Park <span class="logo-point">Point</span></span>
        </a>

        <nav class="nav">

            <?php if ($perfil === "admin"): ?>
                <a href="admin.php">Administração</a>
            <?php endif; ?>

            <?php if ($perfil === "funcionario" || $perfil === "admin"): ?>
                <a href="funcionario.php">Funcionário</a>
            <?php endif; ?>

            <a href="dashboard.php">Início</a>
            <a href="vagas.php">Vagas</a>
            <a href="meus-veiculos.php">Meus veículos</a>
            <a href="minhas-reservas.php">Minhas reservas</a>
            <a href="historico.php" class="ativo">Histórico</a>
            <a href="logout.php" class="sair">Sair</a>

        </nav>
    </div>
</header>

<main class="main">
    <div class="container">

        <?php if ($perfil === "admin"): ?>
            <a href="admin.php" class="voltar">← Voltar ao painel administrativo</a>
        <?php elseif ($perfil === "funcionario"): ?>
            <a href="funcionario.php" class="voltar">← Voltar ao painel do funcionário</a>
        <?php else: ?>
            <a href="dashboard.php" class="voltar">← Voltar ao meu painel</a>
        <?php endif; ?>

        <section class="cabecalho">
            <h1>Histórico de estacionamentos</h1>

            <p>
                Olá, <?= h($nome) ?>!
                Consulte seus estacionamentos finalizados,
                os horários de entrada e saída e os veículos utilizados.
            </p>
        </section>

        <?php if ($erro): ?>

            <div class="erro">
                <?= h($erro) ?>
            </div>

        <?php elseif (empty($historico)): ?>

            <section class="vazio">
                <div class="vazio-icon">📋</div>

                <h2>Seu histórico está vazio</h2>

                <p>
                    Quando você finalizar um estacionamento,
                    os registros aparecerão aqui.
                </p>

                <a href="vagas.php" class="botao">
                    Encontrar uma vaga
                </a>
            </section>

        <?php else: ?>

            <div class="resumo">
                <h2>Estacionamentos anteriores</h2>

                <span class="contador">
                    <?= count($historico) ?>
                    <?= count($historico) === 1 ? "registro" : "registros" ?>
                </span>
            </div>

            <section class="lista">

                <?php foreach ($historico as $registro): ?>

                    <?php
                    $inicio = strtotime($registro["entrada"]);
                    $fim = strtotime($registro["saida"]);

                    $entrada = $inicio
                        ? date("d/m/Y H:i", $inicio)
                        : "Não informado";

                    $saida = $fim
                        ? date("d/m/Y H:i", $fim)
                        : "Não informado";

                    $tempo = "";

                    if ($inicio && $fim && $fim >= $inicio) {
                        $segundos = $fim - $inicio;
                        $horas = intdiv($segundos, 3600);
                        $minutos = intdiv($segundos % 3600, 60);

                        if ($horas > 0) {
                            $tempo .= $horas .
                                ($horas === 1 ? " hora " : " horas ");
                        }

                        $tempo .= $minutos . " min";
                    }
                    ?>

                    <article class="registro">

                        <div class="registro-topo">

                            <div class="vaga">
                                <div class="vaga-icon">🅿️</div>

                                <div class="vaga-texto">
                                    <small>Vaga utilizada</small>
                                    <strong>Nº <?= h($registro["vaga"]) ?></strong>
                                </div>
                            </div>

                            <span class="status">FINALIZADA</span>

                        </div>

                        <div class="dados">

                            <div class="dado">
                                <small>Entrada</small>
                                <strong><?= h($entrada) ?></strong>
                            </div>

                            <div class="dado">
                                <small>Saída</small>
                                <strong><?= h($saida) ?></strong>
                            </div>

                        </div>

                        <div class="veiculo">

                            <div class="veiculo-icon">🚗</div>

                            <div class="veiculo-info">
                                <small>Veículo utilizado</small>

                                <strong>
                                    <?= h($registro["modelo"] ?: "Modelo não informado") ?>
                                    — <?= h($registro["placa"]) ?>
                                </strong>

                                <?php if (!empty($registro["cor"])): ?>
                                    <small>Cor: <?= h($registro["cor"]) ?></small>
                                <?php endif; ?>
                            </div>

                        </div>

                        <?php if ($tempo !== ""): ?>
                            <div class="tempo">
                                ⏱ Tempo estacionado:
                                <strong><?= h($tempo) ?></strong>
                            </div>
                        <?php endif; ?>

                    </article>

                <?php endforeach; ?>

            </section>

        <?php endif; ?>

    </div>
</main>

<footer>
    Park Point &copy; <?= date("Y") ?> — Sistema de gerenciamento de estacionamento
</footer>

</body>
</html>
