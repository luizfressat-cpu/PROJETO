
<?php

require_once __DIR__ . "/iniciar_sessao.php";

require_once __DIR__ . "/PHPMailer-master/src/Exception.php";
require_once __DIR__ . "/PHPMailer-master/src/PHPMailer.php";
require_once __DIR__ . "/PHPMailer-master/src/SMTP.php";

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function h($valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, "UTF-8");
}

// Aceita somente POST.
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: index.php#contato");
    exit;
}

// Recupera e valida o token.
$tokenRecebido = $_POST["contato_token"] ?? "";
$tokenSessao = $_SESSION["contato_token"] ?? "";

if (
    !is_string($tokenRecebido) ||
    !is_string($tokenSessao) ||
    $tokenSessao === "" ||
    !hash_equals($tokenSessao, $tokenRecebido)
) {
    http_response_code(403);
    exit("A sessão do formulário expirou. Volte à página inicial e tente novamente.");
}

// Guarda os dados.
$nome = trim($_POST["nome"] ?? "");
$email = trim($_POST["email"] ?? "");
$assunto = trim($_POST["assunto"] ?? "");
$mensagem = trim($_POST["mensagem"] ?? "");

// Valida campos obrigatórios.
if (
    $nome === "" ||
    $email === "" ||
    $assunto === "" ||
    $mensagem === ""
) {
    exit("Preencha todos os campos.");
}

// Valida tamanho.
if (
    mb_strlen($nome) > 150 ||
    mb_strlen($email) > 254 ||
    mb_strlen($assunto) > 150 ||
    mb_strlen($mensagem) > 5000
) {
    exit("Um ou mais campos ultrapassaram o limite permitido.");
}

// Valida e-mail.
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    exit("Digite um endereço de e-mail válido.");
}

// Impede injeção de cabeçalhos.
if (
    preg_match('/[\r\n]/', $nome) ||
    preg_match('/[\r\n]/', $email) ||
    preg_match('/[\r\n]/', $assunto)
) {
    exit("Os dados informados são inválidos.");
}

// Verifica configuração de e-mail.
$configuracaoEmail = __DIR__ . "/email-config.php";

if (!file_exists($configuracaoEmail)) {
    error_log("Configuração de e-mail do Park Point não encontrada.");
    http_response_code(500);
    exit("O serviço de contato está temporariamente indisponível.");
}

require_once $configuracaoEmail;

if (
    !defined("PARKPOINT_EMAIL") ||
    !defined("PARKPOINT_EMAIL_APP_PASSWORD") ||
    PARKPOINT_EMAIL === "" ||
    PARKPOINT_EMAIL_APP_PASSWORD === ""
) {
    error_log("Configuração SMTP incompleta.");
    http_response_code(500);
    exit("O serviço de contato está temporariamente indisponível.");
}

$mail = new PHPMailer(true);

try {

    $mail->isSMTP();
    $mail->Host = "smtp.gmail.com";
    $mail->SMTPAuth = true;
    $mail->Username = PARKPOINT_EMAIL;
    $mail->Password = PARKPOINT_EMAIL_APP_PASSWORD;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = 587;
    $mail->CharSet = "UTF-8";

    $mail->setFrom(PARKPOINT_EMAIL, "Park Point - Contato");
    $mail->Sender = PARKPOINT_EMAIL;

    $mail->addAddress(PARKPOINT_EMAIL, "Park Point");
    $mail->addReplyTo($email, $nome);

    $mail->Subject = "Park Point - " . $assunto;
    $mail->isHTML(true);

    $mail->Body = "
        <div style='font-family: Arial, sans-serif; max-width: 600px;'>
            <h2 style='color: #087EAD;'>
                Nova mensagem pelo Park Point
            </h2>

            <p><strong>Nome:</strong> " . h($nome) . "</p>
            <p><strong>E-mail:</strong> " . h($email) . "</p>
            <p><strong>Assunto:</strong> " . h($assunto) . "</p>

            <hr>

            <p><strong>Mensagem:</strong></p>
            <p>" . nl2br(h($mensagem)) . "</p>
        </div>
    ";

    $mail->AltBody =
        "Nova mensagem pelo Park Point\n\n" .
        "Nome: " . $nome . "\n" .
        "E-mail: " . $email . "\n" .
        "Assunto: " . $assunto . "\n\n" .
        "Mensagem:\n" . $mensagem;

    $mail->send();

} catch (Exception $e) {

    error_log("Erro no envio de contato: " . $mail->ErrorInfo);

    http_response_code(500);
    exit("Não foi possível enviar sua mensagem. Tente novamente mais tarde.");
}

// Só consome o token depois do envio bem-sucedido.
unset($_SESSION["contato_token"]);

// Gera um novo token para o próximo formulário.
$_SESSION["contato_token"] = bin2hex(random_bytes(32));

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mensagem enviada - Park Point</title>
    <link rel="stylesheet" href="style.css">

    <style>
        .contato-sucesso {
            min-height: calc(100vh - 150px);
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 50px 20px;
        }

        .contato-box {
            width: 100%;
            max-width: 520px;
            background: white;
            padding: 45px 35px;
            border-radius: 22px;
            border: 1px solid #e8edf5;
            box-shadow: 0 15px 40px rgba(0,0,0,0.06);
            text-align: center;
        }

        .contato-icon {
            width: 75px;
            height: 75px;
            margin: 0 auto 20px;
            border-radius: 50%;
            background: #dcfce7;
            color: #16a34a;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 38px;
        }

        .contato-box h1 {
            font-size: 27px;
            margin-bottom: 10px;
        }

        .contato-box p {
            color: #6b7280;
            font-size: 14px;
            margin-bottom: 15px;
            line-height: 1.6;
        }
    </style>
</head>

<body>

<header class="navbar">
    <div class="navbar-content">
        <a href="index.php" class="logo">
            <div class="logo-icon">P</div>
            Park <span>Point</span>
        </a>

        <nav class="nav-menu">
            <a href="index.php">Início</a>
            <a href="index.php#sobre">Sobre</a>
            <a href="index.php#como-funciona">Como funciona</a>
            <a href="index.php#contato">Contato</a>
            <a href="entrar.php" class="btn-login">Entrar</a>
        </nav>
    </div>
</header>

<main class="contato-sucesso">
    <div class="contato-box">
        <div class="contato-icon">✓</div>

        <h1>Mensagem enviada!</h1>

        <p>
            Obrigado pelo contato,
            <strong><?= h($nome) ?></strong>!
        </p>

        <p>
            Sua mensagem foi enviada para a equipe do Park Point.
        </p>

        <a href="index.php" class="btn-primary">
            Voltar para o início
        </a>
    </div>
</main>

<footer>
    <p>
        © <?= date("Y") ?> Park Point — Sistema de Estacionamento
    </p>
</footer>

</body>
</html>
