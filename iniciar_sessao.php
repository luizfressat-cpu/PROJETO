
<?php

// Impede que o ID da sessão seja aceito pela URL.
ini_set("session.use_only_cookies", "1");

// Ativa o modo rigoroso de sessões.
ini_set("session.use_strict_mode", "1");

// Impede a transmissão do ID da sessão pela URL.
ini_set("session.use_trans_sid", "0");

// Detecta se o site está usando HTTPS.
$https = (
    !empty($_SERVER["HTTPS"]) &&
    $_SERVER["HTTPS"] !== "off"
) || (
    isset($_SERVER["SERVER_PORT"]) &&
    (int) $_SERVER["SERVER_PORT"] === 443
);

// Configura o cookie da sessão.
session_set_cookie_params([
    "lifetime" => 0,
    "path" => "/",
    "domain" => "",
    "secure" => $https,
    "httponly" => true,
    "samesite" => "Lax"
]);

// Inicia a sessão somente se ainda não estiver ativa.
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

?>
