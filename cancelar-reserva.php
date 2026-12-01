
<?php
require_once __DIR__ . "/iniciar_sessao.php";
require_once "conexao.php";

// Verifica se o usuário está logado.
if (!isset($_SESSION["usuario_id"])) {
    header("Location: entrar.php");
    exit;
}

// Define o destino conforme o perfil da sessão.
// Essa definição serve apenas para redirecionamento.
$destino = in_array(
    $_SESSION["perfil"] ?? "",
    ["admin", "funcionario"],
    true
)
    ? "funcionario.php"
    : "minhas-reservas.php";

// Aceita somente requisições POST.
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: " . $destino);
    exit;
}

$usuario_id = filter_var(
    $_SESSION["usuario_id"],
    FILTER_VALIDATE_INT,
    ["options" => ["min_range" => 1]]
);

$reserva_id = filter_var(
    $_POST["id"] ?? null,
    FILTER_VALIDATE_INT,
    ["options" => ["min_range" => 1]]
);

$tokenSessao = $_SESSION["csrf_token"] ?? "";
$tokenFormulario = $_POST["csrf_token"] ?? "";

// Valida o ID e o token CSRF.
if (
    $usuario_id === false ||
    $usuario_id === null ||
    $reserva_id === false ||
    $reserva_id === null ||
    !is_string($tokenSessao) ||
    !is_string($tokenFormulario) ||
    $tokenSessao === "" ||
    !hash_equals($tokenSessao, $tokenFormulario)
) {
    http_response_code(400);
    exit("Solicitação inválida. Volte e tente novamente.");
}

try {
    $pdo->beginTransaction();

    /*
     * 1. Consulta o perfil atual diretamente no banco.
     * Não confia somente no perfil armazenado na sessão.
     */
    $stmt = $pdo->prepare("
        SELECT perfil
        FROM usuarios
        WHERE id = ?
        LIMIT 1
        FOR UPDATE
    ");

    $stmt->execute([$usuario_id]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$usuario) {
        $pdo->rollBack();

        session_unset();
        session_destroy();

        header("Location: entrar.php");
        exit;
    }

    $perfil = (string) $usuario["perfil"];

    $_SESSION["perfil"] = $perfil;

    // Somente os três perfis conhecidos podem continuar.
    if (!in_array($perfil, ["cliente", "funcionario", "admin"], true)) {
        throw new RuntimeException("Perfil sem autorização.");
    }

    /*
     * 2. Localiza e bloqueia o estacionamento ativo.
     *
     * Cliente:
     * Só pode finalizar estacionamento de veículo próprio.
     *
     * Funcionário e administrador:
     * Podem finalizar qualquer estacionamento ativo.
     */
    if ($perfil === "cliente") {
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

    } else {
        $stmt = $pdo->prepare("
            SELECT
                e.id,
                e.vaga_id,
                ve.placa
            FROM estacionamentos e
            INNER JOIN veiculos ve
                ON ve.id = e.veiculo_id
            WHERE e.id = ?
              AND e.saida IS NULL
            LIMIT 1
            FOR UPDATE
        ");

        $stmt->execute([$reserva_id]);
    }

    $reserva = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$reserva) {
        $pdo->rollBack();

        header("Location: " . (
            $perfil === "cliente"
                ? "minhas-reservas.php"
                : "funcionario.php"
        ));
        exit;
    }

    /*
     * 3. Bloqueia a vaga correspondente.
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
     * 4. Registra o horário de saída.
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
     * 5. Libera a vaga.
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
     * 6. Confirma as alterações.
     */
    $pdo->commit();

    // Redireciona conforme o perfil real do usuário.
    if ($perfil === "cliente") {
        header("Location: minhas-reservas.php");
    } else {
        header("Location: funcionario.php");
    }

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
