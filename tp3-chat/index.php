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

if (empty($_SESSION['chat_csrf'])) {
    $_SESSION['chat_csrf'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['chat_csrf'];

$error      = null;
$repo       = null;
$messages   = [];
$totalCount = 0;

try {
    $repo = new ChatRepository(getHeliosPDO());
} catch (Throwable) {
    $error = 'Le service de messagerie est momentanément indisponible.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $repo !== null) {
    $submittedToken = (string) ($_POST['csrf_token'] ?? '');
    if (!hash_equals($csrfToken, $submittedToken)) {
        $error = 'Votre session a expiré. Veuillez réessayer.';
    } else {
        $action = (string) ($_POST['action'] ?? 'send');

        if ($action === 'set_pseudo') {
            $pseudo = trim((string) ($_POST['pseudo'] ?? ''));
            if ($pseudo === '' || mb_strlen($pseudo) < 2 || mb_strlen($pseudo) > 40) {
                $error = 'Le pseudonyme doit contenir entre 2 et 40 caractères.';
            } else {
                $_SESSION['chat_pseudo'] = $pseudo;
                header('Location: index.php');
                exit;
            }
        } elseif ($action === 'change_pseudo') {
            unset($_SESSION['chat_pseudo']);
            header('Location: index.php');
            exit;
        } elseif ($action === 'send') {
            $pseudo = trim((string) ($_POST['pseudo'] ?? ($_SESSION['chat_pseudo'] ?? '')));
            $text   = trim((string) ($_POST['message'] ?? ''));

            if ($pseudo === '' || mb_strlen($pseudo) < 2 || mb_strlen($pseudo) > 40) {
                $error = 'Veuillez définir un pseudonyme valide avant d\'envoyer un message.';
            } elseif ($text === '' || mb_strlen($text) > 600) {
                $error = 'Le message ne peut pas être vide (600 caractères maximum).';
            } else {
                $_SESSION['chat_pseudo'] = $pseudo;
                $repo->addMessage($pseudo, $text);
                header('Location: index.php');
                exit;
            }
        }
    }
}

$activePseudo = (string) ($_SESSION['chat_pseudo'] ?? '');

if ($repo !== null) {
    $messages   = $repo->getRecentMessages();
    $totalCount = $repo->countMessages();
}

function initialsFromPseudo(string $pseudo): string
{
    $parts = preg_split('/\s+/', trim($pseudo)) ?: [$pseudo];
    $init = mb_strtoupper(mb_substr($parts[0], 0, 1) . (isset($parts[1]) ? mb_substr($parts[1], 0, 1) : ''));
    return $init !== '' ? $init : 'U';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Workplace Services — Messagerie</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../shared/suite.css?v=6.0">
</head>
<body>
<?php renderWorkplaceHeader('chat', '../'); ?>

<main class="page-wrap narrow">
    <div class="section-head">
        <div>
            <h1>Messagerie Équipe</h1>
            <p>Échanges en direct · <?= min($totalCount, ChatRepository::MAX_RECENT) ?> derniers messages affichés</p>
        </div>
        <div style="display:flex; gap:.5rem; flex-wrap:wrap;">
            <button type="button" class="btn btn-secondary btn-sm" id="toggleAutoRefreshBtn">Auto : Actif</button>
            <a href="index.php" class="btn btn-secondary btn-sm" id="manualRefreshBtn">Actualiser</a>
        </div>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-error" role="status">
            <span><?= heliosEscape($error) ?></span>
            <button type="button" class="alert-close" onclick="this.parentElement.remove()" aria-label="Fermer">&times;</button>
        </div>
    <?php endif; ?>

    <section class="card chat-box">
        <div class="card-head">
            <div>
                <h2>Salon Général</h2>
                <p><?= $activePseudo !== '' ? 'Connecté : ' . heliosEscape($activePseudo) : 'Choisissez un pseudonyme pour participer' ?></p>
            </div>
            <?php if ($activePseudo !== ''): ?>
                <form method="POST" action="index.php" style="margin:0;">
                    <input type="hidden" name="csrf_token" value="<?= heliosEscape($csrfToken) ?>">
                    <input type="hidden" name="action" value="change_pseudo">
                    <button type="submit" class="btn btn-sm btn-secondary">Changer de pseudo</button>
                </form>
            <?php endif; ?>
        </div>

        <div class="chat-feed" id="chatFeed">
            <?php if (empty($messages)): ?>
                <div class="empty-state">Aucun message pour le moment.</div>
            <?php else: ?>
                <?php foreach ($messages as $m): ?>
                    <?php $isOwn = $activePseudo !== '' && strcasecmp((string) $m['pseudo'], $activePseudo) === 0; ?>
                    <article class="chat-msg <?= $isOwn ? 'is-own' : '' ?>">
                        <div class="chat-avatar"><?= heliosEscape(initialsFromPseudo((string) $m['pseudo'])) ?></div>
                        <div class="chat-bubble">
                            <div class="chat-meta">
                                <strong><?= heliosEscape((string) $m['pseudo']) ?></strong>
                                <span class="mono"><?= date('H:i', strtotime((string) $m['created_at'])) ?></span>
                            </div>
                            <p class="chat-text"><?= nl2br(heliosEscape((string) $m['message'])) ?></p>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <?php if ($activePseudo === ''): ?>
            <form method="POST" action="index.php" class="chat-composer">
                <input type="hidden" name="csrf_token" value="<?= heliosEscape($csrfToken) ?>">
                <input type="hidden" name="action" value="set_pseudo">
                <input type="text" name="pseudo" required minlength="2" maxlength="40" placeholder="Votre pseudonyme (ex. Karim L.)">
                <button type="submit" class="btn btn-primary">Rejoindre</button>
            </form>
        <?php else: ?>
            <form method="POST" action="index.php" class="chat-composer">
                <input type="hidden" name="csrf_token" value="<?= heliosEscape($csrfToken) ?>">
                <input type="hidden" name="action" value="send">
                <input type="hidden" name="pseudo" value="<?= heliosEscape($activePseudo) ?>">
                <input type="text" name="message" id="chatMessageInput" required maxlength="600" autocomplete="off" placeholder="Écrire un message...">
                <button type="submit" class="btn btn-primary">Envoyer</button>
            </form>
        <?php endif; ?>
    </section>
</main>

<?php renderWorkplaceFooter(); ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const feed = document.getElementById('chatFeed');
    const toggleBtn = document.getElementById('toggleAutoRefreshBtn');
    const refreshBtn = document.getElementById('manualRefreshBtn');
    const msgInput = document.getElementById('chatMessageInput');

    if (feed) feed.scrollTop = feed.scrollHeight;

    const esc = (str) => {
        const div = document.createElement('div');
        div.textContent = String(str ?? '');
        return div.innerHTML;
    };

    const loadMessages = async () => {
        if (!feed) return;
        try {
            const res = await fetch('messages.php', { cache: 'no-store' });
            if (!res.ok) return;
            const data = await res.json();
            if (!data.ok || !Array.isArray(data.messages)) return;

            const atBottom = feed.scrollHeight - feed.scrollTop - feed.clientHeight < 60;
            feed.innerHTML = data.messages.map((m) => `
                <article class="chat-msg ${m.is_own ? 'is-own' : ''}">
                    <div class="chat-avatar">${esc(m.initials)}</div>
                    <div class="chat-bubble">
                        <div class="chat-meta">
                            <strong>${esc(m.pseudo)}</strong>
                            <span class="mono">${esc(m.time)}</span>
                        </div>
                        <p class="chat-text">${esc(m.message).replace(/\n/g, '<br>')}</p>
                    </div>
                </article>
            `).join('');
            if (atBottom) feed.scrollTop = feed.scrollHeight;
        } catch {
        }
    };

    let autoEnabled = true;
    setInterval(() => {
        if (autoEnabled) loadMessages();
    }, 4000);

    toggleBtn?.addEventListener('click', () => {
        autoEnabled = !autoEnabled;
        toggleBtn.textContent = autoEnabled ? 'Auto : Actif' : 'Auto : Pause';
    });

    refreshBtn?.addEventListener('click', (e) => {
        e.preventDefault();
        loadMessages();
    });

    msgInput?.focus();
});
</script>
</body>
</html>
