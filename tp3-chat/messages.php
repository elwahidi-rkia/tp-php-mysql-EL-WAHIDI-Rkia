<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
    ]);
}

require_once __DIR__ . '/../shared/layout.php';
require_once __DIR__ . '/ChatRepository.php';

heliosSendHeaders();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

try {
    $repo = new ChatRepository(getHeliosPDO());
    $rows = $repo->getRecentMessages();
    $currentPseudo = (string) ($_SESSION['chat_pseudo'] ?? '');

    $formatted = array_map(static function (array $r) use ($currentPseudo): array {
        $pseudo = (string) $r['pseudo'];
        $parts = preg_split('/\s+/', trim($pseudo)) ?: [$pseudo];
        $initials = mb_strtoupper(mb_substr($parts[0], 0, 1) . (isset($parts[1]) ? mb_substr($parts[1], 0, 1) : ''));

        return [
            'id'       => (int) $r['id'],
            'pseudo'   => $pseudo,
            'initials' => $initials !== '' ? $initials : 'U',
            'message'  => (string) $r['message'],
            'time'     => date('H:i', strtotime((string) $r['created_at'])),
            'is_own'   => $currentPseudo !== '' && strcasecmp($pseudo, $currentPseudo) === 0,
        ];
    }, $rows);

    echo json_encode(['ok' => true, 'messages' => $formatted], JSON_UNESCAPED_UNICODE);
} catch (Throwable) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'messages' => []]);
}
