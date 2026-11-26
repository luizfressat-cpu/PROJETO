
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
    header("Location: minhas-reservas.php");
    exit;
}

$usuario_id = (int) $_SESSION["usuario_id"];

$reserva_id = filter_var(
    $_POST["id"] ?? null,
    FILTER_VALIDATE_INT,
    ["options" => ["min_range" => 1]]
);

$tokenSessao = $_SESSION["csrf_token"] ?? "";
$tokenFormulario = $_POST["csrf_token"] ?? "";

// Validação do ID e do token CSRF.
if (
    $reserva_id === false ||
    $reserva_id === null ||
    !is_string($tokenSessao) ||
    !is_string($tokenFormulario) ||
    $tokenSessao === "" ||
    !hash_equals($tokenSessao, $tokenFormulario)
) {
    http_response_code(400);
    exit("Solicitação inválida. Volte para Minhas Reservas e tente novamente.");
}

try {
    $pdo->beginTransaction();

    /*
     * 1. Localiza e bloqueia o estacionamento ativo.
     * A movimentação precisa pertencer ao usuário conectado.
     *
     * Não exigimos veiculos.ativo = 1 porque um veículo
     * arquivado ainda pode possuir um estacionamento ativo.
     */
    $stmt = $pdo->prepare("
        SELECT
            e.id,
            e.vaga_id,
            ve.placa
        FROM estacionamentos e
        INNER JOIN veiculos ve
            ON ve.id = e.veiculo_id
        WHERE e.id = ?
          AND ve.usuario_id = ?
          AND e.saida IS NULL
        LIMIT 1
        FOR UPDATE
    ");

    $stmt->execute([$reserva_id, $usuario_id]);
    $reserva = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$reserva) {
        $pdo->rollBack();

        header("Location: minhas-reservas.php");
        exit;
    }

    /*
     * 2. Bloqueia a vaga correspondente.
     */
    $stmt = $pdo->prepare("
        SELECT id, status
        FROM vagas
        WHERE id = ?
        LIMIT 1
        FOR UPDATE
    ");

    $stmt->execute([(int) $reserva["vaga_id"]]);
    $vaga = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$vaga) {
        throw new RuntimeException(
            "A vaga vinculada ao estacionamento não foi encontrada."
        );
    }

    if ($vaga["status"] !== "ocupada") {
        throw new RuntimeException(
            "A vaga não está marcada como ocupada."
        );
    }

    /*
     * 3. Registra o horário de saída.
     */
    $stmt = $pdo->prepare("
        UPDATE estacionamentos
        SET saida = NOW()
        WHERE id = ?
          AND saida IS NULL
    ");

    $stmt->execute([$reserva_id]);

    if ($stmt->rowCount() !== 1) {
        throw new RuntimeException(
            "O estacionamento não pôde ser finalizado."
        );
    }

    /*
     * 4. Libera a vaga.
     */
    $stmt = $pdo->prepare("
        UPDATE vagas
        SET status = 'livre'
        WHERE id = ?
          AND status = 'ocupada'
    ");

    $stmt->execute([(int) $reserva["vaga_id"]]);

    if ($stmt->rowCount() !== 1) {
        throw new RuntimeException(
            "Não foi possível liberar a vaga."
        );
    }

    /*
     * 5. Confirma as alterações.
     */
    $pdo->commit();

    header("Location: minhas-reservas.php");
    exit;

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log(
        "Erro ao finalizar estacionamento: " . $e->getMessage()
    );

    http_response_code(500);

    exit(
        "Não foi possível finalizar o estacionamento. "
        . "Tente novamente."
    );
}
