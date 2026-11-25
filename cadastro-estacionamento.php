
<?php
session_start();
require_once "conexao.php";

if (!isset($_SESSION["usuario_id"])) {
    header("Location: entrar.php");
    exit;
}

if (($_SESSION["perfil"] ?? "cliente") !== "admin") {
    header("Location: dashboard.php");
    exit;
}

$mensagem = "";
$tipoMensagem = "";

function h($valor) {
    return htmlspecialchars((string) $valor, ENT_QUOTES, "UTF-8");
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nome = trim($_POST["nome"] ?? "");
    $cnpj = preg_replace('/\D/', '', $_POST["cnpj"] ?? "");
    $endereco = trim($_POST["endereco"] ?? "");
    $telefone = trim($_POST["telefone"] ?? "");
    $abertura = $_POST["horario_abertura"] ?? "";
    $fechamento = $_POST["horario_fechamento"] ?? "";
    $valorHora = str_replace(",", ".", trim($_POST["valor_hora"] ?? ""));
    $totalVagas = filter_var(
        $_POST["total_vagas"] ?? null,
        FILTER_VALIDATE_INT
    );

    if (
        $nome === "" || $cnpj === "" || $endereco === "" ||
        $telefone === "" || $abertura === "" ||
        $fechamento === "" || $valorHora === ""
    ) {
        $mensagem = "Preencha todos os campos.";
        $tipoMensagem = "erro";
    } elseif (strlen($cnpj) !== 14) {
        $mensagem = "O CNPJ deve conter 14 números.";
        $tipoMensagem = "erro";
    } elseif (!is_numeric($valorHora) || (float)$valorHora < 0) {
        $mensagem = "Informe um valor por hora válido.";
        $tipoMensagem = "erro";
    } elseif ($totalVagas === false || $totalVagas < 1 || $totalVagas > 500) {
        $mensagem = "Informe entre 1 e 500 vagas.";
        $tipoMensagem = "erro";
    } else {
        try {
            $stmt = $pdo->prepare(
                "SELECT id FROM estabelecimentos WHERE cnpj = ? LIMIT 1"
            );
            $stmt->execute([$cnpj]);

            if ($stmt->fetch()) {
                $mensagem = "Este CNPJ já está cadastrado.";
                $tipoMensagem = "erro";
            } else {
                $pdo->beginTransaction();

                $stmt = $pdo->prepare(
                    "INSERT INTO estabelecimentos
                    (usuario_id, nome, cnpj, endereco, telefone,
                    horario_abertura, horario_fechamento, valor_hora, total_vagas)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
                );

                $stmt->execute([
                    (int)$_SESSION["usuario_id"],
                    $nome,
                    $cnpj,
                    $endereco,
                    $telefone,
                    $abertura,
                    $fechamento,
                    $valorHora,
                    $totalVagas
                ]);

                $estabelecimentoId = (int)$pdo->lastInsertId();

                // Reaproveita vagas antigas ainda sem estabelecimento.
                $stmt = $pdo->query(
                    "SELECT id FROM vagas
                     WHERE estabelecimento_id IS NULL
                     ORDER BY numero ASC"
                );
                $vagasAntigas = $stmt->fetchAll(PDO::FETCH_COLUMN);

                $reaproveitar = min($totalVagas, count($vagasAntigas));

                $associar = $pdo->prepare(
                    "UPDATE vagas
                     SET estabelecimento_id = ?
                     WHERE id = ? AND estabelecimento_id IS NULL"
                );

                for ($i = 0; $i < $reaproveitar; $i++) {
                    $associar->execute([
                        $estabelecimentoId,
                        $vagasAntigas[$i]
                    ]);
                }

                // Cria apenas as vagas que ainda faltam.
                $faltam = $totalVagas - $reaproveitar;

                if ($faltam > 0) {
                    $stmt = $pdo->query(
                        "SELECT COALESCE(MAX(numero), 0) FROM vagas"
                    );
                    $numero = (int)$stmt->fetchColumn() + 1;

                    $novaVaga = $pdo->prepare(
                        "INSERT INTO vagas (numero, status, estabelecimento_id)
                         VALUES (?, 'livre', ?)"
                    );

                    for ($i = 0; $i < $faltam; $i++) {
                        $novaVaga->execute([$numero, $estabelecimentoId]);
                        $numero++;
                    }
                }

                $pdo->commit();

                $mensagem = "Estacionamento cadastrado com sucesso!";
                $tipoMensagem = "sucesso";
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log("Erro ao cadastrar estacionamento: " . $e->getMessage());

            $mensagem = "Não foi possível cadastrar o estacionamento.";

            if (in_array($_SERVER["SERVER_NAME"] ?? "", ["localhost", "127.0.0.1"], true)) {
                $mensagem .= " Detalhes: " . $e->getMessage();
            }

            $tipoMensagem = "erro";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastrar estacionamento | Park Point</title>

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
            background: var(--branco);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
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
            white-space: nowrap;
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
            white-space: nowrap;
        }

        .menu a:hover,
        .menu a.ativo {
            background: #EAF8FF;
            color: var(--azul-escuro);
        }

        .menu .voltar {
            background: var(--azul);
            color: white;
            font-weight: 600;
        }

        .menu .voltar:hover {
            background: var(--azul-escuro);
            color: white;
        }

        .container {
            width: min(700px, 92%);
            margin: 40px auto 50px;
        }

        .cadastro-estacionamento {
            background: var(--branco);
            border: 1px solid var(--borda);
            border-radius: 16px;
            padding: 30px;
            box-shadow: 0 4px 15px rgba(16, 24, 39, .04);
        }

        .cadastro-estacionamento h1 {
            margin-bottom: 8px;
            color: var(--texto);
            font-size: 27px;
            font-weight: 700;
        }

        .descricao {
            margin-bottom: 25px;
            color: var(--cinza);
            font-size: 14px;
            line-height: 1.6;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px;
        }

        .campo {
            display: flex;
            flex-direction: column;
            gap: 7px;
        }

        .campo.completo {
            grid-column: 1 / -1;
        }

        .campo label {
            font-size: 13px;
            font-weight: 600;
            color: var(--texto);
        }

        .campo input {
            width: 100%;
            padding: 12px 13px;
            border: 1px solid var(--borda);
            border-radius: 9px;
            background: #FFFFFF;
            color: var(--texto);
            font-family: inherit;
            font-size: 13px;
            outline: none;
            transition: .2s;
        }

        .campo input::placeholder {
            color: #98A2B3;
        }

        .campo input:focus {
            border-color: var(--azul);
            box-shadow: 0 0 0 3px rgba(0, 174, 239, .12);
        }

        .acoes {
            display: flex;
            gap: 12px;
            margin-top: 26px;
            flex-wrap: wrap;
        }

        .botao {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 12px 18px;
            border: none;
            border-radius: 9px;
            background: var(--azul);
            color: white;
            font-family: inherit;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: .2s;
        }

        .botao:hover {
            background: var(--azul-escuro);
            transform: translateY(-1px);
        }

        .botao-secundario {
            background: #F1F5F9;
            color: var(--texto);
            border: 1px solid var(--borda);
        }

        .botao-secundario:hover {
            background: #E2E8F0;
            color: var(--texto);
        }

        .mensagem {
            margin-bottom: 22px;
            padding: 14px 16px;
            border-radius: 9px;
            font-size: 13px;
            line-height: 1.5;
        }

        .mensagem.erro {
            background: #FEF2F2;
            color: var(--vermelho);
            border: 1px solid #FECACA;
        }

        .mensagem.sucesso {
            background: #F0FDF4;
            color: var(--verde);
            border: 1px solid #BBF7D0;
        }

        footer {
            text-align: center;
            padding: 22px;
            color: var(--cinza);
            font-size: 12px;
        }

        @media (max-width: 900px) {
            nav {
                align-items: flex-start;
            }

            .menu {
                width: 100%;
            }
        }

        @media (max-width: 600px) {
            nav {
                padding: 16px 4%;
            }

            .menu {
                gap: 5px;
            }

            .menu a {
                padding: 9px;
                font-size: 12px;
            }

            .container {
                margin: 25px auto 35px;
            }

            .cadastro-estacionamento {
                padding: 20px;
            }

            .cadastro-estacionamento h1 {
                font-size: 23px;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }

            .campo.completo {
                grid-column: auto;
            }

            .acoes {
                flex-direction: column;
            }

            .acoes .botao {
                width: 100%;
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
        <a href="admin.php" class="voltar">← Voltar ao painel</a>
        <a href="admin.php">Painel administrativo</a>
        <a href="funcionario.php">Funcionário</a>
        <a href="vagas.php">Vagas</a>
        <a href="cadastro-estacionamento.php" class="ativo">Estacionamentos</a>
        <a href="logout.php">Sair</a>
    </div>
</nav>

<main class="container">
    <section class="cadastro-estacionamento">

        <h1>Cadastrar estacionamento</h1>

        <p class="descricao">
            Preencha os dados para registrar um estacionamento no Park Point.
        </p>

        <?php if ($mensagem !== ""): ?>
            <div class="mensagem <?= h($tipoMensagem) ?>">
                <?= h($mensagem) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="cadastro-estacionamento.php">
            <div class="form-grid">

                <div class="campo completo">
                    <label for="nome">Nome do estacionamento</label>
                    <input
                        type="text"
                        id="nome"
                        name="nome"
                        maxlength="150"
                        required
                        value="<?= h($_POST['nome'] ?? '') ?>"
                    >
                </div>

                <div class="campo">
                    <label for="cnpj">CNPJ (14 números)</label>
                    <input
                        type="text"
                        id="cnpj"
                        name="cnpj"
                        maxlength="18"
                        required
                        placeholder="Somente números ou CNPJ formatado"
                        value="<?= h($_POST['cnpj'] ?? '') ?>"
                    >
                </div>

                <div class="campo">
                    <label for="telefone">Telefone</label>
                    <input
                        type="tel"
                        id="telefone"
                        name="telefone"
                        maxlength="20"
                        required
                        value="<?= h($_POST['telefone'] ?? '') ?>"
                    >
                </div>

                <div class="campo completo">
                    <label for="endereco">Endereço</label>
                    <input
                        type="text"
                        id="endereco"
                        name="endereco"
                        maxlength="255"
                        required
                        value="<?= h($_POST['endereco'] ?? '') ?>"
                    >
                </div>

                <div class="campo">
                    <label for="horario_abertura">Horário de abertura</label>
                    <input
                        type="time"
                        id="horario_abertura"
                        name="horario_abertura"
                        required
                        value="<?= h($_POST['horario_abertura'] ?? '') ?>"
                    >
                </div>

                <div class="campo">
                    <label for="horario_fechamento">Horário de fechamento</label>
                    <input
                        type="time"
                        id="horario_fechamento"
                        name="horario_fechamento"
                        required
                        value="<?= h($_POST['horario_fechamento'] ?? '') ?>"
                    >
                </div>

                <div class="campo">
                    <label for="valor_hora">Valor por hora (R$)</label>
                    <input
                        type="number"
                        id="valor_hora"
                        name="valor_hora"
                        min="0"
                        step="0.01"
                        required
                        value="<?= h($_POST['valor_hora'] ?? '') ?>"
                    >
                </div>

                <div class="campo">
                    <label for="total_vagas">Quantidade de vagas</label>
                    <input
                        type="number"
                        id="total_vagas"
                        name="total_vagas"
                        min="1"
                        max="500"
                        required
                        value="<?= h($_POST['total_vagas'] ?? '10') ?>"
                    >
                </div>

            </div>

            <div class="acoes">
                <button type="submit" class="botao">
                    Cadastrar estacionamento
                </button>

                <a href="admin.php" class="botao botao-secundario">
                    Cancelar
                </a>
            </div>
        </form>
    </section>
</main>

<footer>
    Park Point © <?= date("Y") ?> — Sistema de gerenciamento de estacionamento
</footer>

</body>
</html>
