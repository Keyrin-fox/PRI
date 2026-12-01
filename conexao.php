<?php
/**
 * Cria a conexão PDO compartilhada a partir do config.ini.
 *
 * Em caso de sucesso:  $conn é um objeto PDO.
 * Em caso de falha:    $conn é null e $erro_conexao explica o motivo.
 *
 * Este arquivo NÃO imprime nada na página. Mensagens técnicas vão para o
 * log do servidor, evitando expor senha, host ou nome do banco ao usuário.
 */

$conn = null;
$erro_conexao = null;
$conf = [];

$caminhoConfig = __DIR__ . '/config.ini';

if (!is_readable($caminhoConfig)) {
    $erro_conexao = 'O arquivo de configuração config.ini não foi encontrado.';
} else {
    $conf = parse_ini_file($caminhoConfig);

    if (!is_array($conf)) {
        $conf = [];
        $erro_conexao = 'Não foi possível ler o arquivo config.ini.';
    }
}

// Confere se todas as chaves necessárias existem antes de montar a conexão.
$camposObrigatorios = ['driver', 'server', 'port', 'database', 'user', 'password'];
$camposAusentes = [];

foreach ($camposObrigatorios as $campo) {
    if (!isset($conf[$campo]) || trim((string) $conf[$campo]) === '') {
        $camposAusentes[] = $campo;
    }
}

if ($erro_conexao === null && $camposAusentes) {
    $erro_conexao = 'Campos ausentes no config.ini: ' . implode(', ', $camposAusentes) . '.';
}

if ($erro_conexao === null) {
    $string_connection = sprintf(
        '%s:host=%s;port=%s;dbname=%s',
        $conf['driver'],
        $conf['server'],
        $conf['port'],
        $conf['database']
    );

    try {
        $conn = new PDO($string_connection, $conf['user'], $conf['password'], [
            // Erros viram exceções (não falham silenciosamente).
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            // Toda consulta retorna array associativo por padrão.
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            // Usa prepared statements reais no servidor.
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);


        if ($conf['driver'] === 'pgsql') {
            $conn->exec("SET client_encoding TO 'UTF8'");
        }
    } catch (PDOException $e) {
        $conn = null;
        $erro_conexao = 'Não foi possível conectar ao banco de dados.';
        error_log('Erro de conexão PDO: ' . $e->getMessage());
    }
}

if (isset($conf['debug']) && $conf['debug'] === 'true') {
    error_log($conn instanceof PDO
        ? 'Conexão com o banco "' . $conf['database'] . '" realizada com sucesso.'
        : 'Falha na conexão: ' . ($erro_conexao ?? 'motivo desconhecido'));
}
