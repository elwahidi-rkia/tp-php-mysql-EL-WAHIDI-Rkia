<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
    ]);
}

require_once __DIR__ . '/../shared/layout.php';
require_once __DIR__ . '/DocumentRepository.php';

heliosSendHeaders();

if (empty($_SESSION['upload_csrf'])) {
    $_SESSION['upload_csrf'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['upload_csrf'];

$uploadDir = __DIR__ . '/uploads';
if (!is_dir($uploadDir)) {
    @mkdir($uploadDir, 0775, true);
}

$flash = $_SESSION['upload_flash'] ?? null;
unset($_SESSION['upload_flash']);

$repo      = null;
$documents = [];

try {
    $repo = new DocumentRepository(getHeliosPDO());
} catch (Throwable) {
    $flash = ['type' => 'error', 'text' => 'Service de stockage temporairement indisponible.'];
}

function uploadErrorMessage(int $code): string
{
    return match ($code) {
        UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Le fichier dépasse la taille maximale autorisée (5 Mo).',
        UPLOAD_ERR_PARTIAL    => 'Le transfert du fichier a été interrompu.',
        UPLOAD_ERR_NO_FILE    => 'Veuillez sélectionner un fichier à envoyer.',
        UPLOAD_ERR_NO_TMP_DIR => 'Dossier temporaire manquant sur le serveur.',
        UPLOAD_ERR_CANT_WRITE => 'Impossible d\'écrire le fichier sur le disque.',
        UPLOAD_ERR_EXTENSION  => 'L\'envoi a été interrompu par le serveur.',
        default               => 'Erreur lors du téléversement.',
    };
}

function formatFileSize(int $bytes): string
{
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2, ',', ' ') . ' Mo';
    }
    if ($bytes >= 1024) {
        return number_format($bytes / 1024, 1, ',', ' ') . ' Ko';
    }
    return $bytes . ' o';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $repo !== null) {
    $submittedCsrf = (string) ($_POST['csrf_token'] ?? '');
    if (!hash_equals($csrfToken, $submittedCsrf)) {
        $_SESSION['upload_flash'] = ['type' => 'error', 'text' => 'Session expirée. Veuillez réessayer.'];
        header('Location: index.php');
        exit;
    }

    $action = (string) ($_POST['action'] ?? 'upload');

    if ($action === 'delete') {
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        if ($id !== false && $id > 0) {
            $doc = $repo->findById($id);
            if ($doc) {
                $filePath = $uploadDir . '/' . basename((string) $doc['nom_stocke']);
                if (is_file($filePath)) {
                    @unlink($filePath);
                }
                $repo->delete($id);
                $_SESSION['upload_flash'] = ['type' => 'success', 'text' => sprintf('« %s » a été supprimé.', $doc['nom_original'])];
            }
        }
        header('Location: index.php');
        exit;
    }

    if ($action === 'upload') {
        $file = $_FILES['document'] ?? null;
        if (!is_array($file)) {
            $_SESSION['upload_flash'] = ['type' => 'error', 'text' => 'Aucun fichier reçu.'];
            header('Location: index.php');
            exit;
        }

        $errCode = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($errCode !== UPLOAD_ERR_OK) {
            $_SESSION['upload_flash'] = ['type' => 'error', 'text' => uploadErrorMessage($errCode)];
            header('Location: index.php');
            exit;
        }

        $tmpPath  = (string) ($file['tmp_name'] ?? '');
        $origName = basename((string) ($file['name'] ?? 'document'));
        $size     = (int) ($file['size'] ?? 0);
        $ext      = strtolower(pathinfo($origName, PATHINFO_EXTENSION));

        if ($size <= 0 || $size > DocumentRepository::MAX_FILE_SIZE) {
            $_SESSION['upload_flash'] = ['type' => 'error', 'text' => 'Taille non autorisée (5 Mo maximum).'];
            header('Location: index.php');
            exit;
        }

        if (!array_key_exists($ext, DocumentRepository::ALLOWED_TYPES)) {
            $_SESSION['upload_flash'] = ['type' => 'error', 'text' => 'Format non autorisé (JPG, PNG, WEBP, GIF, PDF, TXT, CSV uniquement).'];
            header('Location: index.php');
            exit;
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $detectedMime = $finfo ? (string) finfo_file($finfo, $tmpPath) : '';
        if ($finfo) {
            finfo_close($finfo);
        }

        $expectedMime = DocumentRepository::ALLOWED_TYPES[$ext];
        $validTextCsv = ($ext === 'csv' && in_array($detectedMime, ['text/plain', 'text/csv', 'application/csv'], true));

        if ($detectedMime !== $expectedMime && !$validTextCsv) {
            $_SESSION['upload_flash'] = ['type' => 'error', 'text' => 'Le contenu du fichier ne correspond pas à son extension.'];
            header('Location: index.php');
            exit;
        }

        $uniqueName  = sprintf('doc_%s_%s.%s', date('Ymd'), bin2hex(random_bytes(6)), $ext);
        $destination = $uploadDir . '/' . $uniqueName;

        if (!is_uploaded_file($tmpPath) || !move_uploaded_file($tmpPath, $destination)) {
            $_SESSION['upload_flash'] = ['type' => 'error', 'text' => 'Impossible d\'enregistrer le fichier.'];
            header('Location: index.php');
            exit;
        }

        $repo->create([
            'nom_original'  => mb_substr($origName, 0, 180),
            'nom_stocke'    => $uniqueName,
            'extension'     => $ext,
            'mime_type'     => $detectedMime ?: $expectedMime,
            'taille_octets' => $size,
        ]);

        $_SESSION['upload_flash'] = ['type' => 'success', 'text' => sprintf('« %s » a été importé avec succès.', $origName)];
        header('Location: index.php');
        exit;
    }
}

if ($repo !== null) {
    $documents = $repo->getAll();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Workplace Services — Documents</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../shared/suite.css?v=6.0">
</head>
<body>
<?php renderWorkplaceHeader('upload', '../'); ?>

<main class="page-wrap">
    <div class="section-head">
        <div>
            <h1>Coffre Documents</h1>
            <p>Importez, consultez et téléchargez vos fichiers (JPG, PNG, WEBP, GIF, PDF, TXT, CSV · 5 Mo max).</p>
        </div>
    </div>

    <?php if ($flash): ?>
        <div class="alert alert-<?= heliosEscape($flash['type']) ?>" role="status">
            <span><?= heliosEscape($flash['text']) ?></span>
            <button type="button" class="alert-close" onclick="this.parentElement.remove()" aria-label="Fermer">&times;</button>
        </div>
    <?php endif; ?>

    <section class="card">
        <div class="card-head">
            <div>
                <h2>Importer un fichier</h2>
                <p>Chaque envoi est renommé de façon unique pour éviter tout écrasement</p>
            </div>
        </div>

        <form method="POST" action="index.php" enctype="multipart/form-data" class="card-body">
            <input type="hidden" name="csrf_token" value="<?= heliosEscape($csrfToken) ?>">
            <input type="hidden" name="action" value="upload">
            <input type="hidden" name="MAX_FILE_SIZE" value="<?= DocumentRepository::MAX_FILE_SIZE ?>">

            <div class="dropzone-box" id="dropzoneBox">
                <p style="margin:0 0 .6rem; font-weight:600;">Sélectionnez ou déposez un fichier</p>
                <input type="file" name="document" id="documentInput" required accept=".jpg,.jpeg,.png,.webp,.gif,.pdf,.txt,.csv" style="max-width:340px; margin:0 auto;">
                <p style="margin:.55rem 0 0; font-size:.77rem; color:var(--text-muted);" id="selectedFileLabel">Taille maximale : 5 Mo</p>
            </div>

            <div style="display:flex; justify-content:flex-end;">
                <button type="submit" class="btn btn-primary">Téléverser</button>
            </div>
        </form>
    </section>

    <section class="card">
        <div class="card-head">
            <div>
                <h2>Fichiers enregistrés</h2>
                <p><?= count($documents) ?> document(s) disponible(s)</p>
            </div>
        </div>

        <div class="card-body">
            <?php if (empty($documents)): ?>
                <div class="empty-state">Aucun fichier importé pour le moment.</div>
            <?php else: ?>
                <div class="files-grid">
                    <?php foreach ($documents as $doc): ?>
                        <?php $isImage = str_starts_with((string) $doc['mime_type'], 'image/'); ?>
                        <article class="file-card">
                            <div class="file-thumb">
                                <?php if ($isImage): ?>
                                    <img src="file.php?id=<?= (int) $doc['id'] ?>&amp;mode=preview" alt="<?= heliosEscape((string) $doc['nom_original']) ?>">
                                <?php else: ?>
                                    <div class="file-doc-badge">
                                        <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                                        <span class="mono">.<?= heliosEscape(strtoupper((string) $doc['extension'])) ?></span>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="file-body">
                                <div class="file-name" title="<?= heliosEscape((string) $doc['nom_original']) ?>"><?= heliosEscape((string) $doc['nom_original']) ?></div>
                                <div class="file-meta mono"><?= heliosEscape(formatFileSize((int) $doc['taille_octets'])) ?> · <?= date('d/m/Y H:i', strtotime((string) $doc['created_at'])) ?></div>
                            </div>

                            <div class="file-actions">
                                <a href="file.php?id=<?= (int) $doc['id'] ?>&amp;mode=download" class="btn btn-sm btn-secondary" style="flex:1;">Télécharger</a>
                                <button type="button" class="btn btn-sm btn-danger js-delete-doc" data-id="<?= (int) $doc['id'] ?>" data-name="<?= heliosEscape((string) $doc['nom_original']) ?>">Supprimer</button>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>
</main>

<div class="modal-backdrop" id="deleteDocModal" role="dialog" aria-modal="true" aria-labelledby="deleteDocTitle">
    <div class="modal-card modal-card-sm">
        <div class="modal-header">
            <h2 id="deleteDocTitle">Supprimer le fichier</h2>
            <button type="button" class="modal-close" data-close-modal="deleteDocModal" aria-label="Fermer">&times;</button>
        </div>
        <div class="modal-body">
            <p style="margin:0; color:var(--text-secondary);">Confirmez-vous la suppression de <strong id="deleteDocName" style="color:var(--text);">—</strong> ?</p>
        </div>
        <form method="POST" action="index.php" class="modal-footer">
            <input type="hidden" name="csrf_token" value="<?= heliosEscape($csrfToken) ?>">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" id="deleteDocId" value="">
            <button type="button" class="btn btn-secondary" data-close-modal="deleteDocModal">Annuler</button>
            <button type="submit" class="btn btn-danger">Supprimer</button>
        </form>
    </div>
</div>

<?php renderWorkplaceFooter(); ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const fileInput = document.getElementById('documentInput');
    const fileLabel = document.getElementById('selectedFileLabel');
    const dropzone = document.getElementById('dropzoneBox');

    fileInput?.addEventListener('change', () => {
        if (fileInput.files && fileInput.files[0] && fileLabel) {
            const f = fileInput.files[0];
            fileLabel.textContent = `Sélectionné : ${f.name} (${(f.size / 1024).toFixed(1)} Ko)`;
        }
    });

    if (dropzone && fileInput) {
        ['dragenter', 'dragover'].forEach((ev) => {
            dropzone.addEventListener(ev, (e) => {
                e.preventDefault();
                dropzone.classList.add('is-dragover');
            });
        });
        ['dragleave', 'drop'].forEach((ev) => {
            dropzone.addEventListener(ev, (e) => {
                e.preventDefault();
                dropzone.classList.remove('is-dragover');
            });
        });
        dropzone.addEventListener('drop', (e) => {
            if (e.dataTransfer?.files?.length) {
                fileInput.files = e.dataTransfer.files;
                fileInput.dispatchEvent(new Event('change'));
            }
        });
    }

    const modal = document.getElementById('deleteDocModal');
    document.querySelectorAll('.js-delete-doc').forEach((btn) => {
        btn.addEventListener('click', () => {
            document.getElementById('deleteDocId').value = btn.getAttribute('data-id') || '';
            document.getElementById('deleteDocName').textContent = btn.getAttribute('data-name') || '';
            modal?.classList.add('is-open');
        });
    });

    document.querySelectorAll('[data-close-modal="deleteDocModal"]').forEach((btn) => {
        btn.addEventListener('click', () => modal?.classList.remove('is-open'));
    });

    modal?.addEventListener('click', (e) => {
        if (e.target === modal) modal.classList.remove('is-open');
    });
});
</script>
</body>
</html>
