<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
    ]);
}

require_once __DIR__ . '/../shared/layout.php';

heliosSendHeaders();

if (empty($_SESSION['auth_user']) || !is_array($_SESSION['auth_user'])) {
    $_SESSION['auth_notice'] = 'Veuillez vous connecter pour accéder à votre espace membre.';
    header('Location: login.php');
    exit;
}

$user = $_SESSION['auth_user'];
$parts = preg_split('/\s+/', trim((string) $user['nom_complet'])) ?: [$user['nom_complet']];
$initials = mb_strtoupper(mb_substr($parts[0], 0, 1) . (isset($parts[1]) ? mb_substr($parts[1], 0, 1) : ''));

if (empty($_SESSION['logout_csrf'])) {
    $_SESSION['logout_csrf'] = bin2hex(random_bytes(32));
}
$logoutCsrf = $_SESSION['logout_csrf'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Workplace Services — Espace Membre</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../shared/suite.css?v=6.0">
</head>
<body>
<?php renderWorkplaceHeader('member', '../'); ?>

<main class="page-wrap narrow">
    <section class="card">
        <div class="card-body">
            <div class="profile-hero">
                <div class="profile-identity">
                    <div class="profile-avatar-lg"><?= heliosEscape($initials !== '' ? $initials : 'U') ?></div>
                    <div>
                        <h1 style="margin:0; font-size:1.35rem;"><?= heliosEscape((string) $user['nom_complet']) ?></h1>
                        <p style="margin:.15rem 0 0; color:var(--text-secondary);">
                            <?= heliosEscape((string) $user['role_poste']) ?> · <?= heliosEscape((string) $user['service']) ?>
                        </p>
                    </div>
                </div>

                <form method="POST" action="logout.php" style="margin:0;">
                    <input type="hidden" name="csrf_token" value="<?= heliosEscape($logoutCsrf) ?>">
                    <button type="submit" class="btn btn-danger">Se déconnecter</button>
                </form>
            </div>
        </div>
    </section>

    <section class="card">
        <div class="card-head">
            <div>
                <h2>Profil collaborateur</h2>
                <p>Connecté depuis le <?= heliosEscape((string) $user['login_at']) ?></p>
            </div>
            <span class="status-badge st-active">Connecté</span>
        </div>
        <div class="card-body">
            <dl class="detail-grid">
                <div><dt>Nom complet</dt><dd><?= heliosEscape((string) $user['nom_complet']) ?></dd></div>
                <div><dt>Identifiant</dt><dd class="mono"><?= heliosEscape((string) $user['identifiant']) ?></dd></div>
                <div><dt>E-mail</dt><dd><?= heliosEscape((string) $user['email']) ?></dd></div>
                <div><dt>Service</dt><dd><?= heliosEscape((string) $user['service']) ?></dd></div>
                <div><dt>Poste</dt><dd><?= heliosEscape((string) $user['role_poste']) ?></dd></div>
            </dl>
        </div>
    </section>
</main>

<?php renderWorkplaceFooter(); ?>
</body>
</html>
