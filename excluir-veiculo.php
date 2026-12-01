
<?php
require_once __DIR__ . "/iniciar_sessao.php";
require_once __DIR__ . "/conexao.php";

// Impede o armazenamento de dados privados no cache.
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

// Verifica se o usuário está autenticado.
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

// Valida o ID recebido.
if ($veiculo_id === false || $veiculo_id === null || $veiculo_id <= 0) {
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

            // Confirma que o veículo pertence ao usuário
            // e continua ativo.
            $stmt = $pdo->prepare("
                SELECT id
                FROM veiculos
                WHERE id = ?
                  AND usuario_id = ?
                  AND ativo = 1
                LIMIT 1
                FOR UPDATE
            ");

            $stmt->execute([$veiculo_id, $usuario_id]);

            $veiculo = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$veiculo) {
                $pdo->rollBack();

                $mensagem = "Veículo não encontrado ou já removido da sua lista.";

            } else {

                // Verifica se existe estacionamento ativo.
                $stmt = $pdo->prepare("
                    SELECT id
                    FROM estacionamentos
                    WHERE veiculo_id = ?
                      AND saida IS NULL
                    LIMIT 1
                ");

                $stmt->execute([$veiculo_id]);

                $estacionamento_ativo = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($estacionamento_ativo) {
                    $pdo->rollBack();

                    $mensagem = "Este veículo possui um estacionamento ativo. Finalize o estacionamento antes de removê-lo.";

                } else {

                    // Arquiva o veículo sem apagar seu histórico.
                    $stmt = $pdo->prepare("
                        UPDATE veiculos
                        SET ativo = 0
                        WHERE id = ?
                          AND usuario_id = ?
                          AND ativo = 1
                    ");

                    $stmt->execute([
                        $veiculo_id,
                        $usuario_id
                    ]);

                    if ($stmt->rowCount() !== 1) {
                        $pdo->rollBack();

                        $mensagem = "Não foi possível remover o veículo da sua lista.";

                    } else {

                        $pdo->commit();

                        $sucesso = true;

                        $mensagem = "Veículo removido da sua lista com sucesso. O histórico de estacionamentos foi preservado.";

                        // Renova o token após a operação.
                        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
                    }
                }
            }

        } catch (PDOException $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log(
                "Erro no banco ao remover veículo: " . $e->getMessage()
            );

            http_response_code(500);

            $mensagem = "Ocorreu um erro ao processar a solicitação. Tente novamente.";

        } catch (Throwable $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log(
                "Erro ao remover veículo: " . $e->getMessage()
            );

            http_response_code(500);

            $mensagem = "Não foi possível concluir a operação. Tente novamente mais tarde.";
        }
    }
}

// Função para proteger a saída de dados.
function h($valor): string
{
    return htmlspecialchars(
        (string) ($valor ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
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
            font-weight: 700;
            background: <?= $sucesso ? "#DCFCE7" : "#FEF2F2" ?>;
            color: <?= $sucesso ? "#15803D" : "#DC2626" ?>;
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
            color: #FFFFFF;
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
            font-size: 21px;
            font-weight: 800;
            letter-spacing: .5px;
            color: #172033;
        }

        .logo span {
            color: #00AEEF;
        }

        @media (max-width: 480px) {
            .container {
                padding: 32px 22px;
            }

            h1 {
                font-size: 20px;
            }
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

        <p><?= h($mensagem) ?></p>

        <a href="meus-veiculos.php" class="botao">
            Voltar para meus veículos
        </a>

    </main>

</body>
</html>
