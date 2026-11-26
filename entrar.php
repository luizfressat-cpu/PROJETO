
<?php
require_once __DIR__ . "/iniciar_sessao.php";
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

require_once "conexao.php";

$erro = "";
$emailInformado = "";

$limiteTentativas = 5;

// Cria o token CSRF.
if (
    empty($_SESSION["csrf_login"]) ||
    !is_string($_SESSION["csrf_login"])
) {
    $_SESSION["csrf_login"] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION["csrf_login"];

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $tokenFormulario = $_POST["csrf_token"] ?? "";

    if (
        !is_string($tokenFormulario) ||
        !hash_equals($csrfToken, $tokenFormulario)
    ) {
        $erro = "Sua sessão expirou. Atualize a página e tente novamente.";

    } else {

        $email = $_POST["email"] ?? "";
        $senha = $_POST["senha"] ?? "";

        if (!is_string($email) || !is_string($senha)) {

            $erro = "Dados inválidos.";

        } else {

            $email = strtolower(trim($email));
            $emailInformado = $email;

            if ($email === "" || $senha === "") {

                $erro = "Preencha todos os campos.";

            } else {

                try {

                    // Identifica a combinação de e-mail e IP.
                    $ip = $_SERVER["REMOTE_ADDR"] ?? "desconhecido";

                    $emailHash = hash("sha256", $email);
                    $ipHash = hash("sha256", $ip);

                    $pdo->beginTransaction();

                    // Cria o registro caso ainda não exista.
                    $stmt = $pdo->prepare("
                        INSERT IGNORE INTO login_tentativas
                            (email_hash, ip_hash, tentativas)
                        VALUES (?, ?, 0)
                    ");

                    $stmt->execute([$emailHash, $ipHash]);

                    // Reinicia bloqueios que já expiraram.
                    $stmt = $pdo->prepare("
                        UPDATE login_tentativas
                        SET tentativas = 0,
                            bloqueado_ate = NULL
                        WHERE email_hash = ?
                          AND ip_hash = ?
                          AND bloqueado_ate IS NOT NULL
                          AND bloqueado_ate <= NOW()
                    ");

                    $stmt->execute([$emailHash, $ipHash]);

                    // Consulta o controle de tentativas.
                    $stmt = $pdo->prepare("
                        SELECT
                            tentativas,
                            (
                                bloqueado_ate IS NOT NULL
                                AND bloqueado_ate > NOW()
                            ) AS bloqueado,
                            GREATEST(
                                1,
                                CEIL(
                                    TIMESTAMPDIFF(
                                        SECOND,
                                        NOW(),
                                        bloqueado_ate
                                    ) / 60
                                )
                            ) AS minutos_restantes
                        FROM login_tentativas
                        WHERE email_hash = ?
                          AND ip_hash = ?
                        LIMIT 1
                        FOR UPDATE
                    ");

                    $stmt->execute([$emailHash, $ipHash]);

                    $controle = $stmt->fetch(PDO::FETCH_ASSOC);

                    if (!$controle) {
                        throw new RuntimeException(
                            "Não foi possível consultar o controle de login."
                        );
                    }

                    if ((int) $controle["bloqueado"] === 1) {

                        $pdo->commit();

                        $minutos = (int) $controle["minutos_restantes"];

                        $erro = "Muitas tentativas incorretas. Tente novamente em aproximadamente {$minutos} minuto(s).";

                    } else {

                        // Verifica o formato do e-mail.
                        $emailValido = (
                            strlen($email) <= 150 &&
                            filter_var($email, FILTER_VALIDATE_EMAIL)
                        );

                        $usuario = false;

                        if ($emailValido) {

                            $stmt = $pdo->prepare("
                                SELECT id, nome, email, senha, perfil
                                FROM usuarios
                                WHERE email = ?
                                LIMIT 1
                            ");

                            $stmt->execute([$email]);

                            $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
                        }

                        // Confere as credenciais.
                        if (
                            $usuario &&
                            password_verify($senha, $usuario["senha"])
                        ) {

                            // Remove o controle após login correto.
                            $stmt = $pdo->prepare("
                                DELETE FROM login_tentativas
                                WHERE email_hash = ?
                                  AND ip_hash = ?
                            ");

                            $stmt->execute([$emailHash, $ipHash]);

                            $pdo->commit();

                            // Renova o ID da sessão.
                            session_regenerate_id(true);

                            $_SESSION["usuario_id"] = (int) $usuario["id"];
                            $_SESSION["usuario_nome"] = $usuario["nome"];
                            $_SESSION["usuario_email"] = $usuario["email"];
                            $_SESSION["perfil"] = $usuario["perfil"];

                            // Token CSRF das páginas autenticadas.
                            $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

                            unset($_SESSION["csrf_login"]);

                            // Redireciona conforme o perfil.
                            if ($usuario["perfil"] === "admin") {
                                header("Location: admin.php");
                                exit;
                            }

                            if ($usuario["perfil"] === "funcionario") {
                                header("Location: funcionario.php");
                                exit;
                            }

                            header("Location: dashboard.php");
                            exit;

                        } else {

                            // Registra a tentativa incorreta.
                            $tentativas = (int) $controle["tentativas"] + 1;

                            if ($tentativas >= $limiteTentativas) {

                                $stmt = $pdo->prepare("
                                    UPDATE login_tentativas
                                    SET tentativas = ?,
                                        bloqueado_ate = DATE_ADD(
                                            NOW(),
                                            INTERVAL 15 MINUTE
                                        ),
                                        ultima_tentativa = NOW()
                                    WHERE email_hash = ?
                                      AND ip_hash = ?
                                ");

                                $stmt->execute([
                                    $tentativas,
                                    $emailHash,
                                    $ipHash
                                ]);

                                $erro = "Muitas tentativas incorretas. Aguarde 15 minutos antes de tentar novamente.";

                            } else {

                                $stmt = $pdo->prepare("
                                    UPDATE login_tentativas
                                    SET tentativas = ?,
                                        bloqueado_ate = NULL,
                                        ultima_tentativa = NOW()
                                    WHERE email_hash = ?
                                      AND ip_hash = ?
                                ");

                                $stmt->execute([
                                    $tentativas,
                                    $emailHash,
                                    $ipHash
                                ]);

                                $restantes = $limiteTentativas - $tentativas;

                                $erro = "E-mail ou senha incorretos. Tentativas restantes: {$restantes}.";
                            }

                            $pdo->commit();
                        }
                    }

                } catch (Throwable $e) {

                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }

                    error_log(
                        "Erro no login do Park Point: " . $e->getMessage()
                    );

                    $erro = "Não foi possível entrar agora. Tente novamente.";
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

    <title>Entrar | Park Point</title>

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
            --vermelho: #B91C1C;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            font-family: "Poppins", sans-serif;
            background: var(--fundo);
            color: var(--texto);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 30px 20px;
        }

        .container {
            width: 100%;
            max-width: 1050px;
            min-height: 590px;
            display: grid;
            grid-template-columns: 0.9fr 1.1fr;
            background: var(--branco);
            border: 1px solid var(--borda);
            border-radius: 22px;
            overflow: hidden;
            box-shadow: 0 15px 45px rgba(23, 32, 51, 0.08);
        }

        /* LADO INSTITUCIONAL */

        .lado-esquerdo {
            background: linear-gradient(
                145deg,
                var(--azul),
                var(--azul-escuro)
            );
            color: var(--branco);
            padding: 50px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }

        .lado-esquerdo::before {
            content: "";
            position: absolute;
            width: 280px;
            height: 280px;
            border: 45px solid rgba(255, 255, 255, 0.08);
            border-radius: 50%;
            right: -120px;
            bottom: -100px;
        }

        .logo {
            font-size: 25px;
            font-weight: 800;
            letter-spacing: 1px;
            margin-bottom: 55px;
            position: relative;
            z-index: 1;
        }

        .logo span {
            color: #DDF7FF;
        }

        .lado-esquerdo h1 {
            font-size: 36px;
            line-height: 1.3;
            font-weight: 700;
            margin-bottom: 18px;
            position: relative;
            z-index: 1;
        }

        .lado-esquerdo p {
            font-size: 14px;
            line-height: 1.8;
            color: rgba(255, 255, 255, 0.92);
            position: relative;
            z-index: 1;
        }

        .destaque {
            margin-top: 30px;
            padding: 15px 17px;
            border: 1px solid rgba(255, 255, 255, 0.25);
            background: rgba(255, 255, 255, 0.10);
            border-radius: 12px;
            font-size: 12px;
            line-height: 1.7;
            position: relative;
            z-index: 1;
        }

        /* FORMULÁRIO */

        .lado-direito {
            padding: 55px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .titulo-formulario {
            margin-bottom: 30px;
        }

        .titulo-formulario h2 {
            font-size: 29px;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .titulo-formulario p {
            color: var(--cinza);
            font-size: 13px;
            line-height: 1.6;
        }

        .campo {
            margin-bottom: 20px;
        }

        .campo label {
            display: block;
            margin-bottom: 8px;
            color: var(--texto);
            font-size: 13px;
            font-weight: 600;
        }

        .campo input {
            width: 100%;
            padding: 14px 15px;
            border: 1px solid var(--borda);
            border-radius: 10px;
            background: #FAFBFC;
            color: var(--texto);
            font-family: inherit;
            font-size: 14px;
            outline: none;
            transition: border-color 0.2s, box-shadow 0.2s;
        }

        .campo input::placeholder {
            color: #98A2B3;
        }

        .campo input:focus {
            border-color: var(--azul);
            background: var(--branco);
            box-shadow: 0 0 0 3px rgba(0, 174, 239, 0.12);
        }

        .botao {
            width: 100%;
            padding: 14px 18px;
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

        .botao:hover {
            background: var(--azul-escuro);
            transform: translateY(-2px);
        }

        .erro {
            padding: 13px 15px;
            margin-bottom: 20px;
            border: 1px solid #FECACA;
            border-radius: 10px;
            background: #FEF2F2;
            color: var(--vermelho);
            font-size: 13px;
            line-height: 1.5;
        }

        .links {
            margin-top: 25px;
            text-align: center;
            color: var(--cinza);
            font-size: 13px;
            line-height: 1.8;
        }

        .links a {
            color: var(--azul-escuro);
            text-decoration: none;
            font-weight: 600;
        }

        .links a:hover {
            text-decoration: underline;
        }

        .voltar {
            margin-top: 22px;
            text-align: center;
        }

        .voltar a {
            color: var(--cinza);
            font-size: 12px;
            text-decoration: none;
            transition: color 0.2s;
        }

        .voltar a:hover {
            color: var(--azul-escuro);
        }

        /* RESPONSIVIDADE */

        @media (max-width: 800px) {
            .container {
                max-width: 520px;
                grid-template-columns: 1fr;
            }

            .lado-esquerdo {
                padding: 32px;
            }

            .logo {
                margin-bottom: 25px;
            }

            .lado-esquerdo h1 {
                font-size: 28px;
            }

            .destaque {
                margin-top: 20px;
            }

            .lado-direito {
                padding: 35px;
            }
        }

        @media (max-width: 480px) {
            body {
                padding: 15px;
            }

            .container {
                border-radius: 16px;
            }

            .lado-esquerdo {
                padding: 27px;
            }

            .lado-esquerdo h1 {
                font-size: 25px;
            }

            .lado-direito {
                padding: 27px;
            }

            .titulo-formulario h2 {
                font-size: 25px;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <section class="lado-esquerdo">

        <div class="logo">
            <span>P</span>ARK POINT
        </div>

        <h1>Bem-vindo de volta!</h1>

        <p>
            Acesse sua conta e tenha tudo sobre seu estacionamento
            em um só lugar.
        </p>

        <div class="destaque">
            Gerencie seus veículos, consulte vagas disponíveis
            e acompanhe suas reservas com praticidade.
        </div>

    </section>

    <section class="lado-direito">

        <div class="titulo-formulario">
            <h2>Entrar</h2>
            <p>Informe seus dados para acessar o Park Point.</p>
        </div>

        <?php if ($erro !== ""): ?>

            <div class="erro" role="alert">
                <?= h($erro) ?>
            </div>

        <?php endif; ?>

        <form method="POST" action="entrar.php">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= h($csrfToken) ?>"
            >

            <div class="campo">

                <label for="email">E-mail</label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    placeholder="Digite seu e-mail"
                    value="<?= h($emailInformado) ?>"
                    autocomplete="username"
                    maxlength="254"
                    required
                >

            </div>

            <div class="campo">

                <label for="senha">Senha</label>

                <input
                    type="password"
                    id="senha"
                    name="senha"
                    placeholder="Digite sua senha"
                    autocomplete="current-password"
                    required
                >

            </div>

            <button type="submit" class="botao">
                Entrar na conta
            </button>

        </form>

        <div class="links">
            Ainda não possui uma conta?
            <a href="cadastro.php">Criar conta</a>
        </div>

        <div class="voltar">
            <a href="index.php">← Voltar para o início</a>
        </div>

    </section>

</div>

</body>
</html>
