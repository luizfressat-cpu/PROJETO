
<?php
require_once __DIR__ . "/iniciar_sessao.php";
require_once "conexao.php";

$erro = "";
$sucesso = "";

$nomeInformado = "";
$emailInformado = "";

// Gera o token CSRF.
if (
    empty($_SESSION["csrf_cadastro"]) ||
    !is_string($_SESSION["csrf_cadastro"])
) {
    $_SESSION["csrf_cadastro"] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION["csrf_cadastro"];

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $tokenFormulario = $_POST["csrf_token"] ?? "";

    // Verifica o token de segurança.
    if (
        !is_string($tokenFormulario) ||
        !is_string($csrfToken) ||
        !hash_equals($csrfToken, $tokenFormulario)
    ) {
        $erro = "Sua sessão expirou. Atualize a página e tente novamente.";

    } else {

        $nome = $_POST["nome"] ?? "";
        $email = $_POST["email"] ?? "";
        $senha = $_POST["senha"] ?? "";
        $confirmar_senha = $_POST["confirmar_senha"] ?? "";

        // Verifica se todos os campos são textos.
        if (
            !is_string($nome) ||
            !is_string($email) ||
            !is_string($senha) ||
            !is_string($confirmar_senha)
        ) {
            $erro = "Dados inválidos.";

        } else {

            $nome = trim($nome);
            $email = strtolower(trim($email));

            $nomeInformado = $nome;
            $emailInformado = $email;

            $tamanhoNome = function_exists("mb_strlen")
                ? mb_strlen($nome, "UTF-8")
                : strlen($nome);

            if (
                $nome === "" ||
                $email === "" ||
                $senha === "" ||
                $confirmar_senha === ""
            ) {
                $erro = "Preencha todos os campos.";

            } elseif (
                !preg_match("//u", $nome) ||
                preg_match('/[\x00-\x1F\x7F]/', $nome) ||
                $tamanhoNome > 100
            ) {
                $erro = "Digite um nome válido com até 100 caracteres.";

            } elseif (
                strlen($email) > 254 ||
                !filter_var($email, FILTER_VALIDATE_EMAIL)
            ) {
                $erro = "Digite um e-mail válido.";

            } elseif ($senha !== $confirmar_senha) {
                $erro = "As senhas não são iguais.";

            } elseif (strlen($senha) < 8) {
                $erro = "A senha deve ter pelo menos 8 caracteres.";

            } elseif (strlen($senha) > 72) {
                $erro = "A senha ultrapassou o limite permitido.";

            } else {

                try {

                    // Verifica se o e-mail já existe.
                    $stmt = $pdo->prepare(
                        "SELECT id FROM usuarios WHERE email = ? LIMIT 1"
                    );

                    $stmt->execute([$email]);

                    if ($stmt->fetch()) {

                        $erro = "Este e-mail já está cadastrado.";

                    } else {

                        // Protege a senha com hash.
                        $senha_hash = password_hash(
                            $senha,
                            PASSWORD_DEFAULT
                        );

                        // Insere o novo usuário.
                        $stmt = $pdo->prepare(
                            "INSERT INTO usuarios (nome, email, senha)
                             VALUES (?, ?, ?)"
                        );

                        $stmt->execute([
                            $nome,
                            $email,
                            $senha_hash
                        ]);

                        // Renova o identificador da sessão.
                        session_regenerate_id(true);

                        // Renova o token CSRF.
                        $_SESSION["csrf_cadastro"] = bin2hex(
                            random_bytes(32)
                        );

                        $csrfToken = $_SESSION["csrf_cadastro"];

                        $sucesso = "Cadastro realizado com sucesso!";

                        $nomeInformado = "";
                        $emailInformado = "";
                    }

                } catch (PDOException $e) {

                    // Trata e-mails duplicados protegidos pelo UNIQUE.
                    if ($e->getCode() === "23000") {

                        $erro = "Este e-mail já está cadastrado.";

                    } else {

                        error_log(
                            "Erro no cadastro do Park Point: "
                            . $e->getMessage()
                        );

                        $erro = "Não foi possível realizar o cadastro. Tente novamente.";
                    }

                } catch (Throwable $e) {

                    error_log(
                        "Erro no cadastro do Park Point: "
                        . $e->getMessage()
                    );

                    $erro = "Não foi possível realizar o cadastro. Tente novamente.";
                }
            }
        }
    }
}

function h($valor): string {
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

    <title>Criar conta | Park Point</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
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

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            padding: 30px 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: "Poppins", sans-serif;
            background: var(--fundo);
            color: var(--texto);
        }

        .cadastro-page {
            width: 100%;
            max-width: 1050px;
            min-height: 620px;
            display: grid;
            grid-template-columns: 0.9fr 1.1fr;
            background: var(--branco);
            border: 1px solid var(--borda);
            border-radius: 22px;
            overflow: hidden;
            box-shadow: 0 15px 45px rgba(23, 32, 51, 0.08);
        }

        /* LADO INSTITUCIONAL */

        .cadastro-info {
            position: relative;
            overflow: hidden;
            padding: 50px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            color: var(--branco);
            background: linear-gradient(
                145deg,
                var(--azul),
                var(--azul-escuro)
            );
        }

        .cadastro-info::before {
            content: "";
            position: absolute;
            width: 280px;
            height: 280px;
            right: -120px;
            bottom: -100px;
            border: 45px solid rgba(255, 255, 255, 0.08);
            border-radius: 50%;
        }

        .cadastro-logo {
            width: 58px;
            height: 58px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 30px;
            border-radius: 15px;
            background: var(--branco);
            color: var(--azul-escuro);
            font-size: 30px;
            font-weight: 800;
            position: relative;
            z-index: 1;
        }

        .cadastro-info h1 {
            margin-bottom: 18px;
            font-size: 36px;
            line-height: 1.3;
            font-weight: 800;
            position: relative;
            z-index: 1;
        }

        .cadastro-info h1 span {
            color: #DDF7FF;
        }

        .cadastro-info p {
            max-width: 380px;
            color: rgba(255, 255, 255, 0.92);
            font-size: 14px;
            line-height: 1.8;
            position: relative;
            z-index: 1;
        }

        .cadastro-items {
            margin-top: 35px;
            position: relative;
            z-index: 1;
        }

        .cadastro-item {
            margin-bottom: 15px;
            padding: 13px 15px;
            border: 1px solid rgba(255, 255, 255, 0.20);
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.08);
            color: #F0FAFE;
            font-size: 13px;
        }

        /* FORMULÁRIO */

        .cadastro-form-area {
            padding: 45px 55px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--branco);
        }

        .cadastro-form {
            width: 100%;
            max-width: 390px;
        }

        .cadastro-form h2 {
            margin-bottom: 8px;
            color: var(--texto);
            font-size: 29px;
            font-weight: 700;
        }

        .cadastro-subtitle {
            margin-bottom: 25px;
            color: var(--cinza);
            font-size: 13px;
            line-height: 1.6;
        }

        .cadastro-error {
            padding: 13px 15px;
            margin-bottom: 18px;
            border: 1px solid #FECACA;
            border-radius: 10px;
            background: #FEF2F2;
            color: var(--vermelho);
            font-size: 13px;
            line-height: 1.5;
        }

        .cadastro-success {
            padding: 15px;
            margin-bottom: 18px;
            border: 1px solid #BBF7D0;
            border-radius: 10px;
            background: #F0FDF4;
            color: var(--verde);
            font-size: 13px;
            line-height: 1.7;
        }

        .cadastro-success a {
            color: var(--azul-escuro);
            font-weight: 600;
            text-decoration: none;
        }

        .cadastro-success a:hover {
            text-decoration: underline;
        }

        .cadastro-label {
            display: block;
            margin-bottom: 8px;
            color: var(--texto);
            font-size: 13px;
            font-weight: 600;
        }

        .cadastro-input {
            width: 100%;
            height: 48px;
            padding: 0 14px;
            margin-bottom: 17px;
            border: 1px solid var(--borda);
            border-radius: 10px;
            background: #FAFBFC;
            color: var(--texto);
            font-family: inherit;
            font-size: 14px;
            outline: none;
            transition: border-color 0.2s, box-shadow 0.2s;
        }

        .cadastro-input::placeholder {
            color: #98A2B3;
        }

        .cadastro-input:focus {
            border-color: var(--azul);
            background: var(--branco);
            box-shadow: 0 0 0 3px rgba(0, 174, 239, 0.12);
        }

        .cadastro-button {
            width: 100%;
            min-height: 49px;
            margin-top: 5px;
            border: none;
            border-radius: 10px;
            background: var(--azul);
            color: var(--branco);
            font-family: inherit;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            transition: background 0.2s, transform 0.2s;
        }

        .cadastro-button:hover {
            background: var(--azul-escuro);
            transform: translateY(-2px);
        }

        .cadastro-login {
            margin-top: 22px;
            color: var(--cinza);
            font-size: 13px;
            text-align: center;
            line-height: 1.8;
        }

        .cadastro-login a {
            color: var(--azul-escuro);
            font-weight: 600;
            text-decoration: none;
        }

        .cadastro-login a:hover {
            text-decoration: underline;
        }

        .cadastro-back {
            display: block;
            margin-top: 18px;
            color: var(--cinza);
            font-size: 12px;
            text-align: center;
            text-decoration: none;
            transition: color 0.2s;
        }

        .cadastro-back:hover {
            color: var(--azul-escuro);
        }

        /* RESPONSIVIDADE */

        @media (max-width: 800px) {
            .cadastro-page {
                max-width: 520px;
                grid-template-columns: 1fr;
            }

            .cadastro-info {
                padding: 32px;
            }

            .cadastro-logo {
                margin-bottom: 22px;
            }

            .cadastro-info h1 {
                font-size: 29px;
            }

            .cadastro-items {
                margin-top: 22px;
            }

            .cadastro-form-area {
                padding: 35px;
            }
        }

        @media (max-width: 480px) {
            body {
                padding: 15px;
            }

            .cadastro-page {
                border-radius: 16px;
            }

            .cadastro-info,
            .cadastro-form-area {
                padding: 25px;
            }

            .cadastro-info h1 {
                font-size: 26px;
            }

            .cadastro-form h2 {
                font-size: 25px;
            }
        }
    </style>
</head>

<body>

<div class="cadastro-page">

    <section class="cadastro-info">

        <div class="cadastro-logo">P</div>

        <h1>
            Park <span>Point</span>
        </h1>

        <p>
            Crie sua conta e tenha tudo o que precisa
            para encontrar, reservar e acompanhar suas
            vagas de estacionamento.
        </p>

        <div class="cadastro-items">

            <div class="cadastro-item">
                🚗 Cadastre seus veículos
            </div>

            <div class="cadastro-item">
                🅿️ Encontre vagas disponíveis
            </div>

            <div class="cadastro-item">
                📋 Acompanhe suas reservas
            </div>

        </div>

    </section>

    <section class="cadastro-form-area">

        <div class="cadastro-form">

            <h2>Criar conta</h2>

            <p class="cadastro-subtitle">
                Preencha seus dados para começar.
            </p>

            <?php if ($erro !== ""): ?>

                <div class="cadastro-error" role="alert">
                    ⚠️ <?= h($erro) ?>
                </div>

            <?php endif; ?>

            <?php if ($sucesso !== ""): ?>

                <div class="cadastro-success" role="status">
                    ✅ <?= h($sucesso) ?>

                    <br><br>

                    <a href="entrar.php">
                        Clique aqui para entrar
                    </a>
                </div>

            <?php else: ?>

                <form method="POST" action="cadastro.php">

                    <!-- Token de proteção CSRF -->
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= h($csrfToken) ?>"
                    >

                    <label class="cadastro-label" for="nome">
                        Nome
                    </label>

                    <input
                        class="cadastro-input"
                        type="text"
                        id="nome"
                        name="nome"
                        placeholder="Digite seu nome"
                        value="<?= h($nomeInformado) ?>"
                        autocomplete="name"
                        maxlength="100"
                        required
                    >

                    <label class="cadastro-label" for="email">
                        E-mail
                    </label>

                    <input
                        class="cadastro-input"
                        type="email"
                        id="email"
                        name="email"
                        placeholder="Digite seu e-mail"
                        value="<?= h($emailInformado) ?>"
                        autocomplete="email"
                        maxlength="254"
                        required
                    >

                    <label class="cadastro-label" for="senha">
                        Senha
                    </label>

                    <input
                        class="cadastro-input"
                        type="password"
                        id="senha"
                        name="senha"
                        placeholder="Mínimo de 8 caracteres"
                        autocomplete="new-password"
                        minlength="8"
                        maxlength="72"
                        required
                    >

                    <label class="cadastro-label" for="confirmar_senha">
                        Confirmar senha
                    </label>

                    <input
                        class="cadastro-input"
                        type="password"
                        id="confirmar_senha"
                        name="confirmar_senha"
                        placeholder="Digite a senha novamente"
                        autocomplete="new-password"
                        minlength="8"
                        maxlength="72"
                        required
                    >

                    <button class="cadastro-button" type="submit">
                        Criar minha conta →
                    </button>

                </form>

            <?php endif; ?>

            <div class="cadastro-login">
                Já possui uma conta?
                <a href="entrar.php">Entrar</a>
            </div>

            <a class="cadastro-back" href="index.php">
                ← Voltar para o início
            </a>

        </div>

    </section>

</div>

</body>
</html>
