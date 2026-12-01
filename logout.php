<?php
// Encerra a sessão do usuário e volta para a tela de login.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$_SESSION = [];

// Remove também o cookie da sessão no navegador.
if (ini_get('session.use_cookies')) {
    $parametros = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        [
            'expires'  => time() - 442000,
            'path'     => $parametros['path'],
            'domain'   => $parametros['domain'],
            'secure'   => $parametros['secure'],
            'httponly' => $parametros['httponly'],
            'samesite' => $parametros['samesite'] ?? 'Lax',
        ]
    );
}

session_destroy();

header('Location: pagina_inicial.php');
exit;
