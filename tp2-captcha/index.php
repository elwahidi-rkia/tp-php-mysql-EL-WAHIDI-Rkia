<?php
declare(strict_types=1);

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
    $newChallenge = CaptchaEngine::generate($reqMode);
    incrementSecurityStat('refreshed');
    recordAuditEvent(
        'info',
        'Défi renouvelé',
        sprintf('Nouveau contrôle #%s généré.', $newChallenge['token'])
    );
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
            'title'   => 'Temporisation de sécurité active',
            'message' => sprintf('Trop de tentatives erronées consécutives. Veuillez patienter %d seconde(s).', $lockoutSeconds),
        ];
    } elseif (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        CaptchaEngine::generate($postedMode);
        $statusBanner = [
            'type'    => 'error',
            'title'   => 'Session expirée',
            'message' => 'Veuillez renouveler votre soumission avec le nouveau code affiché.',
        ];
    } elseif (trim((string) ($_POST['website_url'] ?? '')) !== '') {
        CaptchaEngine::generate($postedMode);
        $cooldown = registerCaptchaFailure();
        recordAuditEvent('block', 'Soumission automatisée bloquée', 'Envoi rejeté par le filtre de sécurité.');
        $statusBanner = [
            'type'    => 'error',
            'title'   => 'Soumission bloquée',
            'message' => $cooldown > 0
                ? 'Activité automatisée détectée : pause de sécurité de 15 s activée.'
                : 'Le contrôle de sécurité a rejeté cette soumission.',
        ];
    } else {
        $captchaInput = (string) ($_POST['captcha_answer'] ?? '');
        $verification = CaptchaEngine::verify($captchaInput);

        if (!$verification['ok']) {
            $cooldown = registerCaptchaFailure();
            recordAuditEvent(
                'block',
                'Vérification refusée',
                sprintf('Code « %s » incorrect — nouveau défi généré.', $captchaInput !== '' ? $captchaInput : '(vide)')
            );
            $captchaError = $verification['reason'];
            $statusBanner = [
                'type'    => 'error',
                'title'   => $cooldown > 0 ? 'Blocage temporaire (15 s)' : 'Vérification de sécurité échouée',
                'message' => $cooldown > 0
                    ? $verification['reason'] . ' Trop d\'échecs consécutifs : pause de 15 secondes activée.'
                    : $verification['reason'],
            ];
            $lockoutSeconds = getLockoutRemainingSeconds();
        } else {
            if ($old['nom'] === '' || mb_strlen($old['nom']) < 2) {
                $fieldErrors['nom'] = 'Veuillez saisir votre nom complet (2 caractères minimum).';
            }
            if ($old['email'] === '' || !filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
                $fieldErrors['email'] = 'Veuillez fournir une adresse e-mail professionnelle valide.';
            }
            if ($old['message'] === '' || mb_strlen($old['message']) < 10) {
                $fieldErrors['message'] = 'Votre message doit contenir au moins 10 caractères.';
            }

            if (!empty($fieldErrors)) {
                CaptchaEngine::generate($postedMode);
                $statusBanner = [
                    'type'    => 'warning',
                    'title'   => 'Formulaire incomplet',
                    'message' => 'Veuillez corriger les champs signalés puis saisir le nouveau code de vérification.',
                ];
            } else {
                registerCaptchaSuccess();
                $ticketId = 'TCK-' . strtoupper(bin2hex(random_bytes(3)));
                recordAuditEvent(
                    'pass',
                    'Demande transmise',
                    sprintf('Ticket %s enregistré avec succès.', $ticketId)
                );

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
                    'title'   => 'Demande enregistrée avec succès',
                    'message' => sprintf('Votre ticket %s a été vérifié et transmis à nos équipes.', $ticketId),
                ];

                $old = [
                    'nom'       => '',
                    'email'     => '',
                    'categorie' => 'Support Infrastructure',
                    'message'   => '',
                ];
                CaptchaEngine::generate($postedMode);
            }
        }
    }
}

$challenge      = CaptchaEngine::getOrCreate();
$stats          = getSecurityStats();
$auditLog       = getAuditLog();
$csrfToken      = getCsrfToken();
$ttlRemaining   = CaptchaEngine::remainingSeconds();
$dbTicketsState = TicketStorage::getRecentTickets(5);
$categories     = ['Support Infrastructure', 'Demande d\'équipement', 'Incident Sécurité', 'Accès Partenaire'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Helios Ops — Portail Assistance</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../shared/suite.css?v=4.0">
</head>
<body>
<div class="app-shell">
    <aside class="sidebar">
        <a href="../index.php" class="sidebar-brand">
            <span class="brand-mark">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/><path d="M2 12l10 5 10-5"/></svg>
            </span>
            <span>
                <strong>Helios Ops</strong>
                <small>Workplace &amp; Services IT</small>
            </span>
        </a>

        <div class="sidebar-section-label">Pilotage</div>
        <nav class="sidebar-nav" aria-label="Navigation principale">
            <a href="../index.php" class="side-link">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>
                Tableau de bord
            </a>
            <a href="../tp1-crud/index.php" class="side-link">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
                Parc &amp; Équipements
            </a>
            <a href="index.php" class="side-link active">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
                Portail Assistance
            </a>
        </nav>

        <div class="sidebar-footer">
            <div class="org-avatar">DSI</div>
            <div>
                <strong>Direction IT</strong>
                <span><i class="status-dot-live"></i> Guichet protégé actif</span>
            </div>
        </div>
    </aside>

    <div class="main-wrapper">
        <header class="topbar">
            <div class="breadcrumb">
                <span>Helios Ops</span>
                <span>/</span>
                <strong>Portail Assistance</strong>
            </div>
            <div class="topbar-right">
                <span class="org-pill">
                    <span class="status-dot-live"></span>
                    Protection anti-robot active
                </span>
            </div>
        </header>

        <main class="page-content">
            <div class="page-header">
                <div>
                    <h1>Portail d'Assistance &amp; Demandes IT</h1>
                    <p class="page-subtitle">
                        Déposez une demande auprès des équipes support. Chaque soumission est protégée contre les envois automatisés.
                    </p>
                </div>
            </div>

            <?php if ($statusBanner): ?>
                <div class="alert alert-<?= e($statusBanner['type']) ?>" role="status" aria-live="polite">
                    <div>
                        <strong style="display:block; margin-bottom:2px;"><?= e($statusBanner['title']) ?></strong>
                        <span><?= e($statusBanner['message']) ?></span>
                    </div>
                    <button type="button" class="alert-close" onclick="this.parentElement.remove()" aria-label="Fermer">&times;</button>
                </div>
            <?php endif; ?>

            <?php if ($submissionReceipt): ?>
                <section class="card">
                    <div class="card-header">
                        <div>
                            <h2 class="card-title">Accusé de réception — <?= e($submissionReceipt['ticket_id']) ?></h2>
                            <p class="card-subtitle">Demande enregistrée le <?= e($submissionReceipt['horodatage']) ?></p>
                        </div>
                        <span class="status-badge st-active">Transmis</span>
                    </div>
                    <div class="modal-body">
                        <dl class="detail-grid">
                            <div><dt>Demandeur</dt><dd><?= e($submissionReceipt['nom']) ?></dd></div>
                            <div><dt>E-mail</dt><dd><?= e($submissionReceipt['email']) ?></dd></div>
                            <div><dt>Service / Objet</dt><dd><?= e($submissionReceipt['categorie']) ?></dd></div>
                            <div><dt>Validation</dt><dd><?= $submissionReceipt['mode'] === 'math' ? 'Contrôle arithmétique' : 'Code de sécurité' ?></dd></div>
                        </dl>
                        <div class="detail-notes">
                            <strong>Contenu transmis</strong>
                            <p><?= nl2br(e($submissionReceipt['message'])) ?></p>
                        </div>
                    </div>
                </section>
            <?php endif; ?>

            <div class="two-col-layout">
                <!-- Formulaire protégé -->
                <section class="card">
                    <div class="card-header">
                        <div>
                            <h2 class="card-title">Nouvelle demande d'assistance</h2>
                            <p class="card-subtitle">Renseignez votre besoin ci-dessous pour ouvrir un ticket</p>
                        </div>
                        <span class="ref-pill" id="challengeTokenLabel">#<?= e($challenge['token']) ?></span>
                    </div>

                    <form method="POST" action="index.php" class="modal-body" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="captcha_mode" id="captchaModeInput" value="<?= e($challenge['mode']) ?>">

                        <div class="hp-field" aria-hidden="true">
                            <label for="website_url">Site web (laisser vide)</label>
                            <input type="text" id="website_url" name="website_url" tabindex="-1" autocomplete="off">
                        </div>

                        <div class="form-grid">
                            <div class="field">
                                <label for="nom">Nom &amp; Prénom *</label>
                                <input type="text" id="nom" name="nom" required placeholder="Sanaa Benali"
                                       value="<?= e($old['nom']) ?>">
                                <?php if (!empty($fieldErrors['nom'])): ?>
                                    <small class="field-error"><?= e($fieldErrors['nom']) ?></small>
                                <?php endif; ?>
                            </div>

                            <div class="field">
                                <label for="email">E-mail professionnel *</label>
                                <input type="email" id="email" name="email" required placeholder="s.benali@entreprise.fr"
                                       value="<?= e($old['email']) ?>">
                                <?php if (!empty($fieldErrors['email'])): ?>
                                    <small class="field-error"><?= e($fieldErrors['email']) ?></small>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="field">
                            <label for="categorie">Nature de la demande</label>
                            <select id="categorie" name="categorie">
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= e($cat) ?>" <?= $old['categorie'] === $cat ? 'selected' : '' ?>>
                                        <?= e($cat) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="field">
                            <label for="message">Description détaillée *</label>
                            <textarea id="message" name="message" rows="3" required
                                      placeholder="Précisez la référence de l'équipement ou le contexte..."><?= e($old['message']) ?></textarea>
                            <?php if (!empty($fieldErrors['message'])): ?>
                                <small class="field-error"><?= e($fieldErrors['message']) ?></small>
                            <?php endif; ?>
                        </div>

                        <!-- Widget de vérification humaine -->
                        <div class="captcha-panel <?= $captchaError ? 'has-error' : '' ?>">
                            <div class="captcha-panel-head">
                                <div>
                                    <strong style="display:block; font-size:.86rem;">Vérification de sécurité obligatoire</strong>
                                    <span id="modeHintText" style="font-size:.76rem; color: var(--text-muted);">
                                        <?= $challenge['mode'] === 'math'
                                            ? 'Saisissez le résultat exact du calcul affiché.'
                                            : 'Recopiez le code exact (sensible à la casse Aa).' ?>
                                    </span>
                                </div>

                                <div class="mode-tabs" role="group" aria-label="Mode de vérification">
                                    <a href="?mode=alnum&amp;refresh=1"
                                       class="mode-tab <?= $challenge['mode'] === 'alnum' ? 'is-active' : '' ?>"
                                       data-mode="alnum">
                                        Code (Aa)
                                    </a>
                                    <a href="?mode=math&amp;refresh=1"
                                       class="mode-tab <?= $challenge['mode'] === 'math' ? 'is-active' : '' ?>"
                                       data-mode="math">
                                        Calcul
                                    </a>
                                </div>
                            </div>

                            <div class="captcha-visual-row">
                                <div class="captcha-frame">
                                    <img id="captchaImage"
                                         src="captcha.php?t=<?= e($challenge['token']) ?>"
                                         alt="Code de vérification visuel"
                                         width="320"
                                         height="96">
                                </div>

                                <div class="captcha-meta-col">
                                    <a href="?refresh=1&amp;mode=<?= e($challenge['mode']) ?>"
                                       id="refreshCaptchaBtn"
                                       class="btn btn-secondary btn-sm">
                                        <span class="refresh-icon" aria-hidden="true">↻</span>
                                        <span>Nouveau défi</span>
                                    </a>
                                    <span class="ttl-pill">
                                        Validité : <strong class="mono" id="ttlTimer" data-ttl="<?= $ttlRemaining ?>"><?= gmdate('i:s', $ttlRemaining) ?></strong>
                                    </span>
                                </div>
                            </div>

                            <div class="field">
                                <label for="captcha_answer" id="captchaInputLabel">
                                    <?= $challenge['mode'] === 'math' ? 'Résultat exact *' : 'Code affiché (majuscules & minuscules) *' ?>
                                </label>
                                <input type="text"
                                       id="captcha_answer"
                                       name="captcha_answer"
                                       class="mono"
                                       style="font-size: 1rem; letter-spacing: .08em;"
                                       autocomplete="off"
                                       spellcheck="false"
                                       required
                                       <?= $lockoutSeconds > 0 ? 'disabled' : '' ?>
                                       placeholder="<?= $challenge['mode'] === 'math' ? 'Ex: 42' : 'Ex: Ab7Kx2' ?>">
                                <?php if ($captchaError): ?>
                                    <small class="field-error"><?= e($captchaError) ?></small>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div>
                            <button type="submit" class="btn btn-primary" style="width:100%;" <?= $lockoutSeconds > 0 ? 'disabled' : '' ?>>
                                <?= $lockoutSeconds > 0
                                    ? sprintf('Temporisation de sécurité (%d s)...', $lockoutSeconds)
                                    : 'Envoyer la demande' ?>
                            </button>
                        </div>
                    </form>
                </section>

                <!-- Colonne Supervision & Journal -->
                <aside class="telemetry-stack">
                    <section class="card card-padded">
                        <h2 class="card-title">Activité de sécurité</h2>
                        <p class="card-subtitle" style="margin-bottom:1rem;">Contrôles effectués sur cette session</p>

                        <div class="mini-stats">
                            <div class="mini-stat ok">
                                <strong id="statPassed"><?= $stats['passed'] ?></strong>
                                <span>Validés</span>
                            </div>
                            <div class="mini-stat err">
                                <strong id="statBlocked"><?= $stats['blocked'] ?></strong>
                                <span>Bloqués</span>
                            </div>
                            <div class="mini-stat info">
                                <strong id="statRefreshed"><?= $stats['refreshed'] ?></strong>
                                <span>Renouvelés</span>
                            </div>
                        </div>

                        <div style="margin-top:1.1rem; padding-top:1rem; border-top:1px solid var(--border);">
                            <strong style="display:block; font-size:.8rem; margin-bottom:.45rem;">Règles de protection</strong>
                            <ol class="pipeline-list">
                                <li>Défi aléatoire unique régénéré après chaque échec</li>
                                <li>Vérification stricte sensible à la casse ou valeur exacte</li>
                                <li>Expiration automatique après 5 minutes d'inactivité</li>
                                <li>Pause de 15 s après 5 tentatives erronées consécutives</li>
                            </ol>
                        </div>

                        <div style="margin-top:1rem; padding:.85rem .95rem; background:var(--primary-soft); border:1px solid #bfdbfe; border-radius:9px; font-size:.8rem;">
                            <strong style="color:#1e40af;">Protection partagée</strong>
                            <p style="margin:.2rem 0 0; color:var(--text-secondary);">
                                Ce contrôle peut également être activé sur les ajouts dans <a href="../tp1-crud/index.php" style="color:var(--primary); font-weight:600;">Parc &amp; Équipements</a>.
                            </p>
                        </div>
                    </section>

                    <section class="card card-padded">
                        <h3 class="card-title" style="margin-bottom:.75rem;">Journal des vérifications</h3>
                        <ul class="audit-list" id="auditList">
                            <?php if (empty($auditLog)): ?>
                                <li style="font-size:.82rem; color:var(--text-muted);">Aucun événement enregistré pour cette session.</li>
                            <?php else: ?>
                                <?php foreach ($auditLog as $ev): ?>
                                    <li class="audit-row status-<?= e($ev['status']) ?>">
                                        <span class="mono" style="font-size:.73rem; color:var(--text-muted);"><?= e($ev['time']) ?></span>
                                        <div>
                                            <strong><?= e($ev['label']) ?></strong>
                                            <p><?= e($ev['detail']) ?></p>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </ul>
                    </section>
                </aside>
            </div>

            <?php if ($dbTicketsState['connected'] && !empty($dbTicketsState['tickets'])): ?>
                <section class="card">
                    <div class="card-header">
                        <div>
                            <h2 class="card-title">Demandes récentes enregistrées</h2>
                            <p class="card-subtitle">Historique des derniers tickets transmis au support</p>
                        </div>
                    </div>
                    <div class="modal-body ticket-list">
                        <?php foreach ($dbTicketsState['tickets'] as $t): ?>
                            <div class="ticket-item">
                                <div>
                                    <span class="ref-pill" style="margin-right:.5rem;"><?= e((string) $t['ticket_ref']) ?></span>
                                    <strong><?= e((string) $t['nom']) ?></strong>
                                    <span style="color:var(--text-muted);"> · <?= e((string) $t['categorie']) ?></span>
                                </div>
                                <span class="mono" style="font-size:.77rem; color:var(--text-muted);"><?= e((string) $t['created_at']) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>
        </main>
    </div>
</div>

<script src="assets/js/app.js?v=4.0"></script>
</body>
</html>
