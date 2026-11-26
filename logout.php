
<?php

// Inicia a sessão.
require_once __DIR__ . "/iniciar_sessao.php";

// Limpa todos os dados armazenados na sessão.
$_SESSION = [];

// Remove o cookie da sessão, se estiver sendo utilizado.
if (ini_get("session.use_cookies")) {
    $parametros = session_get_cookie_params();

    setcookie(
        session_name(),
        "",
        time() - 42000,
        $parametros["path"],
        $parametros["domain"],
        $parametros["secure"],
        $parametros["httponly"]
    );
}

// Destrói a sessão no servidor.
session_destroy();

// Impede cache da página após o logout.
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

// Redireciona para a página inicial.
header("Location: index.php");
exit;

?>
