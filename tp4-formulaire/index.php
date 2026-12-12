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

if (empty($_SESSION['reg_csrf'])) {
    $_SESSION['reg_csrf'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['reg_csrf'];

$departments = ['Ingénierie', 'Infrastructure', 'Design Produit', 'Cybersécurité', 'Direction IT', 'Support Client'];

$old = [
    'nom_complet' => '',
    'identifiant' => '',
    'email'       => '',
    'telephone'   => '',
    'service'     => 'Ingénierie',
    'role_poste'  => '',
];
$errors   = [];
$summary  = null;
$banner   = null;
$userRepo = null;

try {
    $userRepo = new UserRepository(getHeliosPDO());
} catch (Throwable) {
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedCsrf = (string) filter_input(INPUT_POST, 'csrf_token', FILTER_UNSAFE_RAW);
    if (!hash_equals($csrfToken, $submittedCsrf)) {
        $banner = ['type' => 'error', 'text' => 'Session expirée. Veuillez soumettre le formulaire à nouveau.'];
    } else {
        $nom         = trim((string) filter_input(INPUT_POST, 'nom_complet', FILTER_UNSAFE_RAW));
        $identifiant = trim((string) filter_input(INPUT_POST, 'identifiant', FILTER_UNSAFE_RAW));
        $emailRaw    = trim((string) filter_input(INPUT_POST, 'email', FILTER_UNSAFE_RAW));
        $telephone   = trim((string) filter_input(INPUT_POST, 'telephone', FILTER_UNSAFE_RAW));
        $service     = trim((string) filter_input(INPUT_POST, 'service', FILTER_UNSAFE_RAW));
        $rolePoste   = trim((string) filter_input(INPUT_POST, 'role_poste', FILTER_UNSAFE_RAW));
        $password    = (string) ($_POST['password'] ?? '');
        $confirm     = (string) ($_POST['password_confirm'] ?? '');

        $old = [
            'nom_complet' => $nom,
            'identifiant' => $identifiant,
            'email'       => $emailRaw,
            'telephone'   => $telephone,
            'service'     => in_array($service, $departments, true) ? $service : 'Ingénierie',
            'role_poste'  => $rolePoste,
        ];

        if ($nom === '' || !preg_match('/^[\p{L}\s\'-]{3,80}$/u', $nom)) {
            $errors['nom_complet'] = 'Nom complet invalide (3 à 80 caractères alphabétiques).';
        }
        if ($identifiant === '' || !preg_match('/^[a-zA-Z0-9._-]{3,24}$/', $identifiant)) {
            $errors['identifiant'] = 'Identifiant requis (3 à 24 caractères : lettres, chiffres, ., _, -).';
        }

        $cleanEmail = filter_var($emailRaw, FILTER_VALIDATE_EMAIL);
        if ($cleanEmail === false) {
            $errors['email'] = 'Adresse e-mail professionnelle invalide.';
        }
        if ($telephone !== '' && !preg_match('/^\+?[0-9\s.-]{8,18}$/', $telephone)) {
            $errors['telephone'] = 'Format de téléphone invalide.';
        }
        if ($rolePoste === '' || mb_strlen($rolePoste) < 2 || mb_strlen($rolePoste) > 80) {
            $errors['role_poste'] = 'Veuillez préciser votre poste.';
        }

        $strongPassword = preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^a-zA-Z\d]).{8,64}$/', $password) === 1;
        if (!$strongPassword) {
            $errors['password'] = 'Minimum 8 caractères avec majuscule, minuscule, chiffre et caractère spécial.';
        }
        if ($password !== $confirm || $confirm === '') {
            $errors['password_confirm'] = 'Les deux mots de passe ne correspondent pas.';
        }

        if (empty($errors) && $userRepo !== null) {
            $conflict = $userRepo->existsByEmailOrUsername((string) $cleanEmail, $identifiant);
            if ($conflict === 'email') {
                $errors['email'] = 'Cet e-mail est déjà enregistré.';
            } elseif ($conflict === 'identifiant') {
                $errors['identifiant'] = 'Cet identifiant est déjà utilisé.';
            }
        }

        if (!empty($errors)) {
            $banner = ['type' => 'error', 'text' => 'Veuillez corriger les champs signalés. Vos saisies valides ont été conservées.'];
        } else {
            if ($userRepo !== null) {
                $userRepo->createUser([
                    'nom_complet' => $nom,
                    'identifiant' => $identifiant,
                    'email'       => (string) $cleanEmail,
                    'service'     => $old['service'],
                    'role_poste'  => $rolePoste,
                    'password'    => $password,
                ]);
            }

            $summary = [
                'nom_complet' => $nom,
                'identifiant' => $identifiant,
                'email'       => (string) $cleanEmail,
                'telephone'   => $telephone !== '' ? $telephone : 'Non renseigné',
                'service'     => $old['service'],
                'role_poste'  => $rolePoste,
                'horodatage'  => date('d/m/Y à H:i:s'),
            ];

            $banner = ['type' => 'success', 'text' => 'Compte collaborateur créé avec succès.'];
            $old = ['nom_complet' => '', 'identifiant' => '', 'email' => '', 'telephone' => '', 'service' => 'Ingénierie', 'role_poste' => ''];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Workplace Services — Inscription</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../shared/suite.css?v=6.0">
</head>
<body>
<?php renderWorkplaceHeader('register', '../'); ?>

<main class="page-wrap narrow">
    <div class="section-head">
        <div>
            <h1>Inscription Collaborateur</h1>
            <p>Créez votre accès personnel à la plateforme.</p>
        </div>
        <a href="../tp5-session/login.php" class="btn btn-secondary">Déjà inscrit ? Se connecter</a>
    </div>

    <?php if ($banner): ?>
        <div class="alert alert-<?= heliosEscape($banner['type']) ?>" role="status">
            <span><?= heliosEscape($banner['text']) ?></span>
            <button type="button" class="alert-close" onclick="this.parentElement.remove()" aria-label="Fermer">&times;</button>
        </div>
    <?php endif; ?>

    <?php if ($summary): ?>
        <section class="card" aria-label="Récapitulatif">
            <div class="card-head">
                <div>
                    <h2>Récapitulatif du compte</h2>
                    <p>Validé le <?= heliosEscape($summary['horodatage']) ?></p>
                </div>
                <span class="status-badge st-active">Activé</span>
            </div>
            <div class="card-body">
                <dl class="detail-grid">
                    <div><dt>Nom complet</dt><dd><?= heliosEscape($summary['nom_complet']) ?></dd></div>
                    <div><dt>Identifiant</dt><dd class="mono"><?= heliosEscape($summary['identifiant']) ?></dd></div>
                    <div><dt>E-mail</dt><dd><?= heliosEscape($summary['email']) ?></dd></div>
                    <div><dt>Téléphone</dt><dd><?= heliosEscape($summary['telephone']) ?></dd></div>
                    <div><dt>Service</dt><dd><?= heliosEscape($summary['service']) ?></dd></div>
                    <div><dt>Poste</dt><dd><?= heliosEscape($summary['role_poste']) ?></dd></div>
                </dl>
                <div style="display:flex; justify-content:flex-end;">
                    <a href="../tp5-session/login.php" class="btn btn-primary">Accéder à l'Espace Membre →</a>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <section class="card">
        <div class="card-head">
            <div>
                <h2>Informations du compte</h2>
                <p>Tous les champs suivis d'un astérisque (*) sont obligatoires</p>
            </div>
        </div>

        <form method="POST" action="index.php" class="card-body" novalidate>
            <input type="hidden" name="csrf_token" value="<?= heliosEscape($csrfToken) ?>">

            <div class="form-grid">
                <div class="field">
                    <label for="nom_complet">Nom &amp; Prénom *</label>
                    <input type="text" id="nom_complet" name="nom_complet" required placeholder="Karim Mansouri" value="<?= heliosEscape($old['nom_complet']) ?>">
                    <?php if (!empty($errors['nom_complet'])): ?><small class="field-error"><?= heliosEscape($errors['nom_complet']) ?></small><?php endif; ?>
                </div>

                <div class="field">
                    <label for="identifiant">Identifiant *</label>
                    <input type="text" id="identifiant" name="identifiant" required placeholder="karim.mansouri" value="<?= heliosEscape($old['identifiant']) ?>">
                    <?php if (!empty($errors['identifiant'])): ?><small class="field-error"><?= heliosEscape($errors['identifiant']) ?></small><?php endif; ?>
                </div>

                <div class="field">
                    <label for="email">E-mail professionnel *</label>
                    <input type="email" id="email" name="email" required placeholder="k.mansouri@helios.fr" value="<?= heliosEscape($old['email']) ?>">
                    <?php if (!empty($errors['email'])): ?><small class="field-error"><?= heliosEscape($errors['email']) ?></small><?php endif; ?>
                </div>

                <div class="field">
                    <label for="telephone">Téléphone</label>
                    <input type="text" id="telephone" name="telephone" placeholder="+33 6 12 34 56 78" value="<?= heliosEscape($old['telephone']) ?>">
                    <?php if (!empty($errors['telephone'])): ?><small class="field-error"><?= heliosEscape($errors['telephone']) ?></small><?php endif; ?>
                </div>

                <div class="field">
                    <label for="service">Service *</label>
                    <select id="service" name="service">
                        <?php foreach ($departments as $dept): ?>
                            <option value="<?= heliosEscape($dept) ?>" <?= $old['service'] === $dept ? 'selected' : '' ?>><?= heliosEscape($dept) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label for="role_poste">Fonction / Poste *</label>
                    <input type="text" id="role_poste" name="role_poste" required placeholder="Analyste Sécurité" value="<?= heliosEscape($old['role_poste']) ?>">
                    <?php if (!empty($errors['role_poste'])): ?><small class="field-error"><?= heliosEscape($errors['role_poste']) ?></small><?php endif; ?>
                </div>

                <div class="field">
                    <label for="password">Mot de passe *</label>
                    <input type="password" id="password" name="password" required autocomplete="new-password" placeholder="Min. 8 car., Aa, 1 chiffre, 1 symbole">
                    <div class="password-meter"><span id="pwdMeterBar"></span></div>
                    <?php if (!empty($errors['password'])): ?><small class="field-error"><?= heliosEscape($errors['password']) ?></small><?php endif; ?>
                </div>

                <div class="field">
                    <label for="password_confirm">Confirmer le mot de passe *</label>
                    <input type="password" id="password_confirm" name="password_confirm" required autocomplete="new-password" placeholder="Répétez le mot de passe">
                    <?php if (!empty($errors['password_confirm'])): ?><small class="field-error"><?= heliosEscape($errors['password_confirm']) ?></small><?php endif; ?>
                </div>
            </div>

            <button type="submit" class="btn btn-primary" style="width:100%;">Créer le compte</button>
        </form>
    </section>
</main>

<?php renderWorkplaceFooter(); ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const pwd = document.getElementById('password');
    const bar = document.getElementById('pwdMeterBar');
    if (!pwd || !bar) return;

    pwd.addEventListener('input', () => {
        const v = pwd.value;
        let score = 0;
        if (v.length >= 8) score++;
        if (/[a-z]/.test(v) && /[A-Z]/.test(v)) score++;
        if (/\d/.test(v)) score++;
        if (/[^a-zA-Z\d]/.test(v)) score++;

        const widths = ['0%', '25%', '50%', '75%', '100%'];
        const colors = ['#e2e8f0', '#e11d48', '#d97706', '#0066ff', '#059669'];
        bar.style.width = widths[score];
        bar.style.background = colors[score];
    });
});
</script>
</body>
</html>
