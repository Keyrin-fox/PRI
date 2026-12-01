<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


$nome        = $_POST['nome'] ?? null;
$senha       = $_POST['senha'] ?? null;
$idInformado = $_POST['cargo_id'] ?? $_POST['id'] ?? $_POST['ID'] ?? null;

$erro           = null;
$detalheDebug   = null;
$debugMode      = false;
$codigoResposta = 401;

// Lê apenas a opção de depuração do config.ini (sem conectar ao banco ainda).
$confDebug = @parse_ini_file(__DIR__ . '/config.ini');
if (is_array($confDebug) && isset($confDebug['debug']) && $confDebug['debug'] === 'true') {
    $debugMode = true;
}

// Texto usado no diagnóstico para mostrar o que realmente chegou ao login.php.
$resumoCampos = sprintf(
    'nome: %s | ID: %s | senha: %s',
    is_string($nome) && trim($nome) !== '' ? 'recebido' : 'ausente',
    is_string($idInformado) && trim($idInformado) !== '' ? 'recebido' : 'ausente',
    is_string($senha) && $senha !== '' ? 'recebido' : 'ausente'
);

// ---------------------------------------------------------------------
// 2) Validações básicas
// ---------------------------------------------------------------------
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    $erro = 'Esta página só funciona pelo formulário. Abra a página inicial e clique em Enviar.';
    $codigoResposta = 405;
    $detalheDebug = 'Método recebido: ' . ($_SERVER['REQUEST_METHOD'] ?? 'desconhecido') . '. Era esperado POST.';
} elseif (!is_string($nome) || trim($nome) === '') {
    $erro = 'O campo nome não foi recebido ou está vazio.';
    $detalheDebug = 'Método: POST | ' . $resumoCampos;
} elseif (!is_string($idInformado) || trim($idInformado) === '') {
    $erro = 'O campo ID não foi recebido ou está vazio.';
    $detalheDebug = 'Método: POST | ' . $resumoCampos;
} elseif (!is_string($senha) || $senha === '') {
    $erro = 'O campo senha não foi recebido ou está vazio.';
    $detalheDebug = 'Método: POST | ' . $resumoCampos;
} else {
    // Remove espaços antes e depois do nome e do ID.
    // A senha não é alterada: espaços podem fazer parte dela.
    $nome = trim($nome);
    $id   = trim($idInformado);

    // Carrega a conexão (o conexao.php não imprime nada na página).
    require __DIR__ . '/conexao.php';

    $debugMode = isset($conf['debug']) && $conf['debug'] === 'true';

    if (!($conn instanceof PDO)) {
        error_log('Falha ao conectar no banco durante o login: ' . ($erro_conexao ?? 'motivo desconhecido'));
        $erro = 'Não foi possível conectar ao banco de dados. Tente novamente mais tarde.';
        $detalheDebug = $erro_conexao;
        $codigoResposta = 500;
    } else {
        try {
            /*
             * Busca o professor pelo nome e pelo ID.
             *
             * LOWER(TRIM(...)) e UPPER(TRIM(...)) tornam a comparação
             * insensível a maiúsculas/minúsculas e a espaços nas pontas.
             * A senha gravada no banco é sempre um hash gerado por password_hash().
             */
            $consulta = $conn->prepare(
                'SELECT p.cargo_id, p.nome, pr.senha
                   FROM pessoa AS p
                   INNER JOIN professor AS pr ON pr.professor_id = p.cargo_id
                  WHERE LOWER(TRIM(p.nome)) = LOWER(:nome)
                    AND UPPER(TRIM(p.cargo_id)) = UPPER(:id)
                  LIMIT 1'
            );

            $consulta->execute([
                'nome' => $nome,
                'id'   => $id,
            ]);

            $usuario = $consulta->fetch();

            // Não existe mais comparação com texto puro: somente password_verify().
            $senhaConfere = $usuario
                && password_verify($senha, (string) $usuario['senha']);

            if ($usuario && $senhaConfere) {
                // Troca o ID da sessão após autenticar (evita session fixation).
                session_regenerate_id(true);

                $_SESSION['nome']           = $usuario['nome'];
                $_SESSION['cargo_id']       = $usuario['cargo_id'];
                $_SESSION['autenticado_em'] = time();

                header('Location: paginaescolha.php');
                exit;
            }

            // Mensagem genérica: não revela qual campo está incorreto.
            error_log('Login recusado: nenhum registro correspondeu aos campos informados.');
            $erro = 'Nome, ID ou senha incorretos.';

            // Diagnóstico opcional, exibido apenas quando debug = "true".
            if ($debugMode) {
                if ($usuario) {
                    $detalheDebug = 'O nome e o ID foram encontrados, mas a senha informada não corresponde à senha cadastrada.';
                } else {
                    $diagnostico = $conn->prepare(
                        'SELECT
                            (SELECT COUNT(*) FROM pessoa
                              WHERE LOWER(TRIM(nome)) = LOWER(:nome_pessoa)) AS nome_encontrado,
                            (SELECT COUNT(*) FROM pessoa
                              WHERE UPPER(TRIM(cargo_id)) = UPPER(:id_pessoa)) AS id_encontrado,
                            (SELECT COUNT(*)
                               FROM pessoa AS p
                               INNER JOIN professor AS pr ON pr.professor_id = p.cargo_id
                              WHERE LOWER(TRIM(p.nome)) = LOWER(:nome_vinculo)
                                AND UPPER(TRIM(p.cargo_id)) = UPPER(:id_vinculo)) AS vinculo_encontrado'
                    );

                    $diagnostico->execute([
                        'nome_pessoa'   => $nome,
                        'id_pessoa'     => $id,
                        'nome_vinculo'  => $nome,
                        'id_vinculo'    => $id,
                    ]);

                    $resultado = $diagnostico->fetch();

                    $detalheDebug = sprintf(
                        'Nome encontrado em pessoa: %s | ID encontrado em pessoa: %s | Vínculo pessoa/professor: %s. Os valores digitados não são exibidos.',
                        (int) $resultado['nome_encontrado'] > 0 ? 'sim' : 'não',
                        (int) $resultado['id_encontrado'] > 0 ? 'sim' : 'não',
                        (int) $resultado['vinculo_encontrado'] > 0 ? 'sim' : 'não'
                    );
                }
            }
        } catch (PDOException $e) {
            // Detalhes SQL apenas no log do servidor.
            error_log(sprintf(
                'Falha na consulta de login (SQLSTATE %s): %s',
                $e->getCode(),
                $e->getMessage()
            ));

            $erro = 'Não foi possível verificar os dados de login. Tente novamente mais tarde.';
            $detalheDebug = sprintf('SQLSTATE %s: %s', $e->getCode(), $e->getMessage());
            $codigoResposta = 500;
        }
    }
}

http_response_code($codigoResposta);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Falha no login</title>
    <link rel="stylesheet" href="stylepaginicial.css">
    <style>
        .erro-card {
            max-width: 640px;
            margin: 60px auto;
            background: #ffffff;
            border-radius: 16px;
            padding: 32px;
            box-shadow: 0 16px 40px rgba(0, 0, 0, 0.16);
        }

        .erro-card h1 {
            color: #b91c1c;
            margin-bottom: 12px;
        }

        .erro-card p {
            margin-bottom: 16px;
        }

        .erro-card a {
            display: inline-block;
            padding: 10px 18px;
            border-radius: 10px;
            background: #2f24c4;
            color: #ffffff;
            text-decoration: none;
            font-weight: bold;
        }

        .debug {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 12px;
            font-size: 0.85rem;
            white-space: pre-wrap;
        }
    </style>
</head>
<body>
    <main class="erro-card">
        <h1>Não foi possível entrar</h1>
        <p><?= htmlspecialchars($erro ?? 'Ocorreu um erro durante o login.', ENT_QUOTES, 'UTF-8') ?></p>

        <?php if ($debugMode && $detalheDebug !== null): ?>
            <section>
                <h2>Detalhe de depuração</h2>
                <p class="debug"><?= htmlspecialchars($detalheDebug, ENT_QUOTES, 'UTF-8') ?></p>
                <p class="debug">
                    Arquivo em execução: <?= htmlspecialchars(__FILE__, ENT_QUOTES, 'UTF-8') ?>
                    | modificado em <?= htmlspecialchars(date('d/m/Y H:i:s', filemtime(__FILE__)), ENT_QUOTES, 'UTF-8') ?>
                </p>
            </section>
        <?php endif; ?>

        <a href="pagina_inicial.php">Voltar ao login</a>
    </main>
</body>
</html>
