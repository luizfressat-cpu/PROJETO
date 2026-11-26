<?php

require_once __DIR__ . "/iniciar_sessao.php";

if (!isset($_SESSION["usuario_id"])) {
    header("Location: login.php");
    exit;
}

header("Location: dashboard.php");
exit;

?>
