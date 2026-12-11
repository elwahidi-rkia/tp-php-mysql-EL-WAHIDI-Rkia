<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/CaptchaEngine.php';

sendSecurityHeaders();
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: Thu, 01 Jan 1970 00:00:00 GMT');

$action = (string) ($_GET['action'] ?? 'image');
$requestedMode = isset($_GET['mode']) ? CaptchaEngine::normalizeMode((string) $_GET['mode']) : null;

if ($action === 'refresh') {
    $challenge = CaptchaEngine::generate($requestedMode ?? CaptchaEngine::MODE_ALNUM);
    incrementSecurityStat('refreshed');
    recordAuditEvent(
        'info',
        'Défi renouvelé',
        sprintf('Nouveau défi %s (#%s) généré en session.', strtoupper($challenge['mode']), $challenge['token'])
    );

    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'ok'       => true,
        'mode'     => $challenge['mode'],
        'token'    => $challenge['token'],
        'ttl'      => CaptchaEngine::TTL_SECONDS,
        'imageUrl' => 'captcha.php?t=' . rawurlencode($challenge['token'] . '_' . (string) microtime(true)),
        'stats'    => getSecurityStats(),
        'audit'    => getAuditLog(),
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$challenge = CaptchaEngine::getOrCreate($requestedMode);

header('Content-Type: image/svg+xml; charset=utf-8');
echo CaptchaEngine::renderSvg($challenge);
