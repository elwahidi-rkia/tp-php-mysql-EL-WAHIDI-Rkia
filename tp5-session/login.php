<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
    ]);
}

require_once __DIR__ . '/../shared/layout.php';
require_once __DIR__ . '/../shared/UserRepository.php';

heliosSendHeaders();

if (!empty($_SESSION['auth_user'])) {
    header('Location: index.php');
    exit;
}

if (empty($_SESSION['auth_csrf'])) {
    $_SESSION['auth_csrf'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['auth_csrf'];

$notice = $_SESSION['auth_notice'] ?? null;
unset($_SESSION['auth_notice']);

$error      = null;
$loginValue = '';
$userRepo   = null;

try {
    $userRepo = new UserRepository(getHeliosPDO());
} catch (Throwable) {
    $error = 'Le service d\'authentification est temporairement indisponible.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $userRepo !== null) {
    $submittedCsrf = (string) ($_POST['csrf_token'] ?? '');
    $loginValue = trim((string) ($_POST['login'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (!hash_equals($csrfToken, $submittedCsrf)) {
        $error = 'Session expirée. Veuillez réessayer.';
    } elseif ($loginValue === '' || $password === '') {
        $error = 'Veuillez saisir votre identifiant et votre mot de passe.';
    } else {
        $user = $userRepo->findByLogin($loginValue);
        if (!$user || !password_verify($password, (string) $user['mot_de_passe'])) {
            $error = 'Identifiant ou mot de passe incorrect.';
        } else {
            session_regenerate_id(true);
            $_SESSION['auth_user'] = [
                'id'          => (int) $user['id'],
                'nom_complet' => (string) $user['nom_complet'],
                'identifiant' => (string) $user['identifiant'],
                'email'       => (string) $user['email'],
                'service'     => (string) $user['service'],
                'role_poste'  => (string) $user['role_poste'],
                'login_at'    => date('d/m/Y à H:i:s'),
            ];
            header('Location: index.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Workplace Services — Connexion</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../shared/suite.css?v=6.0">
</head>
<body>
<?php renderWorkplaceHeader('member', '../'); ?>

<main class="page-wrap auth-narrow">
    <?php if ($notice): ?>
        <div class="alert alert-info" role="status"><span><?= heliosEscape($notice) ?></span></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-error" role="status"><span><?= heliosEscape($error) ?></span></div>
    <?php endif; ?>

    <section class="card">
        <div class="card-head">
            <div>
                <h2>Connexion à l'Espace Membre</h2>
                <p>Identifiez-vous pour consulter votre profil</p>
            </div>
        </div>

        <form method="POST" action="login.php" class="card-body">
            <input type="hidden" name="csrf_token" value="<?= heliosEscape($csrfToken) ?>">

            <div class="field">
                <label for="login">E-mail ou identifiant *</label>
                <input type="text" id="login" name="login" required autofocus placeholder="sanaa@helios.fr" value="<?= heliosEscape($loginValue) ?>">
            </div>

            <div class="field">
                <label for="password">Mot de passe *</label>
                <input type="password" id="password" name="password" required placeholder="Votre mot de passe">
            </div>

            <button type="submit" class="btn btn-primary" style="width:100%;">Se connecter</button>
        </form>
    </section>

    <section class="card">
        <div class="card-body" style="gap:.6rem; font-size:.82rem;">
            <strong style="color:var(--text);">Accès de démonstration</strong>
            <div style="display:flex; justify-content:space-between; color:var(--text-secondary);">
                <span>sanaa@helios.fr</span>
                <span class="mono">Sanaa@2026</span>
            </div>
            <div style="display:flex; justify-content:space-between; color:var(--text-secondary);">
                <span>admin@helios.fr</span>
                <span class="mono">Helios@2026</span>
            </div>
            <a href="../tp4-formulaire/index.php" style="color:var(--accent); font-weight:600; text-decoration:none; margin-top:.2rem;">Créer un nouveau compte →</a>
        </div>
    </section>
</main>

<?php renderWorkplaceFooter(); ?>
</body>
</html>
