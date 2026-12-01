
<?php
require_once __DIR__ . "/iniciar_sessao.php";
require_once "conexao.php";

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

if (!isset($_SESSION["usuario_id"])) {
    header("Location: entrar.php");
    exit;
}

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

    $_SESSION["perfil"] = $perfil;
    $_SESSION["usuario_nome"] = $usuario["nome"];

} catch (Throwable $e) {
    error_log("Erro ao validar administrador: " . $e->getMessage());
    http_response_code(500);
    exit("Não foi possível validar seu acesso. Tente novamente.");
}

if ($perfil !== "admin") {
    header("Location: dashboard.php");
    exit;
}

if (
    !isset($_SESSION["csrf_token"]) ||
    !is_string($_SESSION["csrf_token"]) ||
    strlen($_SESSION["csrf_token"]) !== 64
) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

function postTexto(string $campo): string
{
    $valor = $_POST[$campo] ?? "";

    if (!is_string($valor) && !is_numeric($valor)) {
        return "";
    }

    return trim((string) $valor);
}

function h($valor): string
{
    if (!is_scalar($valor) && $valor !== null) {
        return "";
    }

    return htmlspecialchars(
        (string) ($valor ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}

// Para demonstração: aceita qualquer CNPJ com 14 dígitos.
function cnpjValido(string $cnpj): bool
{
    return preg_match('/^\d{14}$/', $cnpj) === 1;
}

$mensagem = "";
$tipoMensagem = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nome = postTexto("nome");

    $cnpjInformado = postTexto("cnpj");
    $cnpj = preg_replace('/\D/', '', $cnpjInformado);

    $endereco = postTexto("endereco");
    $telefone = postTexto("telefone");

    $abertura = postTexto("horario_abertura");
    $fechamento = postTexto("horario_fechamento");

    $valorHora = str_replace(",", ".", postTexto("valor_hora"));

    $totalVagas = filter_var(
        postTexto("total_vagas"),
        FILTER_VALIDATE_INT
    );

    $tokenRecebido = $_POST["csrf_token"] ?? "";
    $tokenSessao = $_SESSION["csrf_token"];

    if (
        !is_string($tokenRecebido) ||
        !is_string($tokenSessao) ||
        !hash_equals($tokenSessao, $tokenRecebido)
    ) {
        $mensagem = "Sua sessão expirou. Atualize a página e tente novamente.";
        $tipoMensagem = "erro";

    } elseif (
        $nome === "" ||
        $cnpj === "" ||
        $endereco === "" ||
        $telefone === "" ||
        $abertura === "" ||
        $fechamento === "" ||
        $valorHora === ""
    ) {
        $mensagem = "Preencha todos os campos.";
        $tipoMensagem = "erro";

    } elseif (
        mb_strlen($nome) > 150 ||
        mb_strlen($endereco) > 255 ||
        mb_strlen($telefone) > 20
    ) {
        $mensagem = "Um ou mais campos ultrapassaram o limite permitido.";
        $tipoMensagem = "erro";

    } elseif (!cnpjValido($cnpj)) {
        $mensagem = "Informe um CNPJ com exatamente 14 números.";
        $tipoMensagem = "erro";

    } elseif (
        !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $abertura) ||
        !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $fechamento)
    ) {
        $mensagem = "Informe horários de abertura e fechamento válidos.";
        $tipoMensagem = "erro";

    } elseif (
        !preg_match('/^\d{1,8}(?:\.\d{1,2})?$/', $valorHora) ||
        !is_numeric($valorHora) ||
        (float) $valorHora < 0
    ) {
        $mensagem = "Informe um valor por hora válido.";
        $tipoMensagem = "erro";

    } elseif (
        $totalVagas === false ||
        $totalVagas < 1 ||
        $totalVagas > 500
    ) {
        $mensagem = "Informe entre 1 e 500 vagas.";
        $tipoMensagem = "erro";

    } else {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                SELECT id
                FROM estabelecimentos
                WHERE cnpj = ?
                LIMIT 1
                FOR UPDATE
            ");

            $stmt->execute([$cnpj]);

            if ($stmt->fetch(PDO::FETCH_ASSOC)) {
                $pdo->rollBack();

                $mensagem = "Este CNPJ já está cadastrado.";
                $tipoMensagem = "erro";

            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO estabelecimentos (
                        usuario_id,
                        nome,
                        cnpj,
                        endereco,
                        telefone,
                        horario_abertura,
                        horario_fechamento,
                        valor_hora,
                        total_vagas
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");

                $stmt->execute([
                    $usuario_id,
                    $nome,
                    $cnpj,
                    $endereco,
                    $telefone,
                    $abertura,
                    $fechamento,
                    $valorHora,
                    $totalVagas
                ]);

                $estabelecimentoId = (int) $pdo->lastInsertId();

                $stmt = $pdo->query("
                    SELECT v.id
                    FROM vagas v
                    WHERE v.estabelecimento_id IS NULL
                      AND v.status = 'livre'
                      AND NOT EXISTS (
                          SELECT 1
                          FROM estacionamentos e
                          WHERE e.vaga_id = v.id
                      )
                    ORDER BY v.numero ASC
                    FOR UPDATE
                ");

                $vagasAntigas = $stmt->fetchAll(PDO::FETCH_COLUMN);

                $reaproveitar = min(
                    $totalVagas,
                    count($vagasAntigas)
                );

                $associar = $pdo->prepare("
                    UPDATE vagas
                    SET estabelecimento_id = ?
                    WHERE id = ?
                      AND estabelecimento_id IS NULL
                      AND status = 'livre'
                ");

                for ($i = 0; $i < $reaproveitar; $i++) {
                    $associar->execute([
                        $estabelecimentoId,
                        (int) $vagasAntigas[$i]
                    ]);

                    if ($associar->rowCount() !== 1) {
                        throw new RuntimeException(
                            "Não foi possível associar uma vaga antiga."
                        );
                    }
                }

                $faltam = $totalVagas - $reaproveitar;

                if ($faltam > 0) {
                    $stmt = $pdo->query("
                        SELECT numero
                        FROM vagas
                        ORDER BY numero DESC
                        LIMIT 1
                        FOR UPDATE
                    ");

                    $ultimoNumero = $stmt->fetchColumn();

                    $numero = (
                        $ultimoNumero === false
                            ? 0
                            : (int) $ultimoNumero
                    ) + 1;

                    $novaVaga = $pdo->prepare("
                        INSERT INTO vagas (
                            numero,
                            status,
                            estabelecimento_id
                        )
                        VALUES (?, 'livre', ?)
                    ");

                    for ($i = 0; $i < $faltam; $i++) {
                        $novaVaga->execute([
                            $numero,
                            $estabelecimentoId
                        ]);

                        $numero++;
                    }
                }

                $pdo->commit();

                $mensagem = "Estacionamento cadastrado com sucesso!";
                $tipoMensagem = "sucesso";

                $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
            }

        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log(
                "Erro ao cadastrar estacionamento: " . $e->getMessage()
            );

            $mensagem = "Não foi possível cadastrar o estacionamento. Confira os dados e tente novamente.";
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

            <input
                type="hidden"
                name="csrf_token"
                value="<?= h($_SESSION["csrf_token"]) ?>"
            >

            <div class="form-grid">

                <div class="campo completo">
                    <label for="nome">Nome do estacionamento</label>

                    <input
                        type="text"
                        id="nome"
                        name="nome"
                        maxlength="150"
                        required
                        value="<?= h($_POST["nome"] ?? "") ?>"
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
                        value="<?= h($_POST["cnpj"] ?? "") ?>"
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
                        value="<?= h($_POST["telefone"] ?? "") ?>"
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
                        value="<?= h($_POST["endereco"] ?? "") ?>"
                    >
                </div>

                <div class="campo">
                    <label for="horario_abertura">Horário de abertura</label>

                    <input
                        type="time"
                        id="horario_abertura"
                        name="horario_abertura"
                        required
                        value="<?= h($_POST["horario_abertura"] ?? "") ?>"
                    >
                </div>

                <div class="campo">
                    <label for="horario_fechamento">Horário de fechamento</label>

                    <input
                        type="time"
                        id="horario_fechamento"
                        name="horario_fechamento"
                        required
                        value="<?= h($_POST["horario_fechamento"] ?? "") ?>"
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
                        value="<?= h($_POST["valor_hora"] ?? "") ?>"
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
                        value="<?= h($_POST["total_vagas"] ?? "10") ?>"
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
