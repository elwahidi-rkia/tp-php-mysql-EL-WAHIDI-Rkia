<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$submitted = (string) ($_POST['csrf_token'] ?? '');
$expected  = (string) ($_SESSION['logout_csrf'] ?? '');

if ($expected !== '' && !hash_equals($expected, $submitted)) {
    header('Location: index.php');
    exit;
}

session_unset();
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
}
session_destroy();

session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
]);
$_SESSION['auth_notice'] = 'Vous avez été déconnecté en toute sécurité.';

header('Location: login.php');
exit;
