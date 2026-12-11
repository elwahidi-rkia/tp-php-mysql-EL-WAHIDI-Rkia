<?php
declare(strict_types=1);

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');

require_once __DIR__ . '/tp1-crud/config/database.php';
require_once __DIR__ . '/tp1-crud/includes/helpers.php';
require_once __DIR__ . '/tp1-crud/src/AssetRepository.php';
require_once __DIR__ . '/tp2-captcha/includes/TicketStorage.php';

$stats = [
    'total'        => 0,
    'valeur'       => 0.0,
    'active_count' => 0,
    'maint_stock'  => 0,
];
$categoryBreakdown = [];
$recentAssets = [];
$serviceOnline = false;

try {
    $pdo = getPDO();
    $repo = new AssetRepository($pdo);
    $stats = $repo->getStats();
    $serviceOnline = true;

    $catStmt = $pdo->query('SELECT categorie, COUNT(*) AS nb, COALESCE(SUM(valeur), 0) AS total_val FROM actifs_it GROUP BY categorie ORDER BY nb DESC');
    $categoryBreakdown = $catStmt->fetchAll();

    $recentAssets = $pdo->query('SELECT reference, designation, categorie, service, statut, valeur FROM actifs_it ORDER BY id DESC LIMIT 4')->fetchAll();
} catch (Throwable) {
    $serviceOnline = false;
}

$recentTickets = TicketStorage::getRecentTickets(4);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Helios Ops — Tableau de bord Parc IT &amp; Assistance</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="shared/suite.css?v=4.0">
</head>
<body>
<div class="app-shell">
    <aside class="sidebar">
        <a href="index.php" class="sidebar-brand">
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
            <a href="index.php" class="side-link active">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>
                Tableau de bord
            </a>
            <a href="tp1-crud/index.php" class="side-link">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
                Parc &amp; Équipements
                <span class="side-count"><?= $stats['total'] ?></span>
            </a>
            <a href="tp2-captcha/index.php" class="side-link">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
                Portail Assistance
            </a>
        </nav>

        <div class="sidebar-footer">
            <div class="org-avatar">DSI</div>
            <div>
                <strong>Direction IT</strong>
                <span><i class="status-dot-live"></i> <?= $serviceOnline ? 'Services opérationnels' : 'Mode hors ligne' ?></span>
            </div>
        </div>
    </aside>

    <div class="main-wrapper">
        <header class="topbar">
            <div class="breadcrumb">
                <span>Helios Ops</span>
                <span>/</span>
                <strong>Tableau de bord</strong>
            </div>
            <div class="topbar-right">
                <span class="org-pill">
                    <span class="status-dot-live"></span>
                    Espace Entreprise
                </span>
            </div>
        </header>

        <main class="page-content">
            <div class="page-header">
                <div>
                    <h1>Vue d'ensemble des opérations</h1>
                    <p class="page-subtitle">
                        Suivi centralisé du patrimoine matériel, des licences logicielles et du guichet d'assistance interne.
                    </p>
                </div>
                <div class="header-actions">
                    <a href="tp2-captcha/index.php" class="btn btn-secondary">Ouvrir une demande</a>
                    <a href="tp1-crud/index.php?open_create=1" class="btn btn-primary">+ Nouvel équipement</a>
                </div>
            </div>

            <!-- KPIs principaux -->
            <section class="kpi-grid">
                <article class="kpi-card">
                    <div class="kpi-top">
                        <span>Actifs répertoriés</span>
                        <span class="kpi-icon">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
                        </span>
                    </div>
                    <strong class="kpi-value"><?= $stats['total'] ?></strong>
                    <span class="kpi-meta">Matériels et licences suivis</span>
                </article>

                <article class="kpi-card">
                    <div class="kpi-top">
                        <span>Valeur du patrimoine</span>
                        <span class="kpi-icon indigo">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                        </span>
                    </div>
                    <strong class="kpi-value"><?= number_format($stats['valeur'], 2, ',', ' ') ?> €</strong>
                    <span class="kpi-meta">Budget immobilisé cumulé</span>
                </article>

                <article class="kpi-card">
                    <div class="kpi-top">
                        <span>Taux de disponibilité</span>
                        <span class="kpi-icon emerald">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
                        </span>
                    </div>
                    <?php $rate = $stats['total'] > 0 ? round(($stats['active_count'] / $stats['total']) * 100) : 0; ?>
                    <strong class="kpi-value"><?= $rate ?> %</strong>
                    <span class="kpi-meta"><?= $stats['active_count'] ?> actif(s) en service</span>
                </article>

                <article class="kpi-card">
                    <div class="kpi-top">
                        <span>Réserve &amp; Interventions</span>
                        <span class="kpi-icon amber">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                        </span>
                    </div>
                    <strong class="kpi-value"><?= $stats['maint_stock'] ?></strong>
                    <span class="kpi-meta">En stock ou maintenance</span>
                </article>
            </section>

            <!-- Répartition & Activité -->
            <div class="two-col-layout">
                <section class="card">
                    <div class="card-header">
                        <div>
                            <h2 class="card-title">Derniers équipements enregistrés</h2>
                            <p class="card-subtitle">Aperçu rapide des ajouts récents au parc</p>
                        </div>
                        <a href="tp1-crud/index.php" class="btn btn-sm btn-secondary">Tout voir →</a>
                    </div>
                    <?php if (empty($recentAssets)): ?>
                        <div class="empty-state">Aucun équipement disponible.</div>
                    <?php else: ?>
                        <div class="table-wrap">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Référence</th>
                                        <th>Désignation</th>
                                        <th>Service</th>
                                        <th>Statut</th>
                                        <th class="num">Valeur</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentAssets as $item): ?>
                                        <tr>
                                            <td><span class="ref-pill"><?= e((string) $item['reference']) ?></span></td>
                                            <td>
                                                <strong><?= e((string) $item['designation']) ?></strong>
                                                <span class="sub-text"><?= e((string) $item['categorie']) ?></span>
                                            </td>
                                            <td><?= e((string) $item['service']) ?></td>
                                            <td>
                                                <span class="status-badge <?= e(statusBadgeClass((string) $item['statut'])) ?>">
                                                    <?= e((string) $item['statut']) ?>
                                                </span>
                                            </td>
                                            <td class="num mono"><?= number_format((float) $item['valeur'], 2, ',', ' ') ?> €</td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </section>

                <aside class="telemetry-stack">
                    <section class="card card-padded">
                        <h2 class="card-title">Répartition par catégorie</h2>
                        <p class="card-subtitle" style="margin-bottom:1.1rem;">Volume des équipements du parc</p>

                        <div class="breakdown-list">
                            <?php if (empty($categoryBreakdown)): ?>
                                <p style="color:var(--text-muted); margin:0;">Aucune donnée à afficher.</p>
                            <?php else: ?>
                                <?php foreach ($categoryBreakdown as $row): ?>
                                    <?php $pct = $stats['total'] > 0 ? round(((int) $row['nb'] / $stats['total']) * 100) : 0; ?>
                                    <div class="breakdown-row">
                                        <div class="breakdown-meta">
                                            <strong><?= e((string) $row['categorie']) ?></strong>
                                            <span><?= (int) $row['nb'] ?> · <?= number_format((float) $row['total_val'], 0, ',', ' ') ?> €</span>
                                        </div>
                                        <div class="progress-track">
                                            <div class="progress-fill" style="width: <?= $pct ?>%;"></div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </section>

                    <section class="card card-padded">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:.75rem;">
                            <h3 class="card-title">Demandes d'assistance</h3>
                            <a href="tp2-captcha/index.php" style="font-size:.8rem; color:var(--primary); font-weight:600; text-decoration:none;">Portail →</a>
                        </div>
                        <?php if (empty($recentTickets['tickets'])): ?>
                            <p style="margin:0; font-size:.82rem; color:var(--text-muted);">
                                Aucune demande transmise pour le moment. Utilisez le portail sécurisé pour soumettre un ticket.
                            </p>
                        <?php else: ?>
                            <div class="ticket-list">
                                <?php foreach ($recentTickets['tickets'] as $t): ?>
                                    <div class="ticket-item">
                                        <div>
                                            <span class="ref-pill" style="margin-right:.4rem;"><?= e((string) $t['ticket_ref']) ?></span>
                                            <strong><?= e((string) $t['nom']) ?></strong>
                                        </div>
                                        <span style="font-size:.76rem; color:var(--text-muted);"><?= e((string) $t['categorie']) ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </section>
                </aside>
            </div>
        </main>
    </div>
</div>
</body>
</html>
