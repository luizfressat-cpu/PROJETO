
<?php

// Configurações do banco de dados.
$host = "localhost";
$dbname = "estacionamento_novo";
$user = "root";
$pass = "";

try {

    // Cria a conexão PDO.
    $pdo = new PDO(
        "mysql:host={$host};dbname={$dbname};charset=utf8mb4",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_STRINGIFY_FETCHES => false,
            PDO::ATTR_TIMEOUT => 5
        ]
    );

} catch (PDOException $e) {

    // Registra os detalhes técnicos somente no log do servidor.
    error_log(
        "Erro de conexão com o banco de dados Park Point: "
        . $e->getMessage()
    );

    // Impede que detalhes internos sejam exibidos ao usuário.
    http_response_code(500);

    // Mensagem amigável.
    die("
        <!DOCTYPE html>
        <html lang='pt-BR'>
        <head>
            <meta charset='UTF-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            <title>Erro de conexão | Park Point</title>

            <link rel='preconnect' href='https://fonts.googleapis.com'>
            <link rel='preconnect' href='https://fonts.gstatic.com' crossorigin>
            <link href='https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap' rel='stylesheet'>

            <style>
                * {
                    box-sizing: border-box;
                    margin: 0;
                    padding: 0;
                }

                body {
                    min-height: 100vh;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    padding: 20px;
                    font-family: 'Poppins', sans-serif;
                    background: #F4F7FB;
                    color: #172033;
                }

                .box {
                    width: 100%;
                    max-width: 500px;
                    padding: 40px 30px;
                    border: 1px solid #E2E8F0;
                    border-radius: 18px;
                    background: #FFFFFF;
                    text-align: center;
                    box-shadow: 0 8px 30px rgba(16, 24, 39, .06);
                }

                .icone {
                    width: 68px;
                    height: 68px;
                    margin: 0 auto 22px;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    border-radius: 50%;
                    background: #FEF2F2;
                    color: #B91C1C;
                    font-size: 30px;
                    font-weight: 700;
                }

                .logo {
                    margin-bottom: 25px;
                    font-size: 25px;
                    font-weight: 800;
                    color: #172033;
                    letter-spacing: .5px;
                }

                .logo span {
                    color: #00AEEF;
                }

                h1 {
                    margin-bottom: 12px;
                    font-size: 23px;
                    font-weight: 700;
                }

                p {
                    color: #667085;
                    font-size: 14px;
                    line-height: 1.8;
                }

                .aviso {
                    margin-top: 22px;
                    padding: 14px;
                    border-radius: 10px;
                    background: #FEF2F2;
                    color: #991B1B;
                    font-size: 12px;
                    line-height: 1.7;
                }
            </style>
        </head>

        <body>

            <main class='box'>

                <div class='logo'>
                    <span>P</span>ARK POINT
                </div>

                <div class='icone'>!</div>

                <h1>Erro de conexão</h1>

                <p>
                    Não foi possível conectar o Park Point ao banco de dados.
                    Verifique se o MySQL está iniciado e tente novamente.
                </p>

                <div class='aviso'>
                    Se o problema persistir, entre em contato com o administrador do sistema.
                </div>

            </main>

        </body>
        </html>
    ");

}

?>
