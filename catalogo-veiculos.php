
<?php
require_once __DIR__ . "/iniciar_sessao.php";
require_once "conexao.php";

if (!isset($_SESSION["usuario_id"])) {
    header("Location: entrar.php");
    exit;
}

$usuario_id = (int) $_SESSION["usuario_id"];

function h($valor) {
    return htmlspecialchars((string) $valor, ENT_QUOTES, "UTF-8");
}

if (empty($_SESSION["csrf_catalogo"])) {
    $_SESSION["csrf_catalogo"] = bin2hex(random_bytes(32));
}

/* ==========================================
   CATÁLOGO DE VEÍCULOS
========================================== */

$dados = <<<'CATALOGO'
Volkswagen|Gol|Hatch|2019
Volkswagen|Polo|Hatch|2024
Volkswagen|T-Cross|SUV|2024
Volkswagen|Virtus|Sedan|2023
Volkswagen|Saveiro|Picape|2022
Volkswagen|Jetta|Sedan|2023
Volkswagen|Taos|SUV|2024
Volkswagen|Tiguan|SUV|2022
Volkswagen|Amarok|Picape|2023
Fiat|Uno|Hatch|2018
Fiat|Mobi|Hatch|2024
Fiat|Argo|Hatch|2023
Fiat|Cronos|Sedan|2023
Fiat|Strada|Picape|2024
Fiat|Pulse|SUV|2024
Fiat|Fastback|SUV|2024
Fiat|Toro|Picape|2023
Fiat|500|Hatch|2015
Chevrolet|Onix|Hatch|2024
Chevrolet|Prisma|Sedan|2019
Chevrolet|Tracker|SUV|2024
Chevrolet|Spin|Minivan|2023
Chevrolet|Cruze|Sedan|2023
Chevrolet|Montana|Picape|2024
Chevrolet|S10|Picape|2023
Chevrolet|Equinox|SUV|2023
Chevrolet|Camaro|Esportivo|2020
Hyundai|HB20|Hatch|2024
Hyundai|Creta|SUV|2024
Hyundai|Tucson|SUV|2022
Hyundai|Azera|Sedan|2020
Toyota|Corolla|Sedan|2024
Toyota|Yaris|Hatch|2023
Toyota|Hilux|Picape|2024
Toyota|SW4|SUV|2023
Toyota|Yaris Sedan|Sedan|2023
Toyota|Corolla Cross|SUV|2024
Toyota|RAV4|SUV|2023
Honda|Civic|Sedan|2022
Honda|City|Sedan|2024
Honda|HR-V|SUV|2024
Honda|Accord|Sedan|2022
Honda|WR-V|SUV|2021
Honda|Civic Type R|Esportivo|2023
Renault|Kwid|Hatch|2024
Renault|Sandero|Hatch|2020
Renault|Duster|SUV|2023
Renault|Captur|SUV|2021
Renault|Logan|Sedan|2020
Renault|Oroch|Picape|2023
Jeep|Renegade|SUV|2024
Jeep|Compass|SUV|2024
Jeep|Commander|SUV|2024
Jeep|Wrangler|SUV|2023
Nissan|Kicks|SUV|2024
Nissan|Versa|Sedan|2024
Nissan|Sentra|Sedan|2023
Nissan|Frontier|Picape|2023
Ford|Ka|Hatch|2020
Ford|EcoSport|SUV|2020
Ford|Ranger|Picape|2024
Ford|Territory|SUV|2024
Ford|Mustang|Esportivo|2023
BMW|320i|Sedan|2023
BMW|X1|SUV|2024
BMW|X3|SUV|2023
BMW|118i|Hatch|2022
Mercedes-Benz|Classe A|Hatch|2023
Mercedes-Benz|Classe C|Sedan|2023
Mercedes-Benz|GLA|SUV|2024
Mercedes-Benz|GLC|SUV|2023
Audi|A3|Sedan|2023
Audi|A4|Sedan|2022
Audi|Q3|SUV|2024
Audi|Q5|SUV|2023
Kia|Sportage|SUV|2023
Kia|Cerato|Sedan|2021
Mitsubishi|L200 Triton|Picape|2023
Mitsubishi|Eclipse Cross|SUV|2023
Volvo|XC40|SUV|2024
Volvo|XC60|SUV|2023
Porsche|Macan|SUV|2023
Porsche|911|Esportivo|2022
BYD|Dolphin|Hatch|2024
BYD|Song Plus|SUV|2024
BYD|Yuan Plus|SUV|2024
GWM|Haval H6|SUV|2024
CATALOGO;

$veiculos = [];

foreach (explode("\n", trim($dados)) as $linha) {
    $partes = explode("|", trim($linha));

    if (count($partes) === 4) {
        $veiculos[] = [
            "marca" => $partes[0],
            "modelo" => $partes[0] . " " . $partes[1],
            "nome_imagem" => $partes[1],
            "categoria" => $partes[2],
            "ano" => $partes[3]
        ];
    }
}

$mensagem = "";
$erro = "";

/* ==========================================
   CADASTRO NA GARAGEM
========================================== */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["csrf_catalogo"], $token)) {

        $erro = "Sessão inválida. Atualize a página.";

    } else {

        $modelo = trim($_POST["modelo"] ?? "");
        $placa = strtoupper(trim($_POST["placa"] ?? ""));
        $cor = trim($_POST["cor"] ?? "");

        $modelo_valido = false;

        foreach ($veiculos as $veiculo) {
            $nome_com_ano = $veiculo["modelo"] . " (" . $veiculo["ano"] . ")";

            if ($modelo === $nome_com_ano) {
                $modelo_valido = true;
                break;
            }
        }

        if (!$modelo_valido) {

            $erro = "Veículo selecionado inválido.";

        } elseif (
            !preg_match('/^[A-Z]{3}[0-9][A-Z0-9][0-9]{2}$/', $placa) &&
            !preg_match('/^[A-Z]{3}-[0-9]{4}$/', $placa)
        ) {

            $erro = "Digite uma placa válida.";

        } elseif ($cor === "" || mb_strlen($cor) > 50) {

            $erro = "Informe uma cor válida.";

        } else {

            try {

                $consulta = $pdo->prepare(
                    "INSERT INTO veiculos (placa, modelo, cor, usuario_id)
                     VALUES (?, ?, ?, ?)"
                );

                $consulta->execute([
                    $placa,
                    $modelo,
                    $cor,
                    $usuario_id
                ]);

                $_SESSION["flash_catalogo"] =
                    "Veículo adicionado à sua garagem com sucesso!";

                header("Location: catalogo-veiculos.php");
                exit;

            } catch (PDOException $e) {

                if ($e->getCode() === "23000") {
                    $erro = "Essa placa já está cadastrada no sistema.";
                } else {
                    error_log($e->getMessage());
                    $erro = "Não foi possível cadastrar o veículo.";
                }
            }
        }
    }
}

if (isset($_SESSION["flash_catalogo"])) {
    $mensagem = $_SESSION["flash_catalogo"];
    unset($_SESSION["flash_catalogo"]);
}

/* ==========================================
   FILTROS
========================================== */

$busca = trim($_GET["busca"] ?? "");
$filtro_marca = trim($_GET["marca"] ?? "");
$filtro_categoria = trim($_GET["categoria"] ?? "");
$filtro_ano = trim($_GET["ano"] ?? "");

$marcas = array_unique(array_column($veiculos, "marca"));
sort($marcas);

$categorias = array_unique(array_column($veiculos, "categoria"));
sort($categorias);

$anos = array_unique(array_column($veiculos, "ano"));
rsort($anos);

$filtrados = array_filter($veiculos, function ($veiculo) use (
    $busca, $filtro_marca, $filtro_categoria, $filtro_ano
) {
    $texto = $veiculo["marca"] . " " . $veiculo["modelo"];

    if ($busca !== "" && stripos($texto, $busca) === false) {
        return false;
    }

    if ($filtro_marca !== "" && $veiculo["marca"] !== $filtro_marca) {
        return false;
    }

    if ($filtro_categoria !== "" && $veiculo["categoria"] !== $filtro_categoria) {
        return false;
    }

    if ($filtro_ano !== "" && $veiculo["ano"] !== $filtro_ano) {
        return false;
    }

    return true;
});
?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Catálogo de Veículos | Park Point</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --azul: #00AEEF;
            --azul-escuro: #087EAD;
            --fundo: #F4F7FB;
            --texto: #172033;
            --cinza: #667085;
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
            font-family: 'Poppins', sans-serif;
            background: var(--fundo);
            color: var(--texto);
        }

        .navbar {
            background: white;
            border-bottom: 1px solid var(--borda);
            padding: 17px 6%;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            color: var(--azul-escuro);
            font-size: 23px;
            font-weight: 700;
            text-decoration: none;
        }

        .voltar {
            color: var(--azul-escuro);
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
        }

        .container {
            width: 90%;
            max-width: 1250px;
            margin: 35px auto;
        }

        .cabecalho {
            margin-bottom: 25px;
        }

        .cabecalho h1 {
            font-size: 28px;
            margin-bottom: 7px;
        }

        .cabecalho p {
            color: var(--cinza);
            font-size: 14px;
        }

        .filtros {
            background: white;
            padding: 22px;
            border-radius: 13px;
            border: 1px solid var(--borda);
            display: grid;
            grid-template-columns: 2fr 1fr 1fr 1fr auto;
            gap: 12px;
            margin-bottom: 25px;
        }

        input, select {
            width: 100%;
            padding: 12px;
            border: 1px solid var(--borda);
            border-radius: 8px;
            font-family: inherit;
            font-size: 13px;
            background: white;
            color: var(--texto);
        }

        button {
            border: none;
            border-radius: 8px;
            padding: 12px 17px;
            background: var(--azul);
            color: white;
            font-family: inherit;
            font-weight: 600;
            cursor: pointer;
            transition: .2s;
        }

        button:hover {
            background: var(--azul-escuro);
        }

        .resultado {
            color: var(--cinza);
            font-size: 13px;
            margin-bottom: 15px;
        }

        .grade {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 22px;
        }

        .card {
            background: white;
            border: 1px solid var(--borda);
            border-radius: 14px;
            overflow: hidden;
            box-shadow: 0 3px 12px rgba(0,0,0,.035);
            transition: .25s;
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,.09);
        }

        .imagem-container {
            height: 205px;
            background: linear-gradient(135deg, #EAF7FC, #DCECF4);
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }

        .imagem-carro {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: none;
        }

        .placeholder {
            font-size: 65px;
        }

        .carregando {
            position: absolute;
            bottom: 10px;
            font-size: 10px;
            color: var(--cinza);
            background: rgba(255,255,255,.85);
            padding: 4px 8px;
            border-radius: 5px;
        }

        .credito {
            display: none;
            position: absolute;
            bottom: 5px;
            left: 7px;
            right: 7px;
            padding: 5px 7px;
            background: rgba(255,255,255,.92);
            border-radius: 5px;
            font-size: 10px;
            color: #475467;
            text-align: center;
        }

        .credito a {
            color: var(--azul-escuro);
        }

        .conteudo-card {
            padding: 19px;
        }

        .card h3 {
            font-size: 17px;
            margin-bottom: 12px;
        }

        .detalhes {
            display: flex;
            flex-wrap: wrap;
            gap: 7px;
            margin-bottom: 17px;
        }

        .detalhes span {
            background: #F1F5F9;
            color: #475467;
            padding: 5px 9px;
            border-radius: 20px;
            font-size: 11px;
        }

        details summary {
            list-style: none;
            cursor: pointer;
            background: var(--azul);
            color: white;
            text-align: center;
            border-radius: 8px;
            padding: 11px;
            font-size: 13px;
            font-weight: 600;
        }

        details summary::-webkit-details-marker {
            display: none;
        }

        .form-adicionar {
            margin-top: 15px;
            display: grid;
            gap: 10px;
        }

        .form-adicionar label {
            display: block;
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .mensagem {
            padding: 13px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 13px;
        }

        .sucesso {
            background: #DCFCE7;
            color: var(--verde);
        }

        .erro {
            background: #FEE2E2;
            color: var(--vermelho);
        }

        .garagem {
            display: inline-block;
            margin-top: 12px;
            color: var(--azul-escuro);
            font-weight: 600;
            text-decoration: none;
        }

        .vazio {
            background: white;
            padding: 35px;
            border-radius: 12px;
            text-align: center;
            color: var(--cinza);
            grid-column: 1 / -1;
        }

        @media (max-width: 950px) {
            .filtros {
                grid-template-columns: repeat(2, 1fr);
            }

            .grade {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 600px) {
            .container {
                width: 92%;
            }

            .filtros, .grade {
                grid-template-columns: 1fr;
            }

            .navbar {
                padding: 15px 4%;
            }

            .cabecalho h1 {
                font-size: 22px;
            }
        }
    </style>
</head>

<body>

<nav class="navbar">
    <a href="index.php" class="logo">PARK POINT</a>
    <a href="meus-veiculos.php" class="voltar">Minha garagem</a>
</nav>

<main class="container">

    <div class="cabecalho">
        <h1>Catálogo de veículos</h1>
        <p>Encontre seu veículo e adicione-o à sua garagem.</p>
    </div>

    <?php if ($mensagem !== ""): ?>
        <div class="mensagem sucesso">
            <?= h($mensagem) ?>
            <br>
            <a class="garagem" href="meus-veiculos.php">Ver minha garagem</a>
        </div>
    <?php endif; ?>

    <?php if ($erro !== ""): ?>
        <div class="mensagem erro"><?= h($erro) ?></div>
    <?php endif; ?>

    <form method="GET" class="filtros">

        <input
            type="text"
            name="busca"
            placeholder="Pesquisar veículo ou marca..."
            value="<?= h($busca) ?>"
        >

        <select name="marca">
            <option value="">Todas as marcas</option>
            <?php foreach ($marcas as $marca): ?>
                <option value="<?= h($marca) ?>" <?= $filtro_marca === $marca ? "selected" : "" ?>>
                    <?= h($marca) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <select name="categoria">
            <option value="">Todas as categorias</option>
            <?php foreach ($categorias as $categoria): ?>
                <option value="<?= h($categoria) ?>" <?= $filtro_categoria === $categoria ? "selected" : "" ?>>
                    <?= h($categoria) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <select name="ano">
            <option value="">Todos os anos</option>
            <?php foreach ($anos as $ano): ?>
                <option value="<?= h($ano) ?>" <?= $filtro_ano === $ano ? "selected" : "" ?>>
                    <?= h($ano) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button type="submit">Filtrar</button>

    </form>

    <p class="resultado">
        <?= count($filtrados) ?> veículo(s) encontrado(s)
    </p>

    <section class="grade">

        <?php if (count($filtrados) === 0): ?>

            <div class="vazio">
                <h3>Nenhum veículo encontrado</h3>
                <p>Tente alterar os filtros da pesquisa.</p>
            </div>

        <?php else: ?>

            <?php foreach ($filtrados as $veiculo): ?>

                <?php
                    $nome_com_ano = $veiculo["modelo"] . " (" . $veiculo["ano"] . ")";
                ?>

                <article class="card">

                    <div
                        class="imagem-container"
                        data-marca="<?= h($veiculo["marca"]) ?>"
                        data-modelo="<?= h($veiculo["nome_imagem"]) ?>"
                    >

                        <span class="placeholder">🚘</span>

                        <span class="carregando">Buscando fotografia...</span>

                        <img
                            class="imagem-carro"
                            alt="<?= h($veiculo["modelo"]) ?>"
                            loading="lazy"
                        >

                        <small class="credito"></small>

                    </div>

                    <div class="conteudo-card">

                        <h3><?= h($veiculo["modelo"]) ?></h3>

                        <div class="detalhes">
                            <span><?= h($veiculo["marca"]) ?></span>
                            <span><?= h($veiculo["categoria"]) ?></span>
                            <span><?= h($veiculo["ano"]) ?></span>
                        </div>

                        <details>
                            <summary>Adicionar à minha garagem</summary>

                            <form method="POST" class="form-adicionar">

                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= h($_SESSION["csrf_catalogo"]) ?>"
                                >

                                <input
                                    type="hidden"
                                    name="modelo"
                                    value="<?= h($nome_com_ano) ?>"
                                >

                                <div>
                                    <label>Placa do veículo</label>
                                    <input
                                        type="text"
                                        name="placa"
                                        placeholder="ABC1D23"
                                        maxlength="8"
                                        required
                                    >
                                </div>

                                <div>
                                    <label>Cor do veículo</label>
                                    <input
                                        type="text"
                                        name="cor"
                                        placeholder="Ex.: Preto"
                                        maxlength="50"
                                        required
                                    >
                                </div>

                                <button type="submit">Confirmar cadastro</button>

                            </form>
                        </details>

                    </div>
                </article>

            <?php endforeach; ?>

        <?php endif; ?>

    </section>

</main>

<script>
document.addEventListener("DOMContentLoaded", function () {

    const cards = document.querySelectorAll(".imagem-container");

    async function carregarImagem(container) {

        if (container.dataset.carregada === "1") {
            return;
        }

        container.dataset.carregada = "1";

        const marca = container.dataset.marca;
        const modelo = container.dataset.modelo;

        const imagem = container.querySelector(".imagem-carro");
        const placeholder = container.querySelector(".placeholder");
        const carregando = container.querySelector(".carregando");
        const credito = container.querySelector(".credito");

        try {

            const pesquisa = marca + " " + modelo + " automobile";

            const parametros = new URLSearchParams({
                action: "query",
                generator: "search",
                gsrsearch: pesquisa,
                gsrnamespace: "6",
                gsrlimit: "1",
                prop: "imageinfo",
                iiprop: "url",
                iiurlwidth: "800",
                format: "json",
                origin: "*"
            });

            const resposta = await fetch(
                "https://commons.wikimedia.org/w/api.php?" + parametros.toString()
            );

            if (!resposta.ok) {
                throw new Error("Falha na consulta de imagens.");
            }

            const dados = await resposta.json();

            const paginas = dados.query && dados.query.pages
                ? Object.values(dados.query.pages)
                : [];

            if (!paginas.length || !paginas[0].imageinfo) {
                carregando.textContent = "Fotografia indisponível";
                return;
            }

            const arquivo = paginas[0];
            const informacao = arquivo.imageinfo[0];

            const urlImagem = informacao.thumburl || informacao.url;

            if (!urlImagem) {
                carregando.textContent = "Fotografia indisponível";
                return;
            }

            imagem.onload = function () {
                imagem.style.display = "block";
                placeholder.style.display = "none";
                carregando.style.display = "none";

                credito.innerHTML = "";

                const link = document.createElement("a");
                link.href = informacao.descriptionurl;
                link.target = "_blank";
                link.rel = "noopener noreferrer";
                link.textContent = "Ver origem e licença";

                credito.appendChild(link);
                credito.style.display = "block";
            };

            imagem.onerror = function () {
                carregando.textContent = "Fotografia indisponível";
                imagem.style.display = "none";
                placeholder.style.display = "flex";
            };

            imagem.src = urlImagem;

        } catch (erro) {

            console.warn("Erro ao buscar imagem:", marca, modelo);
            carregando.textContent = "Não foi possível carregar a foto";

        }
    }

    if ("IntersectionObserver" in window) {

        const observador = new IntersectionObserver(function (entradas) {

            entradas.forEach(function (entrada) {

                if (entrada.isIntersecting) {
                    carregarImagem(entrada.target);
                    observador.unobserve(entrada.target);
                }

            });

        }, {
            rootMargin: "300px"
        });

        cards.forEach(function (card) {
            observador.observe(card);
        });

    } else {

        cards.forEach(function (card) {
            carregarImagem(card);
        });

    }

});
</script>

</body>
</html>
