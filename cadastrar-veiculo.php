
<?php
require_once __DIR__ . "/iniciar_sessao.php";
require_once "conexao.php";

if (!isset($_SESSION["usuario_id"])) {
    header("Location: entrar.php");
    exit;
}

$usuario_id = (int) $_SESSION["usuario_id"];

$mensagem = "";
$erro = "";

$placa = "";
$modelo = "";
$cor = "";

// Função para proteger a saída de dados HTML.
function h($valor) {
    return htmlspecialchars((string) $valor, ENT_QUOTES, "UTF-8");
}

// Gera o token CSRF da sessão.
if (
    empty($_SESSION["csrf_veiculo"]) ||
    !is_string($_SESSION["csrf_veiculo"])
) {
    $_SESSION["csrf_veiculo"] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION["csrf_veiculo"];

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $tokenFormulario = $_POST["csrf_token"] ?? "";

    // Valida o token CSRF.
    if (
        !is_string($tokenFormulario) ||
        !hash_equals($csrfToken, $tokenFormulario)
    ) {
        http_response_code(403);
        $erro = "Solicitação inválida. Atualize a página e tente novamente.";

    } else {

        $placaRecebida = $_POST["placa"] ?? "";
        $modeloRecebido = $_POST["modelo"] ?? "";
        $corRecebida = $_POST["cor"] ?? "";

        // Garante que os campos recebidos sejam textos.
        if (
            !is_string($placaRecebida) ||
            !is_string($modeloRecebido) ||
            !is_string($corRecebida)
        ) {
            $erro = "Dados inválidos. Verifique os campos e tente novamente.";

        } else {

            $placa = strtoupper(trim($placaRecebida));
            $modelo = trim($modeloRecebido);
            $cor = trim($corRecebida);

            if ($placa === "" || $modelo === "" || $cor === "") {
                $erro = "Preencha todos os campos.";

            } elseif (strlen($placa) < 7 || strlen($placa) > 8) {
                $erro = "Informe uma placa válida.";

            } elseif (strlen($modelo) > 100 || strlen($cor) > 50) {
                $erro = "Um dos campos ultrapassou o limite permitido.";

            } else {

                try {

                    $sql = "
                        INSERT INTO veiculos (placa, modelo, cor, usuario_id)
                        VALUES (?, ?, ?, ?)
                    ";

                    $stmt = $pdo->prepare($sql);

                    $stmt->execute([
                        $placa,
                        $modelo,
                        $cor,
                        $usuario_id
                    ]);

                    $mensagem = "Veículo cadastrado com sucesso!";

                    $placa = "";
                    $modelo = "";
                    $cor = "";

                    // Renova o token após o cadastro.
                    $_SESSION["csrf_veiculo"] = bin2hex(random_bytes(32));
                    $csrfToken = $_SESSION["csrf_veiculo"];

                } catch (PDOException $e) {

                    error_log(
                        "Erro ao cadastrar veículo: " . $e->getMessage()
                    );

                    $erro = "Não foi possível cadastrar o veículo. Verifique se a placa já está cadastrada.";
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Cadastrar veículo | Park Point</title>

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
            --verde: #15803D;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: var(--fundo);
            color: var(--texto);
            min-height: 100vh;
        }

        .navbar {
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
            font-size: 13px;
            font-weight: 500;
            padding: 10px 12px;
            border-radius: 8px;
            transition: .2s;
        }

        .menu a:hover,
        .menu a.ativo {
            color: var(--azul-escuro);
            background: #EAF8FF;
        }

        .pagina {
            min-height: calc(100vh - 70px);
            display: flex;
            justify-content: center;
            align-items: flex-start;
            padding: 45px 20px;
        }

        .conteudo {
            width: 100%;
            max-width: 560px;
        }

        .voltar {
            display: inline-block;
            color: var(--cinza);
            text-decoration: none;
            font-size: 13px;
            margin-bottom: 18px;
            transition: .2s;
        }

        .voltar:hover {
            color: var(--azul-escuro);
        }

        .atalho-catalogo {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
            padding: 12px;
            margin-bottom: 18px;
            border: 1px solid #B7E8FF;
            border-radius: 10px;
            background: #EAF8FF;
            color: var(--azul-escuro);
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            transition: .2s;
        }

        .atalho-catalogo:hover {
            background: #D6F1FF;
        }

        .card {
            background: var(--branco);
            border: 1px solid var(--borda);
            border-radius: 18px;
            padding: 35px;
            box-shadow: 0 10px 30px rgba(16, 24, 39, .05);
        }

        .titulo {
            text-align: center;
            margin-bottom: 28px;
        }

        .icone {
            width: 64px;
            height: 64px;
            margin: 0 auto 16px;
            border-radius: 16px;
            background: #EAF8FF;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
        }

        h1 {
            font-size: 26px;
            margin-bottom: 8px;
        }

        .descricao {
            color: var(--cinza);
            font-size: 13px;
            line-height: 1.6;
        }

        .mensagem {
            padding: 13px 15px;
            border-radius: 10px;
            margin-bottom: 22px;
            font-size: 13px;
            text-align: center;
        }

        .sucesso {
            color: var(--verde);
            background: #F0FDF4;
            border: 1px solid #BBF7D0;
        }

        .erro {
            color: var(--vermelho);
            background: #FEF2F2;
            border: 1px solid #FECACA;
        }

        .links-sucesso {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }

        .links-sucesso a {
            flex: 1;
            text-align: center;
            padding: 10px;
            border: 1px solid var(--borda);
            border-radius: 8px;
            color: var(--azul-escuro);
            background: white;
            text-decoration: none;
            font-size: 12px;
            font-weight: 600;
            transition: .2s;
        }

        .links-sucesso a:hover {
            border-color: var(--azul);
            background: #EAF8FF;
        }

        .campo {
            margin-bottom: 19px;
        }

        .campo label {
            display: block;
            color: var(--texto);
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .campo input {
            width: 100%;
            height: 48px;
            background: #FFFFFF;
            border: 1px solid var(--borda);
            border-radius: 9px;
            padding: 0 14px;
            color: var(--texto);
            font-family: inherit;
            font-size: 14px;
            outline: none;
            transition: .2s;
        }

        .campo input::placeholder {
            color: #98A2B3;
        }

        .campo input:focus {
            border-color: var(--azul);
            box-shadow: 0 0 0 3px rgba(0, 174, 239, .10);
        }

        .botao {
            width: 100%;
            min-height: 49px;
            border: none;
            border-radius: 9px;
            background: var(--azul);
            color: white;
            font-family: inherit;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: .2s;
            margin-top: 5px;
        }

        .botao:hover {
            background: var(--azul-escuro);
            transform: translateY(-1px);
        }

        footer {
            text-align: center;
            padding: 20px;
            color: var(--cinza);
            font-size: 12px;
        }

        @media (max-width: 700px) {
            .navbar {
                padding: 15px 4%;
            }

            .menu {
                width: 100%;
            }

            .menu a {
                padding: 9px;
            }

            .pagina {
                padding: 30px 15px;
            }

            .card {
                padding: 27px 21px;
            }

            h1 {
                font-size: 23px;
            }
        }
    </style>
</head>

<body>

<nav class="navbar">

    <a href="dashboard.php" class="logo">
        <span class="logo-p">P</span>ARK POINT
    </a>

    <div class="menu">
        <a href="dashboard.php">Início</a>
        <a href="vagas.php">Vagas</a>
        <a href="meus-veiculos.php" class="ativo">Meus veículos</a>
        <a href="minhas-reservas.php">Reservas</a>
        <a href="logout.php">Sair</a>
    </div>

</nav>

<main class="pagina">

    <div class="conteudo">

        <a href="meus-veiculos.php" class="voltar">
            ← Voltar para meus veículos
        </a>

        <a href="catalogo-veiculos.php" class="atalho-catalogo">
            🔎 Procurar meu veículo no catálogo
        </a>

        <div class="card">

            <div class="titulo">

                <div class="icone">🚗</div>

                <h1>Cadastrar veículo</h1>

                <p class="descricao">
                    Adicione um veículo para poder utilizá-lo
                    nas reservas do Park Point.
                </p>

            </div>

            <?php if ($mensagem): ?>

                <div class="mensagem sucesso">

                    <?= h($mensagem) ?>

                    <div class="links-sucesso">

                        <a href="meus-veiculos.php">
                            Meus veículos
                        </a>

                        <a href="catalogo-veiculos.php">
                            Explorar catálogo
                        </a>

                    </div>

                </div>

            <?php endif; ?>

            <?php if ($erro): ?>

                <div class="mensagem erro">
                    <?= h($erro) ?>
                </div>

            <?php endif; ?>

            <?php if (!$mensagem): ?>

                <form method="POST" action="cadastrar-veiculo.php">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= h($csrfToken) ?>"
                    >

                    <div class="campo">
                        <label for="placa">Placa</label>

                        <input
                            type="text"
                            id="placa"
                            name="placa"
                            placeholder="Ex: ABC1D23"
                            maxlength="8"
                            minlength="7"
                            autocomplete="off"
                            value="<?= h($placa) ?>"
                            required
                        >
                    </div>

                    <div class="campo">
                        <label for="modelo">Modelo</label>

                        <input
                            type="text"
                            id="modelo"
                            name="modelo"
                            placeholder="Ex: Volkswagen Gol"
                            maxlength="100"
                            value="<?= h($modelo) ?>"
                            required
                        >
                    </div>

                    <div class="campo">
                        <label for="cor">Cor</label>

                        <input
                            type="text"
                            id="cor"
                            name="cor"
                            placeholder="Ex: Preto"
                            maxlength="50"
                            value="<?= h($cor) ?>"
                            required
                        >
                    </div>

                    <button type="submit" class="botao">
                        Cadastrar veículo
                    </button>

                </form>

            <?php endif; ?>

        </div>

    </div>

</main>

<footer>
    Park Point © <?= date("Y") ?> — Sistema de gerenciamento de estacionamento
</footer>

</body>
</html>
