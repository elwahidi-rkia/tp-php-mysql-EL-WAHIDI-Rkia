<?php
declare(strict_types=1);

require_once __DIR__ . '/../shared/layout.php';
require_once __DIR__ . '/DocumentRepository.php';

heliosSendHeaders();

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
$mode = (string) ($_GET['mode'] ?? 'download');

if ($id === false || $id <= 0) {
    http_response_code(404);
    exit;
}

try {
    $repo = new DocumentRepository(getHeliosPDO());
    $doc = $repo->findById($id);
    if (!$doc) {
        http_response_code(404);
        exit;
    }

    $safeFilename = basename((string) $doc['nom_stocke']);
    $path = __DIR__ . '/uploads/' . $safeFilename;
    if (!is_file($path)) {
        http_response_code(404);
        exit;
    }

    $mime = (string) $doc['mime_type'];
    $isImage = str_starts_with($mime, 'image/');
    $disposition = ($mode === 'preview' && $isImage) ? 'inline' : 'attachment';
    $downloadName = str_replace(['"', "\r", "\n"], '', (string) $doc['nom_original']);

    header('Content-Type: ' . $mime);
    header('Content-Length: ' . (string) filesize($path));
    header(sprintf('Content-Disposition: %s; filename="%s"', $disposition, $downloadName));
    header('Cache-Control: private, max-age=3600');

    readfile($path);
} catch (Throwable) {
    http_response_code(500);
}
