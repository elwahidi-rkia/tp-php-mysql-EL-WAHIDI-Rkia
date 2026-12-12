<?php
declare(strict_types=1);

require_once __DIR__ . '/shared/layout.php';
require_once __DIR__ . '/shared/UserRepository.php';
require_once __DIR__ . '/tp1-crud/config/database.php';
require_once __DIR__ . '/tp1-crud/src/AssetRepository.php';
require_once __DIR__ . '/tp6-upload/DocumentRepository.php';

heliosSendHeaders();

$assetCount = 0;
$userCount  = 0;
$docCount   = 0;

try {
    $pdo = getPDO();
    $assetCount = (new AssetRepository($pdo))->getStats()['total'];
    $userCount  = (new UserRepository($pdo))->countUsers();
    $docCount   = (new DocumentRepository($pdo))->getStats()['total'];
} catch (Throwable) {
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Workplace Services — Portail Entreprise</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="shared/suite.css?v=6.0">
</head>
<body>
<?php renderWorkplaceHeader('dashboard', ''); ?>

<main class="page-wrap">
    <section class="hero-corporate">
        <div>
            <h1>Services de l'Environnement de Travail</h1>
            <p>
                Un guichet unique pour gérer le parc matériel, accompagner les équipes, collaborer en direct et centraliser vos documents.
            </p>
        </div>

        <div class="hero-metrics">
            <div class="hero-metric">
                <strong class="mono"><?= $assetCount ?></strong>
                <span>Équipements</span>
            </div>
            <div class="hero-metric">
                <strong class="mono"><?= $userCount ?></strong>
                <span>Collaborateurs</span>
            </div>
            <div class="hero-metric">
                <strong class="mono"><?= $docCount ?></strong>
                <span>Documents</span>
            </div>
        </div>
    </section>

    <section class="services-grid">
        <article class="service-card">
            <span class="service-icon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
            </span>
            <h2>Gestion des Équipements</h2>
            <p>Inventaire complet du matériel et des licences : ajout, recherche, tri, mise à jour et suppression.</p>
            <a href="tp1-crud/index.php" class="service-link">Ouvrir l'inventaire →</a>
        </article>

        <article class="service-card">
            <span class="service-icon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
            </span>
            <h2>Portail Assistance</h2>
            <p>Formulaire de demande protégé par un contrôle de sécurité visuel ou arithmétique anti-robot.</p>
            <a href="tp2-captcha/index.php" class="service-link">Déposer une demande →</a>
        </article>

        <article class="service-card">
            <span class="service-icon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
            </span>
            <h2>Messagerie Équipe</h2>
            <p>Salon d'échanges en direct avec choix du pseudonyme, horodatage et actualisation du fil.</p>
            <a href="tp3-chat/index.php" class="service-link">Accéder au salon →</a>
        </article>

        <article class="service-card">
            <span class="service-icon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><line x1="20" y1="8" x2="20" y2="14"/><line x1="23" y1="11" x2="17" y2="11"/></svg>
            </span>
            <h2>Inscription Collaborateur</h2>
            <p>Création de compte avec contrôle des saisies, validation du mot de passe et récapitulatif.</p>
            <a href="tp4-formulaire/index.php" class="service-link">Créer un accès →</a>
        </article>

        <article class="service-card">
            <span class="service-icon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            </span>
            <h2>Espace Membre</h2>
            <p>Connexion sécurisée vers le profil personnel du collaborateur avec gestion de déconnexion.</p>
            <a href="tp5-session/index.php" class="service-link">Se connecter →</a>
        </article>

        <article class="service-card">
            <span class="service-icon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
            </span>
            <h2>Coffre Documents</h2>
            <p>Importation contrôlée de fichiers et images avec aperçu, téléchargement et suppression.</p>
            <a href="tp6-upload/index.php" class="service-link">Gérer les fichiers →</a>
        </article>
    </section>
</main>

<?php renderWorkplaceFooter(); ?>
</body>
</html>
