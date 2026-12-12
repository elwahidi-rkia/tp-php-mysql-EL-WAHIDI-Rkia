<?php
declare(strict_types=1);

require_once __DIR__ . '/../shared/layout.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/CaptchaEngine.php';
require_once __DIR__ . '/includes/TicketStorage.php';

sendSecurityHeaders();

$statusBanner      = null;
$captchaError      = null;
$fieldErrors       = [];
$submissionReceipt = null;

$old = [
    'nom'       => '',
    'email'     => '',
    'categorie' => 'Support Infrastructure',
    'message'   => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'GET' && (isset($_GET['refresh']) || isset($_GET['mode']))) {
    $reqMode = CaptchaEngine::normalizeMode((string) ($_GET['mode'] ?? CaptchaEngine::MODE_ALNUM));
    CaptchaEngine::generate($reqMode);
}

$lockoutSeconds = getLockoutRemainingSeconds();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old = [
        'nom'       => trim((string) ($_POST['nom'] ?? '')),
        'email'     => trim((string) ($_POST['email'] ?? '')),
        'categorie' => trim((string) ($_POST['categorie'] ?? 'Support Infrastructure')),
        'message'   => trim((string) ($_POST['message'] ?? '')),
    ];

    $postedMode = CaptchaEngine::normalizeMode((string) ($_POST['captcha_mode'] ?? CaptchaEngine::MODE_ALNUM));

    if ($lockoutSeconds > 0) {
        $statusBanner = [
            'type'    => 'error',
            'title'   => 'Temporisation active',
            'message' => sprintf('Veuillez patienter %d seconde(s) avant une nouvelle tentative.', $lockoutSeconds),
        ];
    } elseif (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        CaptchaEngine::generate($postedMode);
        $statusBanner = [
            'type'    => 'error',
            'title'   => 'Session expirée',
            'message' => 'Veuillez valider votre demande avec le nouveau code affiché.',
        ];
    } elseif (trim((string) ($_POST['website_url'] ?? '')) !== '') {
        CaptchaEngine::generate($postedMode);
        registerCaptchaFailure();
        $statusBanner = [
            'type'    => 'error',
            'title'   => 'Soumission bloquée',
            'message' => 'Votre envoi a été bloqué par la protection anti-robot.',
        ];
    } else {
        $captchaInput = (string) ($_POST['captcha_answer'] ?? '');
        $verification = CaptchaEngine::verify($captchaInput);

        if (!$verification['ok']) {
            $cooldown = registerCaptchaFailure();
            $captchaError = $verification['reason'];
            $statusBanner = [
                'type'    => 'error',
                'title'   => $cooldown > 0 ? 'Pause de sécurité (15 s)' : 'Code de vérification incorrect',
                'message' => $verification['reason'],
            ];
            $lockoutSeconds = getLockoutRemainingSeconds();
        } else {
            if ($old['nom'] === '' || mb_strlen($old['nom']) < 2) {
                $fieldErrors['nom'] = 'Veuillez saisir votre nom complet.';
            }
            if ($old['email'] === '' || !filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
                $fieldErrors['email'] = 'Veuillez saisir un e-mail valide.';
            }
            if ($old['message'] === '' || mb_strlen($old['message']) < 10) {
                $fieldErrors['message'] = 'Votre message doit contenir au moins 10 caractères.';
            }

            if (!empty($fieldErrors)) {
                CaptchaEngine::generate($postedMode);
                $statusBanner = [
                    'type'    => 'warning',
                    'title'   => 'Formulaire incomplet',
                    'message' => 'Corrigez les champs signalés puis saisissez le nouveau code de sécurité.',
                ];
            } else {
                registerCaptchaSuccess();
                $ticketId = 'TCK-' . strtoupper(bin2hex(random_bytes(3)));

                $submissionReceipt = [
                    'ticket_id'  => $ticketId,
                    'nom'        => $old['nom'],
                    'email'      => $old['email'],
                    'categorie'  => $old['categorie'],
                    'message'    => $old['message'],
                    'mode'       => $verification['mode'],
                    'horodatage' => date('d/m/Y à H:i:s'),
                ];

                TicketStorage::saveTicket($submissionReceipt);

                $statusBanner = [
                    'type'    => 'success',
                    'title'   => 'Demande envoyée',
                    'message' => sprintf('Votre ticket %s a bien été enregistré.', $ticketId),
                ];

                $old = ['nom' => '', 'email' => '', 'categorie' => 'Support Infrastructure', 'message' => ''];
                CaptchaEngine::generate($postedMode);
            }
        }
    }
}

$challenge    = CaptchaEngine::getOrCreate();
$csrfToken    = getCsrfToken();
$ttlRemaining = CaptchaEngine::remainingSeconds();
$categories   = ['Support Infrastructure', 'Demande d\'équipement', 'Incident Sécurité', 'Accès Partenaire'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Workplace Services — Assistance</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../shared/suite.css?v=6.0">
</head>
<body>
<?php renderWorkplaceHeader('support', '../'); ?>

<main class="page-wrap narrow">
    <div class="section-head">
        <div>
            <h1>Portail d'Assistance</h1>
            <p>Soumettez votre demande après validation du contrôle anti-robot.</p>
        </div>
    </div>

    <?php if ($statusBanner): ?>
        <div class="alert alert-<?= e($statusBanner['type']) ?>" role="status" aria-live="polite">
            <div>
                <strong style="display:block;"><?= e($statusBanner['title']) ?></strong>
                <span><?= e($statusBanner['message']) ?></span>
            </div>
            <button type="button" class="alert-close" onclick="this.parentElement.remove()" aria-label="Fermer">&times;</button>
        </div>
    <?php endif; ?>

    <?php if ($submissionReceipt): ?>
        <section class="card">
            <div class="card-head">
                <div>
                    <h2>Ticket <?= e($submissionReceipt['ticket_id']) ?></h2>
                    <p>Enregistré le <?= e($submissionReceipt['horodatage']) ?></p>
                </div>
                <span class="status-badge st-active">Transmis</span>
            </div>
            <div class="card-body">
                <dl class="detail-grid">
                    <div><dt>Demandeur</dt><dd><?= e($submissionReceipt['nom']) ?></dd></div>
                    <div><dt>E-mail</dt><dd><?= e($submissionReceipt['email']) ?></dd></div>
                    <div><dt>Objet</dt><dd><?= e($submissionReceipt['categorie']) ?></dd></div>
                </dl>
                <div class="detail-notes">
                    <strong>Message</strong>
                    <p><?= nl2br(e($submissionReceipt['message'])) ?></p>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <section class="card">
        <div class="card-head">
            <div>
                <h2>Nouvelle demande</h2>
                <p>Tous les champs sont vérifiés avant traitement</p>
            </div>
        </div>

        <form method="POST" action="index.php" class="card-body" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="captcha_mode" id="captchaModeInput" value="<?= e($challenge['mode']) ?>">

            <div class="hp-field" aria-hidden="true">
                <label for="website_url">Site web</label>
                <input type="text" id="website_url" name="website_url" tabindex="-1" autocomplete="off">
            </div>

            <div class="form-grid">
                <div class="field">
                    <label for="nom">Nom complet *</label>
                    <input type="text" id="nom" name="nom" required placeholder="Sanaa Benali" value="<?= e($old['nom']) ?>">
                    <?php if (!empty($fieldErrors['nom'])): ?><small class="field-error"><?= e($fieldErrors['nom']) ?></small><?php endif; ?>
                </div>

                <div class="field">
                    <label for="email">E-mail professionnel *</label>
                    <input type="email" id="email" name="email" required placeholder="s.benali@entreprise.fr" value="<?= e($old['email']) ?>">
                    <?php if (!empty($fieldErrors['email'])): ?><small class="field-error"><?= e($fieldErrors['email']) ?></small><?php endif; ?>
                </div>
            </div>

            <div class="field">
                <label for="categorie">Objet de la demande</label>
                <select id="categorie" name="categorie">
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= e($cat) ?>" <?= $old['categorie'] === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="field">
                <label for="message">Description *</label>
                <textarea id="message" name="message" rows="3" required placeholder="Décrivez votre besoin..."><?= e($old['message']) ?></textarea>
                <?php if (!empty($fieldErrors['message'])): ?><small class="field-error"><?= e($fieldErrors['message']) ?></small><?php endif; ?>
            </div>

            <div class="captcha-panel <?= $captchaError ? 'has-error' : '' ?>">
                <div class="captcha-panel-head">
                    <div>
                        <strong style="display:block; font-size:.85rem;">Contrôle de sécurité</strong>
                        <span id="modeHintText" style="font-size:.76rem; color:var(--text-muted);">
                            <?= $challenge['mode'] === 'math' ? 'Calculez le résultat exact.' : 'Recopiez le code exact (sensible à la casse).' ?>
                        </span>
                    </div>

                    <div class="mode-tabs" role="group" aria-label="Mode de vérification">
                        <a href="?mode=alnum&amp;refresh=1" class="mode-tab <?= $challenge['mode'] === 'alnum' ? 'is-active' : '' ?>" data-mode="alnum">Code (Aa)</a>
                        <a href="?mode=math&amp;refresh=1" class="mode-tab <?= $challenge['mode'] === 'math' ? 'is-active' : '' ?>" data-mode="math">Calcul</a>
                    </div>
                </div>

                <div class="captcha-visual-row">
                    <div class="captcha-frame">
                        <img id="captchaImage" src="captcha.php?t=<?= e($challenge['token']) ?>" alt="Code de vérification" width="320" height="96">
                    </div>

                    <div class="captcha-meta-col">
                        <a href="?refresh=1&amp;mode=<?= e($challenge['mode']) ?>" id="refreshCaptchaBtn" class="btn btn-secondary btn-sm">↻ Nouveau code</a>
                        <span class="ttl-pill">Expire dans <strong class="mono" id="ttlTimer" data-ttl="<?= $ttlRemaining ?>"><?= gmdate('i:s', $ttlRemaining) ?></strong></span>
                    </div>
                </div>

                <div class="field">
                    <label for="captcha_answer" id="captchaInputLabel">
                        <?= $challenge['mode'] === 'math' ? 'Résultat exact *' : 'Code affiché (majuscules & minuscules) *' ?>
                    </label>
                    <input type="text" id="captcha_answer" name="captcha_answer" class="mono" style="font-size:1rem; letter-spacing:.08em;" autocomplete="off" spellcheck="false" required <?= $lockoutSeconds > 0 ? 'disabled' : '' ?> placeholder="<?= $challenge['mode'] === 'math' ? 'Ex: 42' : 'Ex: Ab7Kx2' ?>">
                    <?php if ($captchaError): ?><small class="field-error"><?= e($captchaError) ?></small><?php endif; ?>
                </div>
            </div>

            <button type="submit" class="btn btn-primary" style="width:100%;" <?= $lockoutSeconds > 0 ? 'disabled' : '' ?>>
                <?= $lockoutSeconds > 0 ? sprintf('Patienter (%d s)...', $lockoutSeconds) : 'Envoyer la demande' ?>
            </button>
        </form>
    </section>
</main>

<?php renderWorkplaceFooter(); ?>
<script src="assets/js/app.js?v=6.0"></script>
</body>
</html>
