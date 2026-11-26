
<?php
require_once __DIR__ . "/iniciar_sessao.php";
require_once "conexao.php";

// Verifica se o usuário está logado.
if (!isset($_SESSION["usuario_id"])) {
    header("Location: entrar.php");
    exit;
}

// Aceita somente requisições POST.
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: meus-veiculos.php");
    exit;
}

$usuario_id = (int) $_SESSION["usuario_id"];
$veiculo_id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);

$mensagem = "";
$sucesso = false;

// Valida o ID.
if (!$veiculo_id || $veiculo_id <= 0) {
    $mensagem = "Veículo inválido.";
} else {
    // Valida o token CSRF.
    $token_sessao = $_SESSION["csrf_token"] ?? "";
    $token_formulario = $_POST["csrf_token"] ?? "";

    if (
        !is_string($token_sessao) ||
        !is_string($token_formulario) ||
        $token_sessao === "" ||
        !hash_equals($token_sessao, $token_formulario)
    ) {
        $mensagem = "Solicitação inválida. Atualize a página e tente novamente.";
    } else {
        try {
            $pdo->beginTransaction();

            // Confirma que o veículo pertence ao usuário e está ativo.
            $stmt = $pdo->prepare("
                SELECT id
                FROM veiculos
                WHERE id = ?
                AND usuario_id = ?
                AND ativo = 1
                FOR UPDATE
            ");

            $stmt->execute([$veiculo_id, $usuario_id]);
            $veiculo = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$veiculo) {
                throw new Exception(
                    "Veículo não encontrado ou já removido da sua lista."
                );
            }

            // Verifica se existe estacionamento ativo.
            $stmt = $pdo->prepare("
                SELECT COUNT(*)
                FROM estacionamentos
                WHERE veiculo_id = ?
                AND saida IS NULL
            ");

            $stmt->execute([$veiculo_id]);
            $estacionamentos_ativos = (int) $stmt->fetchColumn();

            if ($estacionamentos_ativos > 0) {
                throw new Exception(
                    "Este veículo está com um estacionamento ativo. Finalize o estacionamento antes de removê-lo."
                );
            }

            // Arquiva o veículo sem apagar seu histórico.
            $stmt = $pdo->prepare("
                UPDATE veiculos
                SET ativo = 0
                WHERE id = ?
                AND usuario_id = ?
                AND ativo = 1
            ");

            $stmt->execute([$veiculo_id, $usuario_id]);

            if ($stmt->rowCount() !== 1) {
                throw new Exception(
                    "Não foi possível remover o veículo da sua lista."
                );
            }

            $pdo->commit();

            $sucesso = true;
            $mensagem = "Veículo removido da sua lista com sucesso. O histórico de estacionamentos foi preservado.";

        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $mensagem = $e->getMessage();

        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log("Erro ao arquivar veículo: " . $e->getMessage());

            $mensagem = "Ocorreu um erro no banco de dados. Tente novamente.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Remover veículo | Park Point</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            background: #F4F7FB;
            font-family: 'Poppins', sans-serif;
            color: #172033;
        }

        .container {
            width: 100%;
            max-width: 480px;
            padding: 38px 30px;
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 18px;
            box-shadow: 0 10px 30px rgba(16, 24, 39, .06);
            text-align: center;
        }

        .icone {
            width: 75px;
            height: 75px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 22px;
            border-radius: 50%;
            font-size: 34px;
            background: <?= $sucesso ? "#DCFCE7" : "#FEF2F2" ?>;
        }

        h1 {
            font-size: 23px;
            margin-bottom: 13px;
        }

        p {
            color: #667085;
            font-size: 14px;
            line-height: 1.8;
            margin-bottom: 25px;
        }

        .botao {
            display: inline-block;
            padding: 13px 22px;
            border-radius: 10px;
            background: #00AEEF;
            color: white;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            transition: .2s;
        }

        .botao:hover {
            background: #087EAD;
        }

        .logo {
            margin-bottom: 22px;
            font-size: 20px;
            font-weight: 700;
            letter-spacing: .5px;
        }

        .logo span {
            color: #00AEEF;
        }
    </style>
</head>

<body>

    <main class="container">

        <div class="logo">
            <span>P</span>ARK POINT
        </div>

        <div class="icone">
            <?= $sucesso ? "✓" : "!" ?>
        </div>

        <h1>
            <?= $sucesso ? "Veículo removido!" : "Não foi possível remover" ?>
        </h1>

        <p><?= htmlspecialchars($mensagem, ENT_QUOTES, "UTF-8") ?></p>

        <a href="meus-veiculos.php" class="botao">
            Voltar para meus veículos
        </a>

    </main>

</body>
</html>
