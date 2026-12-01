<?php
$titulo_pagina = 'Início';
?>
<!DOCTYPE html>
<html lang="pt-br">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?= htmlspecialchars($titulo_pagina, ENT_QUOTES, 'UTF-8') ?></title>
        <link rel="stylesheet" href="stylepaginicial.css">
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    </head>
    <body>
        <div class="page-wrapper">
            <div class="main-card">
                <header class="header-section">
                    <h1>Bem-vindo à Página Inicial</h1>
                    <h2>Sistema de desempenho</h2>
                </header>

                <div class="container form-area">
                    <form action="login.php" method="post" class="form-box" autocomplete="on">
                        <div class="mb-3">
                            <label for="nome">Nome:</label>
                            <input type="text" id="nome" name="nome" placeholder="Digite seu nome" autocomplete="username" required>
                        </div>

                        <div class="mb-3">
                            <label for="ID">ID:</label>
                            <input type="text" id="ID" name="cargo_id" placeholder="Digite seu ID" autocomplete="username" required>
                        </div>

                        <div class="mb-3">
                            <label for="senha">Senha:</label>
                            <input type="password" id="senha" name="senha" placeholder="Digite a senha" autocomplete="current-password" required>
                        </div>

                        <button type="submit" class="menu-btn">Enviar</button>
                    </form>
                </div>
            </div>
        </div>
    </body>
</html>
