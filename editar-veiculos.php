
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

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if ($id === false || $id === null || $id <= 0) {
    header("Location: meus-veiculos.php");
    exit;
}

$erro = "";
$sucesso = "";
$veiculo = null;

$perfil = "cliente";
$nome = "Usuário";

// Protege a saída de informações.
function h($valor): string
{
    return htmlspecialchars(
        (string) ($valor ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}

// Gera ou recupera o token CSRF.
if (
    !isset($_SESSION["csrf_token"]) ||
    !is_string($_SESSION["csrf_token"]) ||
    $_SESSION["csrf_token"] === ""
) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$csrf_token = $_SESSION["csrf_token"];

try {

    // Consulta os dados atuais do usuário.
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

        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();

            setcookie(
                session_name(),
                "",
                [
                    "expires" => time() - 42000,
                    "path" => $params["path"],
                    "domain" => $params["domain"],
                    "secure" => $params["secure"],
                    "httponly" => $params["httponly"],
                    "samesite" => $params["samesite"] ?? "Lax"
                ]
            );
        }

        session_destroy();

        header("Location: entrar.php");
        exit;
    }

    $nome = $usuarioAtual["nome"];
    $perfil = $usuarioAtual["perfil"];

    // Atualiza os dados da sessão.
    $_SESSION["usuario_nome"] = $nome;
    $_SESSION["perfil"] = $perfil;

    // Busca somente veículo ativo pertencente ao usuário.
    $stmt = $pdo->prepare("
        SELECT id, placa, modelo, cor
        FROM veiculos
        WHERE id = ?
          AND usuario_id = ?
          AND ativo = 1
        LIMIT 1
    ");

    $stmt->execute([$id, $usuario_id]);

    $veiculo = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$veiculo) {
        header("Location: meus-veiculos.php");
        exit;
    }

    // Processa a atualização.
    if ($_SERVER["REQUEST_METHOD"] === "POST") {

        $token_formulario = $_POST["csrf_token"] ?? "";

        if (
            !is_string($token_formulario) ||
            !hash_equals($csrf_token, $token_formulario)
        ) {
            $erro = "Solicitação inválida. Atualize a página e tente novamente.";

        } else {

            // Verifica se os campos recebidos são textos.
            $placaRecebida = $_POST["placa"] ?? null;
            $modeloRecebido = $_POST["modelo"] ?? null;
            $corRecebida = $_POST["cor"] ?? null;

            if (
                !is_string($placaRecebida) ||
                !is_string($modeloRecebido) ||
                !is_string($corRecebida)
            ) {
                $erro = "Dados inválidos. Verifique os campos.";

            } else {

                $placa = strtoupper(trim($placaRecebida));
                $modelo = trim($modeloRecebido);
                $cor = trim($corRecebida);

                // Mantém os dados digitados no formulário.
                $veiculo["placa"] = $placa;
                $veiculo["modelo"] = $modelo;
                $veiculo["cor"] = $cor;

                if (
                    $placa === "" ||
                    $modelo === "" ||
                    $cor === ""
                ) {
                    $erro = "Preencha todos os campos.";

                } elseif (
                    strlen($placa) > 10 ||
                    strlen($modelo) > 100 ||
                    strlen($cor) > 50
                ) {
                    $erro = "Um ou mais campos ultrapassaram o limite permitido.";

                } elseif (!preg_match('/^[A-Z0-9-]+$/', $placa)) {
                    $erro = "A placa contém caracteres inválidos.";

                } elseif (
                    strlen($placa) < 7 ||
                    strlen($placa) > 8
                ) {
                    $erro = "Informe uma placa válida.";

                } else {

                    try {

                        $pdo->beginTransaction();

                        // Bloqueia o registro e confirma novamente
                        // a propriedade do veículo.
                        $stmt = $pdo->prepare("
                            SELECT id, placa, modelo, cor
                            FROM veiculos
                            WHERE id = ?
                              AND usuario_id = ?
                              AND ativo = 1
                            LIMIT 1
                            FOR UPDATE
                        ");

                        $stmt->execute([$id, $usuario_id]);

                        $veiculoAtualizado = $stmt->fetch(PDO::FETCH_ASSOC);

                        if (!$veiculoAtualizado) {

                            $pdo->rollBack();

                            header("Location: meus-veiculos.php");
                            exit;

                        } else {

                            // Verifica se a placa pertence a outro veículo.
                            $stmt = $pdo->prepare("
                                SELECT id
                                FROM veiculos
                                WHERE placa = ?
                                  AND id <> ?
                                LIMIT 1
                            ");

                            $stmt->execute([$placa, $id]);

                            $placaExiste = $stmt->fetch(PDO::FETCH_ASSOC);

                            if ($placaExiste) {

                                $pdo->rollBack();

                                $erro = "Essa placa já está cadastrada.";

                            } else {

                                // Atualiza somente o veículo do usuário.
                                $stmt = $pdo->prepare("
                                    UPDATE veiculos
                                    SET placa = ?,
                                        modelo = ?,
                                        cor = ?
                                    WHERE id = ?
                                      AND usuario_id = ?
                                      AND ativo = 1
                                ");

                                $stmt->execute([
                                    $placa,
                                    $modelo,
                                    $cor,
                                    $id,
                                    $usuario_id
                                ]);

                                // Confirma a atualização antes de concluir.
                                $stmt = $pdo->prepare("
                                    SELECT id, placa, modelo, cor
                                    FROM veiculos
                                    WHERE id = ?
                                      AND usuario_id = ?
                                      AND ativo = 1
                                    LIMIT 1
                                ");

                                $stmt->execute([$id, $usuario_id]);

                                $veiculoAtualizado = $stmt->fetch(PDO::FETCH_ASSOC);

                                if (!$veiculoAtualizado) {

                                    throw new RuntimeException(
                                        "Não foi possível confirmar a atualização."
                                    );

                                }

                                $pdo->commit();

                                $veiculo = $veiculoAtualizado;

                                $sucesso = "Veículo atualizado com sucesso!";
                            }
                        }

                    } catch (PDOException $e) {

                        if ($pdo->inTransaction()) {
                            $pdo->rollBack();
                        }

                        error_log(
                            "Erro no banco ao atualizar veículo: "
                            . $e->getMessage()
                        );

                        $erro = "Ocorreu um erro ao atualizar o veículo. Tente novamente.";

                    } catch (Throwable $e) {

                        if ($pdo->inTransaction()) {
                            $pdo->rollBack();
                        }

                        error_log(
                            "Erro ao atualizar veículo: "
                            . $e->getMessage()
                        );

                        $erro = "Não foi possível concluir a atualização. Tente novamente.";
                    }
                }
            }
        }
    }

} catch (Throwable $e) {

    error_log(
        "Erro ao carregar edição de veículo: "
        . $e->getMessage()
    );

    http_response_code(500);

    exit(
        "Não foi possível carregar os dados do veículo. "
        . "Tente novamente mais tarde."
    );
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

    <title>Editar veículo | Park Point</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap"
        rel="stylesheet"
    >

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
            background: white;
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
        }

        .logo span {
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
            width: min(760px, 92%);
            margin: 35px auto 50px;
        }

        .voltar {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 20px;
            color: var(--cinza);
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
        }

        .voltar:hover {
            color: var(--azul-escuro);
        }

        .card {
            background: white;
            border: 1px solid var(--borda);
            border-radius: 17px;
            overflow: hidden;
            box-shadow: 0 6px 22px rgba(16, 24, 39, .05);
        }

        .card-header {
            padding: 30px;
            background: linear-gradient(135deg, #087EAD, #00AEEF);
            color: white;
        }

        .icone {
            width: 53px;
            height: 53px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(255, 255, 255, .18);
            border-radius: 13px;
            font-size: 27px;
            margin-bottom: 17px;
        }

        .card-header h1 {
            font-size: 25px;
            margin-bottom: 7px;
        }

        .card-header p {
            color: rgba(255, 255, 255, .9);
            font-size: 13px;
            line-height: 1.6;
        }

        .form {
            padding: 30px;
        }

        .campo {
            margin-bottom: 21px;
        }

        .campo label {
            display: block;
            color: #334155;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .campo input {
            width: 100%;
            height: 49px;
            padding: 0 14px;
            border: 1px solid #CBD5E1;
            border-radius: 10px;
            background: #F8FAFC;
            color: var(--texto);
            font-family: inherit;
            font-size: 13px;
            outline: none;
            transition: .2s;
        }

        .campo input:focus {
            border-color: var(--azul);
            background: white;
            box-shadow: 0 0 0 3px rgba(0, 174, 239, .12);
        }

        .mensagem {
            padding: 13px 15px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 500;
            margin-bottom: 20px;
            line-height: 1.6;
        }

        .erro {
            background: #FEF2F2;
            border: 1px solid #FECACA;
            color: var(--vermelho);
        }

        .sucesso {
            background: #F0FDF4;
            border: 1px solid #BBF7D0;
            color: var(--verde);
        }

        .botoes {
            display: flex;
            gap: 12px;
            margin-top: 28px;
        }

        .botao {
            flex: 1;
            min-height: 48px;
            display: flex;
            align-items: center;
            justify-content: center;
            border: none;
            border-radius: 10px;
            font-family: inherit;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: .2s;
        }

        .salvar {
            background: var(--azul);
            color: white;
        }

        .salvar:hover {
            background: var(--azul-escuro);
            transform: translateY(-2px);
        }

        .cancelar {
            background: #F1F5F9;
            color: #475569;
            border: 1px solid var(--borda);
        }

        .cancelar:hover {
            background: #E2E8F0;
        }

        .info {
            margin-top: 20px;
            padding: 14px 16px;
            background: #EAF8FF;
            border: 1px solid #C8EDFF;
            border-radius: 10px;
            color: #087EAD;
            font-size: 12px;
            line-height: 1.7;
        }

        footer {
            text-align: center;
            padding: 22px;
            color: var(--cinza);
            font-size: 12px;
        }

        @media (max-width: 650px) {
            nav {
                padding: 15px 4%;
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

            .card-header {
                padding: 25px 22px;
            }

            .form {
                padding: 24px 20px;
            }

            .botoes {
                flex-direction: column;
            }
        }
    </style>
</head>

<body>

<nav>
    <a href="<?= h($painel_url) ?>" class="logo">
        <span>P</span>ARK POINT
    </a>

    <div class="menu">
        <a href="<?= h($painel_url) ?>">
            <?= h($painel_nome) ?>
        </a>

        <a href="vagas.php">Vagas</a>

        <?php if ($perfil === "admin"): ?>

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

    <a href="meus-veiculos.php" class="voltar">
        ← Voltar para meus veículos
    </a>

    <section class="card">

        <div class="card-header">

            <div class="icone">🚗</div>

            <h1>Editar veículo</h1>

            <p>
                Atualize as informações do seu veículo cadastrado no Park Point.
            </p>

        </div>

        <form method="POST" class="form">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= h($csrf_token) ?>"
            >

            <?php if ($erro !== ""): ?>

                <div class="mensagem erro">
                    <?= h($erro) ?>
                </div>

            <?php endif; ?>

            <?php if ($sucesso !== ""): ?>

                <div class="mensagem sucesso">
                    <?= h($sucesso) ?>
                </div>

            <?php endif; ?>

            <div class="campo">

                <label for="placa">Placa</label>

                <input
                    type="text"
                    id="placa"
                    name="placa"
                    value="<?= h($veiculo["placa"]) ?>"
                    maxlength="10"
                    placeholder="Ex.: ABC1D23"
                    required
                >

            </div>

            <div class="campo">

                <label for="modelo">Modelo</label>

                <input
                    type="text"
                    id="modelo"
                    name="modelo"
                    value="<?= h($veiculo["modelo"]) ?>"
                    maxlength="100"
                    placeholder="Ex.: Chevrolet Onix"
                    required
                >

            </div>

            <div class="campo">

                <label for="cor">Cor</label>

                <input
                    type="text"
                    id="cor"
                    name="cor"
                    value="<?= h($veiculo["cor"]) ?>"
                    maxlength="50"
                    placeholder="Ex.: Preto"
                    required
                >

            </div>

            <div class="botoes">

                <a href="meus-veiculos.php" class="botao cancelar">
                    Cancelar
                </a>

                <button type="submit" class="botao salvar">
                    Salvar alterações
                </button>

            </div>

            <div class="info">
                💡 As alterações serão salvas no cadastro do veículo.
                O histórico de estacionamentos será preservado.
            </div>

        </form>

    </section>

</main>

<footer>
    Park Point © <?= date("Y") ?> — Sistema de gerenciamento de estacionamento
</footer>

</body>
</html>
