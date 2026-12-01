<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Impede o acesso direto por quem não fez login.
if (empty($_SESSION['nome'])) {
    header('Location: pagina_inicial.php');
    exit;
}

$nomeUsuario = $_SESSION['nome'];
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8">
<title>Painel - Instituto Federal</title>
<style>
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
        font-family: 'Segoe UI', Arial, sans-serif;
    }

    body {
        display: flex;
        min-height: 100vh;
        background-color: #ffffff;
    }

    /* ===== SIDEBAR ===== */
    .sidebar {
        width: 360px;
        background-color: #1a0fb8;
        padding: 25px 20px;
        flex-shrink: 0;
    }

    .sidebar h2 {
        color: #ffffff;
        font-size: 18px;
        margin-bottom: 20px;
    }

    .menu-btn {
        display: flex;
        align-items: flex-start;
        width: 90%;
        min-height: 100px;
        background-color: #2f24c4;
        color: #ffffff;
        border: none;
        border-radius: 6px;
        padding: 18px;
        margin-bottom: 18px;
        font-size: 16px;
        font-weight: bold;
        text-align: left;
        text-decoration: none;
        cursor: pointer;
        transition: background-color 0.2s ease;
    }

    .menu-btn:hover {
        background-color: #3d30e0;
    }

    /* ===== CONTEÚDO PRINCIPAL ===== */
    .conteudo {
        flex-grow: 1;
        display: flex;
        flex-direction: column;
        align-items: center;
        padding: 40px 20px;
    }

    .logo-box {
        background-color: #1c69c4;
        color: #ffffff;
        text-align: center;
        padding: 25px 240px;
        margin-top: 20px;
        margin-bottom: 60px;
    }

    .logo-box img {
        max-width: 120px;
        margin-bottom: 10px;
    }

    .logo-box .nome-instituto {
        font-size: 22px;
        font-weight: bold;
        letter-spacing: 1px;
        line-height: 1.2;
    }

    .boas-vindas h1 {
        font-size: 42px;
        font-weight: 400;
        color: #1a1a1a;
        text-align: center;
        margin-bottom: 10px;
    }

    .boas-vindas h2 {
        font-size: 32px;
        font-weight: 400;
        color: #1a1a1a;
        text-align: center;
    }
</style>
</head>
<body>

    <div class="sidebar">
        <h2>O que você fará?:</h2>

        <a href="formulario.php" class="menu-btn">Inserir dados</a>

        <a href="materias.php" class="menu-btn">Cadastrar matéria</a>

        <a href="visualizar_geral.php" class="menu-btn">Visualização geral</a>

        <a href="buscar.php" class="menu-btn">Visualizar específico</a>

        <a href="logout.php" class="menu-btn" style="background-color:#b91c1c;">Sair</a>

    </div>

    <div class="conteudo">

        <div class="logo-box">
  
            <img src="if.png" alt="Instituto Federal">
            <div class="nome-instituto">INSTITUTO<br>FEDERAL</div>
        </div>

        <div class="boas-vindas">
            <h1>Bem vindo(a) <?php echo htmlspecialchars($nomeUsuario); ?></h1>
            <h2>O que faremos hoje?</h2>
        </div>

    </div>

</body>
</html>