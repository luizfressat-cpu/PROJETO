
<?php
session_start();
require_once "conexao.php";

// Verifica o login
if (!isset($_SESSION["usuario_id"])) {
    header("Location: entrar.php");
    exit;
}

$usuario_id = (int) $_SESSION["usuario_id"];
$perfil = $_SESSION["perfil"] ?? "cliente";
$nome = $_SESSION["usuario_nome"] ?? "Usuário";

// Token de segurança para cancelamento
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$reservas = [];
$erro = "";

function h($valor): string
{
    return htmlspecialchars(
        (string) ($valor ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}

try {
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
        INNER JOIN vagas v ON e.vaga_id = v.id
        INNER JOIN veiculos ve ON e.veiculo_id = ve.id
        WHERE ve.usuario_id = ?
        ORDER BY
            CASE WHEN e.saida IS NULL THEN 0 ELSE 1 END,
            e.id DESC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$usuario_id]);
    $reservas = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Throwable $e) {
    error_log("Erro ao carregar reservas: " . $e->getMessage());
    $erro = "Não foi possível carregar suas movimentações. Tente novamente.";
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Minhas reservas | Park Point</title>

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
            min-height: 100vh;
            font-family: 'Poppins', sans-serif;
            background: var(--fundo);
            color: var(--texto);
        }

        /* NAVBAR */

        header {
            min-height: 76px;
            padding: 14px 5%;
            background: var(--branco);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            flex-wrap: wrap;
            border-bottom: 1px solid var(--borda);
            box-shadow: 0 2px 12px rgba(15, 23, 42, 0.04);
        }

        .logo {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            color: var(--texto);
            text-decoration: none;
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

        nav {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            flex-wrap: wrap;
            gap: 5px;
        }

        nav a {
            padding: 9px 11px;
            border-radius: 8px;
            color: var(--cinza);
            text-decoration: none;
            font-size: 12px;
            font-weight: 600;
            transition: 0.2s;
        }

        nav a:hover,
        nav a.ativo {
            background: #E8F7FD;
            color: var(--azul-escuro);
        }

        nav a.sair {
            background: #FEF2F2;
            color: var(--vermelho);
        }

        nav a.sair:hover {
            background: #FEE2E2;
        }

        /* CONTEÚDO */

        main {
            width: 90%;
            max-width: 1100px;
            margin: 35px auto 45px;
        }

        .voltar-area {
            margin-bottom: 25px;
        }

        .voltar {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 15px;
            border: 1px solid var(--borda);
            border-radius: 9px;
            background: var(--branco);
            color: var(--azul-escuro);
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            transition: 0.2s;
        }

        .voltar:hover {
            background: #E8F7FD;
            border-color: var(--azul);
            transform: translateY(-1px);
        }

        .cabecalho {
            margin-bottom: 27px;
        }

        .cabecalho h1 {
            margin-bottom: 8px;
            color: var(--texto);
            font-size: 29px;
            font-weight: 700;
        }

        .cabecalho p {
            color: var(--cinza);
            font-size: 14px;
            line-height: 1.7;
        }

        /* RESUMO */

        .resumo {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            padding: 18px 21px;
            margin-bottom: 22px;
            border: 1px solid var(--borda);
            border-radius: 12px;
            background: var(--branco);
        }

        .resumo strong {
            color: var(--texto);
            font-size: 14px;
        }

        .resumo span {
            color: var(--cinza);
            font-size: 13px;
        }

        .mensagem {
            padding: 18px;
            margin-bottom: 20px;
            border-radius: 12px;
            background: #FFF7ED;
            border: 1px solid #FED7AA;
            color: #9A3412;
            font-size: 14px;
            line-height: 1.6;
        }

        /* CARTÕES */

        .lista {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 20px;
        }

        .reserva {
            min-width: 0;
            padding: 23px;
            border: 1px solid var(--borda);
            border-radius: 14px;
            background: var(--branco);
            box-shadow: 0 4px 15px rgba(15, 23, 42, 0.04);
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .reserva:hover {
            transform: translateY(-2px);
            box-shadow: 0 7px 20px rgba(15, 23, 42, 0.07);
        }

        .reserva-topo {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            padding-bottom: 17px;
            margin-bottom: 18px;
            border-bottom: 1px solid var(--borda);
        }

        .reserva h2 {
            color: var(--texto);
            font-size: 18px;
            font-weight: 700;
        }

        .status {
            display: inline-block;
            padding: 6px 11px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            white-space: nowrap;
        }

        .status.ativa {
            background: #DCFCE7;
            color: var(--verde);
        }

        .status.finalizada {
            background: #F1F5F9;
            color: #475569;
        }

        .detalhe {
            margin-bottom: 12px;
            color: var(--cinza);
            font-size: 13px;
            line-height: 1.7;
            overflow-wrap: anywhere;
        }

        .detalhe strong {
            color: var(--texto);
            font-weight: 600;
        }

        /* CANCELAR */

        .cancelar {
            width: 100%;
            padding: 11px 15px;
            margin-top: 10px;
            border: 1px solid #FECACA;
            border-radius: 9px;
            background: #FEF2F2;
            color: var(--vermelho);
            font-family: inherit;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s;
        }

        .cancelar:hover {
            background: var(--vermelho);
            color: var(--branco);
        }

        /* ESTADO VAZIO */

        .vazio {
            padding: 38px 24px;
            border: 1px solid var(--borda);
            border-radius: 14px;
            background: var(--branco);
            text-align: center;
        }

        .vazio h2 {
            margin-bottom: 10px;
            color: var(--texto);
            font-size: 20px;
        }

        .vazio p {
            max-width: 500px;
            margin: 0 auto 22px;
            color: var(--cinza);
            font-size: 13px;
            line-height: 1.7;
        }

        .botao {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 12px 19px;
            border: none;
            border-radius: 9px;
            background: var(--azul);
            color: var(--branco);
            text-decoration: none;
            font-family: inherit;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s;
        }

        .botao:hover {
            background: var(--azul-escuro);
            transform: translateY(-1px);
        }

        /* RODAPÉ */

        footer {
            padding: 25px 15px;
            color: #94A3B8;
            text-align: center;
            font-size: 12px;
        }

        /* RESPONSIVIDADE */

        @media (max-width: 850px) {
            header {
                flex-direction: column;
                align-items: flex-start;
            }

            nav {
                justify-content: flex-start;
                width: 100%;
            }

            .lista {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 600px) {
            header {
                padding: 16px 5%;
            }

            main {
                width: 92%;
                margin-top: 25px;
            }

            .cabecalho h1 {
                font-size: 24px;
            }

            .reserva {
                padding: 19px;
            }

            nav a {
                padding: 8px;
                font-size: 11px;
            }
        }
    </style>
</head>

<body>

<header>
    <a href="dashboard.php" class="logo">
        <span class="logo-icon">P</span>
        <span>Park <span class="logo-point">Point</span></span>
    </a>

    <nav aria-label="Menu principal">
        <a href="dashboard.php">Painel do cliente</a>
        <a href="vagas.php">Vagas</a>
        <a href="meus-veiculos.php">Meus veículos</a>
        <a href="minhas-reservas.php" class="ativo">Minhas reservas</a>
        <a href="historico.php">Histórico</a>

        <?php if ($perfil === "admin"): ?>
            <a href="admin.php">Administração</a>
            <a href="funcionario.php">Painel do funcionário</a>
        <?php elseif ($perfil === "funcionario"): ?>
            <a href="funcionario.php">Painel do funcionário</a>
        <?php endif; ?>

        <a href="logout.php" class="sair">Sair</a>
    </nav>
</header>

<main>

    <div class="voltar-area">
        <?php if ($perfil === "admin"): ?>
            <a href="admin.php" class="voltar">← Voltar ao painel administrativo</a>
        <?php elseif ($perfil === "funcionario"): ?>
            <a href="funcionario.php" class="voltar">← Voltar ao painel do funcionário</a>
        <?php else: ?>
            <a href="dashboard.php" class="voltar">← Voltar ao meu painel</a>
        <?php endif; ?>
    </div>

    <section class="cabecalho">
        <h1>Minhas reservas</h1>
        <p>
            Olá, <?= h($nome) ?>!
            Acompanhe suas entradas, saídas e movimentações no estacionamento.
        </p>
    </section>

    <?php if ($erro !== ""): ?>

        <div class="mensagem">
            <?= h($erro) ?>
        </div>

    <?php elseif (empty($reservas)): ?>

        <div class="vazio">
            <h2>Nenhuma movimentação encontrada</h2>

            <p>
                Você ainda não possui registros de estacionamento
                vinculados aos seus veículos.
            </p>

            <a href="vagas.php" class="botao">Encontrar uma vaga</a>
        </div>

    <?php else: ?>

        <div class="resumo">
            <strong>Suas movimentações</strong>

            <span>
                <?= count($reservas) ?>
                <?= count($reservas) === 1
                    ? "registro encontrado"
                    : "registros encontrados" ?>
            </span>
        </div>

        <div class="lista">

            <?php foreach ($reservas as $reserva): ?>

                <?php $ativa = empty($reserva["saida"]); ?>

                <article class="reserva">

                    <div class="reserva-topo">
                        <h2>Vaga <?= h($reserva["vaga"]) ?></h2>

                        <span class="status <?= $ativa ? "ativa" : "finalizada" ?>">
                            <?= $ativa ? "Ativa" : "Finalizada" ?>
                        </span>
                    </div>

                    <p class="detalhe">
                        <strong>Veículo:</strong>
                        <?= h($reserva["modelo"] ?: "Modelo não informado") ?>
                    </p>

                    <p class="detalhe">
                        <strong>Placa:</strong>
                        <?= h($reserva["placa"]) ?>
                    </p>

                    <p class="detalhe">
                        <strong>Cor:</strong>
                        <?= h($reserva["cor"] ?: "Não informada") ?>
                    </p>

                    <p class="detalhe">
                        <strong>Entrada:</strong>
                        <?php
                        $entradaTimestamp = strtotime($reserva["entrada"]);

                        echo $entradaTimestamp
                            ? h(date("d/m/Y H:i", $entradaTimestamp))
                            : h($reserva["entrada"]);
                        ?>
                    </p>

                    <p class="detalhe">
                        <strong>Saída:</strong>

                        <?php if ($ativa): ?>

                            Ainda não finalizada

                        <?php else: ?>

                            <?php
                            $saidaTimestamp = strtotime($reserva["saida"]);

                            echo $saidaTimestamp
                                ? h(date("d/m/Y H:i", $saidaTimestamp))
                                : h($reserva["saida"]);
                            ?>

                        <?php endif; ?>
                    </p>

                    <?php if ($ativa): ?>

                        <form
                            method="POST"
                            action="cancelar-reserva.php"
                            onsubmit="return confirm('Deseja realmente cancelar esta reserva?');"
                        >

                            <input
                                type="hidden"
                                name="id"
                                value="<?= (int) $reserva["id"] ?>"
                            >

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= h($_SESSION["csrf_token"]) ?>"
                            >

                            <button type="submit" class="cancelar">
                                Cancelar reserva
                            </button>

                        </form>

                    <?php endif; ?>

                </article>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

</main>

<footer>
    Park Point &copy; <?= date("Y") ?> — Sistema de gerenciamento de estacionamento
</footer>

</body>
</html>
