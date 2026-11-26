
<?php
require_once __DIR__ . "/iniciar_sessao.php";

if (empty($_SESSION["contato_token"])) {
    $_SESSION["contato_token"] = bin2hex(random_bytes(32));
}
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Park Point | Estacionamento inteligente</title>

    <link rel="stylesheet" href="style.css">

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
        }

        body {
            font-family: "Poppins", sans-serif;
            background: var(--fundo);
            color: var(--texto);
        }

        a {
            text-decoration: none;
        }

        /* HERO */

        .hero {
            max-width: 1200px;
            margin: auto;
            padding: 90px 30px;
            display: grid;
            grid-template-columns: 1.1fr 0.9fr;
            align-items: center;
            gap: 60px;
        }

        .hero-tag {
            display: inline-block;
            background: #E5F7FF;
            color: var(--azul-escuro);
            padding: 9px 16px;
            border-radius: 30px;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 22px;
        }

        .hero h1 {
            font-size: clamp(36px, 4.5vw, 55px);
            line-height: 1.15;
            font-weight: 800;
            margin-bottom: 22px;
            letter-spacing: -1.5px;
        }

        .hero h1 span {
            color: var(--azul);
        }

        .hero p {
            color: var(--cinza);
            font-size: 15px;
            line-height: 1.8;
            margin-bottom: 32px;
            max-width: 520px;
        }

        .hero-buttons {
            display: flex;
            gap: 14px;
            flex-wrap: wrap;
        }

        .hero-buttons a {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 14px 23px;
            border-radius: 12px;
            font-size: 14px;
            font-weight: 600;
            transition: 0.2s;
        }

        .hero-buttons .btn-primary {
            background: var(--azul);
            color: white;
            box-shadow: 0 8px 20px rgba(0, 174, 239, 0.2);
        }

        .hero-buttons .btn-primary:hover {
            background: var(--azul-escuro);
            transform: translateY(-2px);
        }

        .btn-secondary {
            background: white;
            color: var(--texto);
            border: 1px solid var(--borda);
        }

        .btn-secondary:hover {
            border-color: var(--azul);
            color: var(--azul-escuro);
        }

        /* ILUSTRAÇÃO */

        .hero-visual {
            display: flex;
            justify-content: center;
        }

        .parking-card {
            width: 100%;
            max-width: 460px;
            padding: 28px;
            background: white;
            border: 1px solid var(--borda);
            border-radius: 25px;
            box-shadow: 0 25px 60px rgba(23, 32, 51, 0.08);
        }

        .parking-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin-bottom: 28px;
        }

        .parking-top strong {
            font-size: 16px;
        }

        .available {
            background: #DCFCE7;
            color: var(--verde);
            padding: 8px 12px;
            border-radius: 30px;
            font-size: 10px;
            font-weight: 700;
            white-space: nowrap;
        }

        .parking-spaces {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 16px;
        }

        .space {
            height: 115px;
            border: 2px dashed #D6DEEB;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            color: #8A94A6;
            font-weight: 600;
            background: #FAFCFF;
        }

        .space.occupied {
            border-style: solid;
            border-color: #B9E8F8;
            background: #F0FAFF;
        }

        .space .car {
            font-size: 35px;
        }

        .parking-footer {
            margin-top: 22px;
            padding-top: 18px;
            border-top: 1px solid var(--borda);
            display: flex;
            justify-content: space-between;
            color: var(--cinza);
            font-size: 12px;
        }

        /* SEÇÕES */

        .home-section {
            max-width: 1200px;
            margin: auto;
            padding: 75px 30px;
        }

        .home-section-title {
            text-align: center;
            margin-bottom: 45px;
        }

        .home-section-title h2 {
            font-size: 30px;
            font-weight: 700;
            margin-bottom: 12px;
        }

        .home-section-title p {
            color: var(--cinza);
            font-size: 14px;
            line-height: 1.7;
        }

        .home-cards {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 25px;
        }

        .home-card {
            background: white;
            padding: 32px 26px;
            border-radius: 20px;
            border: 1px solid var(--borda);
            box-shadow: 0 8px 25px rgba(23, 32, 51, 0.035);
            text-align: center;
            transition: 0.2s;
        }

        .home-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(23, 32, 51, 0.07);
        }

        .home-card-icon {
            width: 60px;
            height: 60px;
            background: #E5F7FF;
            color: var(--azul-escuro);
            border-radius: 17px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 27px;
            margin: 0 auto 22px;
        }

        .home-card h3 {
            font-size: 17px;
            margin-bottom: 12px;
        }

        .home-card p {
            color: var(--cinza);
            font-size: 13px;
            line-height: 1.8;
        }

        /* CONTATO */

        .contact-form-box {
            max-width: 720px;
            margin: auto;
            background: white;
            padding: 38px;
            border-radius: 22px;
            border: 1px solid var(--borda);
            box-shadow: 0 10px 30px rgba(23, 32, 51, 0.04);
        }

        .contact-form-box label {
            display: block;
            margin-bottom: 8px;
            font-size: 13px;
            font-weight: 600;
            color: var(--texto);
        }

        .contact-form-box input,
        .contact-form-box textarea {
            width: 100%;
            padding: 13px 15px;
            margin-bottom: 20px;
            border: 1px solid #D9E0EB;
            border-radius: 10px;
            outline: none;
            font-family: inherit;
            font-size: 13px;
            background: #FFFFFF;
            transition: 0.2s;
        }

        .contact-form-box input:focus,
        .contact-form-box textarea:focus {
            border-color: var(--azul);
            box-shadow: 0 0 0 3px rgba(0, 174, 239, 0.12);
        }

        .contact-form-box textarea {
            min-height: 145px;
            resize: vertical;
        }

        .contact-form-box button {
            width: 100%;
            padding: 14px;
            border: none;
            border-radius: 11px;
            background: var(--azul);
            color: white;
            font-family: inherit;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s;
        }

        .contact-form-box button:hover {
            background: var(--azul-escuro);
        }

        .contact-form-box button:disabled {
            opacity: 0.7;
            cursor: not-allowed;
        }

        /* RODAPÉ */

        footer {
            background: white;
            border-top: 1px solid var(--borda);
            padding: 28px 20px;
            text-align: center;
        }

        footer p {
            color: var(--cinza);
            font-size: 12px;
        }

        /* CENTRAL DE AJUDA */

        .ajuda-botao {
            position: fixed;
            right: 25px;
            bottom: 25px;
            width: 62px;
            height: 62px;
            border: none;
            border-radius: 50%;
            background: var(--azul);
            color: white;
            font-size: 27px;
            cursor: pointer;
            box-shadow: 0 5px 20px rgba(0, 174, 239, .35);
            z-index: 1000;
            transition: .2s;
        }

        .ajuda-botao:hover {
            background: var(--azul-escuro);
            transform: scale(1.06);
        }

        .ajuda-painel {
            position: fixed;
            right: 25px;
            bottom: 100px;
            width: 350px;
            max-width: calc(100vw - 30px);
            max-height: 500px;
            background: white;
            border: 1px solid var(--borda);
            border-radius: 18px;
            box-shadow: 0 12px 40px rgba(23, 32, 51, .18);
            z-index: 999;
            display: none;
            flex-direction: column;
            overflow: hidden;
        }

        .ajuda-painel.aberto {
            display: flex;
        }

        .ajuda-cabecalho {
            background: var(--azul);
            color: white;
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .ajuda-cabecalho h3 {
            font-size: 16px;
            font-weight: 600;
        }

        .ajuda-cabecalho p {
            font-size: 11px;
            opacity: .9;
            margin-top: 4px;
        }

        .ajuda-fechar {
            border: none;
            background: transparent;
            color: white;
            font-size: 25px;
            cursor: pointer;
        }

        .ajuda-conteudo {
            padding: 18px;
            overflow-y: auto;
        }

        .ajuda-introducao {
            font-size: 12px;
            color: var(--cinza);
            margin-bottom: 15px;
        }

        .pergunta {
            width: 100%;
            text-align: left;
            padding: 13px;
            margin-bottom: 9px;
            border: 1px solid var(--borda);
            border-radius: 10px;
            background: #FFFFFF;
            color: var(--texto);
            font-family: inherit;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            transition: .2s;
        }

        .pergunta:hover,
        .pergunta.ativa {
            background: #EAF8FF;
            border-color: var(--azul);
            color: var(--azul-escuro);
        }

        .resposta {
            display: none;
            padding: 5px 12px 15px;
            color: var(--cinza);
            font-size: 12px;
            line-height: 1.7;
        }

        .resposta.visivel {
            display: block;
        }

        .ajuda-contato {
            margin-top: 10px;
            padding: 14px;
            background: #F4F7FB;
            border-radius: 10px;
            font-size: 11px;
            color: var(--cinza);
            text-align: center;
            line-height: 1.6;
        }

        .ajuda-contato a {
            color: var(--azul-escuro);
            font-weight: 600;
        }

        /* RESPONSIVO */

        @media (max-width: 900px) {
            .hero {
                grid-template-columns: 1fr;
                gap: 45px;
                padding-top: 60px;
                padding-bottom: 60px;
            }

            .hero-visual {
                width: 100%;
            }

            .home-cards {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 600px) {
            .hero {
                padding: 45px 20px;
            }

            .hero h1 {
                font-size: 36px;
            }

            .hero p {
                font-size: 14px;
            }

            .hero-buttons {
                flex-direction: column;
            }

            .hero-buttons a {
                width: 100%;
            }

            .parking-card {
                padding: 20px;
            }

            .parking-top {
                align-items: flex-start;
                flex-direction: column;
            }

            .space {
                height: 95px;
            }

            .home-section {
                padding: 55px 20px;
            }

            .home-section-title h2 {
                font-size: 25px;
            }

            .home-cards {
                grid-template-columns: 1fr;
            }

            .contact-form-box {
                padding: 25px 20px;
            }

            .ajuda-botao {
                right: 16px;
                bottom: 16px;
                width: 56px;
                height: 56px;
            }

            .ajuda-painel {
                right: 15px;
                bottom: 85px;
                max-height: 70vh;
            }
        }
    </style>
</head>

<body>

    <!-- NAVBAR -->
    <header class="navbar">
        <div class="navbar-content">

            <a href="index.php" class="logo">
                <div class="logo-icon" title="logo parkpoint">P</div>
                Park <span>Point</span>
            </a>

            <nav class="nav-menu">
                <a href="index.php">Início</a>
                <a href="#sobre">Sobre</a>
                <a href="#como-funciona">Como funciona</a>
                <a href="#contato">Contato</a>

                <a href="entrar.php" class="btn-login">
                    Entrar
                </a>
            </nav>

        </div>
    </header>

    <!-- HERO -->
    <section class="hero">

        <div>
            <span class="hero-tag">
                🚗 Estacionamento inteligente
            </span>

            <h1>
                Encontre sua vaga.
                <span>Em tempo real.</span>
            </h1>

            <p>
                O Park Point facilita sua busca por estacionamento,
                permitindo visualizar vagas disponíveis e realizar
                reservas de forma rápida e prática.
            </p>

            <div class="hero-buttons">
                <a href="entrar.php" class="btn-primary">
                    Encontrar minha vaga
                </a>

                <a href="cadastro.php" class="btn-secondary">
                    Criar minha conta
                </a>
            </div>
        </div>

        <div class="hero-visual">
            <div class="parking-card">

                <div class="parking-top">
                    <strong>Estacionamento</strong>

                    <span class="available">
                        ● VAGAS DISPONÍVEIS
                    </span>
                </div>

                <div class="parking-spaces">
                    <div class="space">
                        <span>A1</span>
                    </div>

                    <div class="space occupied">
                        <span class="car">🚗</span>
                    </div>

                    <div class="space">
                        <span>B1</span>
                    </div>

                    <div class="space occupied">
                        <span class="car">🚙</span>
                    </div>
                </div>

                <div class="parking-footer">
                    <span>Park Point</span>
                    <span>Visualização ilustrativa</span>
                </div>

            </div>
        </div>

    </section>

    <!-- SOBRE -->
    <section class="home-section" id="sobre">

        <div class="home-section-title">
            <h2>Sobre o Park Point</h2>

            <p>
                Uma maneira simples de encontrar e reservar sua vaga.
            </p>
        </div>

        <div class="home-cards">

            <div class="home-card">
                <div class="home-card-icon">🅿️</div>
                <h3>Vagas em tempo real</h3>
                <p>
                    Consulte quais vagas estão livres ou ocupadas
                    antes de chegar ao estacionamento.
                </p>
            </div>

            <div class="home-card">
                <div class="home-card-icon">📅</div>
                <h3>Reserva fácil</h3>
                <p>
                    Escolha uma vaga e reserve utilizando um dos
                    veículos cadastrados na sua conta.
                </p>
            </div>

            <div class="home-card">
                <div class="home-card-icon">🔒</div>
                <h3>Tudo organizado</h3>
                <p>
                    Tenha acesso às suas reservas e ao histórico
                    sempre que precisar.
                </p>
            </div>

        </div>

    </section>

    <!-- COMO FUNCIONA -->
    <section class="home-section" id="como-funciona">

        <div class="home-section-title">
            <h2>Como funciona?</h2>
            <p>Reserve sua vaga em poucos passos.</p>
        </div>

        <div class="home-cards">

            <div class="home-card">
                <div class="home-card-icon">1️⃣</div>
                <h3>Crie sua conta</h3>
                <p>Faça seu cadastro gratuitamente no Park Point.</p>
            </div>

            <div class="home-card">
                <div class="home-card-icon">2️⃣</div>
                <h3>Cadastre seu veículo</h3>
                <p>Informe a placa, modelo e cor do seu veículo.</p>
            </div>

            <div class="home-card">
                <div class="home-card-icon">3️⃣</div>
                <h3>Reserve sua vaga</h3>
                <p>Escolha uma vaga livre e confirme sua reserva.</p>
            </div>

        </div>

    </section>

    <!-- CONTATO -->
    <section class="home-section" id="contato">

        <div class="home-section-title">
            <h2>Entre em contato conosco</h2>

            <p>
                Tem alguma dúvida ou precisa de ajuda?
                Fale com a equipe do Park Point.
            </p>
        </div>

        <div class="contact-form-box">

            <form action="enviar-contato.php" method="POST">

                <input
                    type="hidden"
                    name="contato_token"
                    value="<?= htmlspecialchars($_SESSION['contato_token'], ENT_QUOTES, 'UTF-8') ?>"
                >

                <label for="nome">Nome</label>
                <input
                    type="text"
                    id="nome"
                    name="nome"
                    placeholder="Digite seu nome"
                    required
                >

                <label for="email">E-mail</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    placeholder="Digite seu e-mail"
                    required
                >

                <label for="assunto">Assunto</label>
                <input
                    type="text"
                    id="assunto"
                    name="assunto"
                    placeholder="Qual é o assunto?"
                    required
                >

                <label for="mensagem">Mensagem</label>
                <textarea
                    id="mensagem"
                    name="mensagem"
                    placeholder="Digite sua mensagem..."
                    required
                ></textarea>

                <button type="submit">
                    Enviar mensagem
                </button>

            </form>

        </div>

    </section>

    <!-- CENTRAL DE AJUDA -->
    <div class="ajuda-painel" id="ajudaPainel">

        <div class="ajuda-cabecalho">
            <div>
                <h3>Central de ajuda</h3>
                <p>Estamos aqui para ajudar!</p>
            </div>

            <button
                type="button"
                class="ajuda-fechar"
                id="fecharAjuda"
                aria-label="Fechar ajuda"
            >
                ×
            </button>
        </div>

        <div class="ajuda-conteudo">

            <p class="ajuda-introducao">
                Selecione uma dúvida para visualizar a resposta:
            </p>

            <button type="button" class="pergunta">
                Como faço para criar uma conta?
                <span>＋</span>
            </button>

            <div class="resposta">
                Clique em "Criar minha conta" na página inicial.
                Preencha seus dados, informe seu e-mail e crie uma senha.
                Depois, finalize o cadastro.
            </div>

            <button type="button" class="pergunta">
                Como cadastro meu veículo?
                <span>＋</span>
            </button>

            <div class="resposta">
                Entre na sua conta e acesse a área de veículos.
                Escolha a opção de cadastrar veículo e informe
                a placa, o modelo e a cor.
            </div>

            <button type="button" class="pergunta">
                Como faço uma reserva?
                <span>＋</span>
            </button>

            <div class="resposta">
                Acesse sua conta, consulte as vagas disponíveis,
                escolha uma vaga livre, selecione seu veículo
                cadastrado e confirme a reserva.
            </div>

            <button type="button" class="pergunta">
                Como cancelo uma reserva?
                <span>＋</span>
            </button>

            <div class="resposta">
                Entre na sua conta, acesse "Minhas reservas",
                localize a reserva desejada e utilize a opção
                de cancelamento, quando disponível.
            </div>

            <button type="button" class="pergunta">
                Onde vejo minhas reservas?
                <span>＋</span>
            </button>

            <div class="resposta">
                Faça login no Park Point e acesse a opção
                "Minhas reservas" no painel da sua conta.
                Lá você poderá consultar suas reservas.
            </div>

            <div class="ajuda-contato">
                Não encontrou sua resposta?
                <br>
                <a href="#contato" id="linkContatoAjuda">
                    Entre em contato conosco
                </a>
            </div>

        </div>

    </div>

    <!-- BOTÃO FLUTUANTE -->
    <button
        type="button"
        class="ajuda-botao"
        id="abrirAjuda"
        aria-label="Abrir central de ajuda"
        aria-expanded="false"
    >
        ?
    </button>

    <!-- RODAPÉ -->
    <footer>
        <p>
            © 2026 Park Point — Sistema de Estacionamento
        </p>
    </footer>

    <!-- JAVASCRIPT -->
    <script>
        document.addEventListener("DOMContentLoaded", function () {

            // Proteção contra cliques duplicados no contato.
            const formulario = document.querySelector(
                'form[action="enviar-contato.php"]'
            );

            if (formulario) {
                formulario.addEventListener("submit", function (event) {

                    if (formulario.dataset.enviando === "true") {
                        event.preventDefault();
                        return;
                    }

                    formulario.dataset.enviando = "true";

                    const botao = formulario.querySelector(
                        'button[type="submit"]'
                    );

                    if (botao) {
                        botao.disabled = true;
                        botao.textContent = "Enviando...";
                    }
                });
            }

            // Central de ajuda.
            const botaoAbrir = document.getElementById("abrirAjuda");
            const painel = document.getElementById("ajudaPainel");
            const botaoFechar = document.getElementById("fecharAjuda");

            function fecharPainel() {
                painel.classList.remove("aberto");
                botaoAbrir.setAttribute("aria-expanded", "false");
            }

            botaoAbrir.addEventListener("click", function () {
                const aberto = painel.classList.toggle("aberto");

                botaoAbrir.setAttribute(
                    "aria-expanded",
                    aberto ? "true" : "false"
                );
            });

            botaoFechar.addEventListener("click", fecharPainel);

            // Abre e fecha as respostas.
            const perguntas = document.querySelectorAll(".pergunta");

            perguntas.forEach(function (pergunta) {

                pergunta.addEventListener("click", function () {

                    const resposta = pergunta.nextElementSibling;
                    const estavaAberta = resposta.classList.contains("visivel");

                    document.querySelectorAll(".resposta").forEach(function (item) {
                        item.classList.remove("visivel");
                    });

                    document.querySelectorAll(".pergunta").forEach(function (item) {
                        item.classList.remove("ativa");
                        item.querySelector("span").textContent = "＋";
                    });

                    if (!estavaAberta) {
                        resposta.classList.add("visivel");
                        pergunta.classList.add("ativa");
                        pergunta.querySelector("span").textContent = "−";
                    }
                });

            });

            // Fecha a ajuda e leva o usuário ao formulário de contato.
            document.getElementById("linkContatoAjuda").addEventListener(
                "click",
                fecharPainel
            );

            // Fecha com a tecla ESC.
            document.addEventListener("keydown", function (event) {
                if (event.key === "Escape") {
                    fecharPainel();
                }
            });

        });
    </script>

</body>
</html>
