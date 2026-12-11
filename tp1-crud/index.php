<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/src/AssetRepository.php';
require_once __DIR__ . '/../tp2-captcha/includes/CaptchaEngine.php';

sendSecurityHeaders();

$dbError       = null;
$assets        = [];
$totalFiltered = 0;
$totalPages    = 1;
$page          = max(1, (int) ($_GET['page'] ?? 1));
$stats = [
    'total'        => 0,
    'valeur'       => 0.0,
    'active_count' => 0,
    'maint_stock'  => 0,
];
$editRecord = null;

$search    = trim((string) ($_GET['q'] ?? ''));
$categorie = trim((string) ($_GET['categorie'] ?? ''));
$statut    = trim((string) ($_GET['statut'] ?? ''));
$sortCol   = (string) ($_GET['sort'] ?? 'created_at');
$sortDir   = strtoupper((string) ($_GET['dir'] ?? 'DESC'));
$shieldEnabled = isAegisShieldEnabled();

if ($categorie !== '' && !in_array($categorie, ASSET_CATEGORIES, true)) {
    $categorie = '';
}
if ($statut !== '' && !in_array($statut, ASSET_STATUSES, true)) {
    $statut = '';
}
if (!in_array($sortDir, ['ASC', 'DESC'], true)) {
    $sortDir = 'DESC';
}

$flash      = consumeFlash();
$oldForm    = $_SESSION['vv_old_form'] ?? [];
$formErrors = $_SESSION['vv_form_errors'] ?? [];
unset($_SESSION['vv_old_form'], $_SESSION['vv_form_errors']);

$openCreateModal = !empty($formErrors) || isset($_GET['open_create']);
$shieldChallenge = $shieldEnabled ? CaptchaEngine::getOrCreate(CaptchaEngine::MODE_ALNUM) : null;

try {
    $pdo  = getPDO();
    $repo = new AssetRepository($pdo);

    $stats  = $repo->getStats();
    $result = $repo->search($search, $categorie, $statut, $sortCol, $sortDir, $page, 6);

    $assets        = $result['items'];
    $totalFiltered = $result['totalFiltered'];
    $totalPages    = $result['totalPages'];
    $page          = $result['page'];

    if (isset($_GET['edit'])) {
        $editId = filter_var($_GET['edit'], FILTER_VALIDATE_INT);
        if ($editId !== false && $editId > 0) {
            $editRecord = $repo->findById($editId);
        }
    }
} catch (PDOException $e) {
    $dbError = $e->getMessage();
}

$csrfToken = getCsrfToken();

function buildQueryUrl(array $overrides, string $search, string $categorie, string $statut, string $sortCol, string $sortDir, int $page): string
{
    $base = [
        'q'         => $search !== '' ? $search : null,
        'categorie' => $categorie !== '' ? $categorie : null,
        'statut'    => $statut !== '' ? $statut : null,
        'sort'      => $sortCol,
        'dir'       => $sortDir,
        'page'      => $page > 1 ? $page : null,
    ];
    $merged = array_filter(array_merge($base, $overrides), static fn ($v) => $v !== null && $v !== '');
    return '?' . http_build_query($merged);
}

function sortIndicator(string $column, string $currentSort, string $currentDir): string
{
    if ($column !== $currentSort) {
        return '<span class="sort-ind" style="opacity:.4">⇅</span>';
    }
    return $currentDir === 'ASC'
        ? '<span class="sort-ind active">↑</span>'
        : '<span class="sort-ind active">↓</span>';
}

function renderCategoryIcon(string $cat): string
{
    return match ($cat) {
        'Serveur & Réseau'   => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="2" width="20" height="8" rx="2"/><rect x="2" y="14" width="20" height="8" rx="2"/><line x1="6" y1="6" x2="6.01" y2="6"/><line x1="6" y1="18" x2="6.01" y2="18"/></svg>',
        'Licence Logicielle' => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 2l-2 2m-7.61 7.61a5.5 5.5 0 1 1-7.778 7.778 5.5 5.5 0 0 1 7.777-7.777zm0 0L15.5 7.5m0 0l3 3L22 7l-3-3m-3.5 3.5L19 4"/></svg>',
        'Sécurité'           => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>',
        'Périphérique'       => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>',
        default              => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 16V7a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v9m16 0H4m16 0 1.28 2.55a1 1 0 0 1-.9 1.45H3.62a1 1 0 0 1-.9-1.45L4 16"/></svg>',
    };
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Helios Ops — Parc &amp; Équipements</title>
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
            <a href="index.php" class="side-link active">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
                Parc &amp; Équipements
                <span class="side-count"><?= $stats['total'] ?></span>
            </a>
            <a href="../tp2-captcha/index.php" class="side-link">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
                Portail Assistance
            </a>
        </nav>

        <div class="sidebar-footer">
            <div class="org-avatar">DSI</div>
            <div>
                <strong>Direction IT</strong>
                <span><i class="status-dot-live"></i> <?= $dbError === null ? 'Registre synchronisé' : 'Service indisponible' ?></span>
            </div>
        </div>
    </aside>

    <div class="main-wrapper">
        <header class="topbar">
            <div class="breadcrumb">
                <span>Helios Ops</span>
                <span>/</span>
                <strong>Parc &amp; Équipements</strong>
            </div>
            <div class="topbar-right">
                <span class="org-pill">
                    <span class="status-dot-live"></span>
                    Inventaire centralisé
                </span>
            </div>
        </header>

        <main class="page-content">
            <div class="page-header">
                <div>
                    <h1>Inventaire du Parc Informatique</h1>
                    <p class="page-subtitle">
                        Suivez l'ensemble des équipements matériels, infrastructures réseau et licences logicielles de l'entreprise.
                    </p>
                </div>

                <div class="header-actions">
                    <form action="actions/process.php" method="POST" style="margin:0;">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="action" value="toggle_shield">
                        <button type="submit"
                                class="btn <?= $shieldEnabled ? 'btn-shield-active' : 'btn-secondary' ?>"
                                title="Exiger une vérification anti-robot lors de l'ajout d'un équipement">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                            Vérification ajout : <?= $shieldEnabled ? 'Activée' : 'Désactivée' ?>
                        </button>
                    </form>

                    <button type="button" class="btn btn-primary" id="openCreateModalBtn">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                        Nouvel équipement
                    </button>
                </div>
            </div>

            <?php if ($flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?>" role="status" aria-live="polite">
                    <span><?= e($flash['message']) ?></span>
                    <button type="button" class="alert-close" onclick="this.parentElement.remove()" aria-label="Fermer">&times;</button>
                </div>
            <?php endif; ?>

            <?php if ($dbError !== null): ?>
                <section class="card card-padded">
                    <h2 class="card-title">Service d'inventaire temporairement indisponible</h2>
                    <p class="card-subtitle" style="margin-top:.4rem;">
                        La connexion au registre des équipements n'a pas pu être établie. Vérifiez que le service de données est démarré puis rechargez la page.
                    </p>
                </section>
            <?php else: ?>

                <!-- KPIs -->
                <section class="kpi-grid" aria-label="Indicateurs du parc">
                    <article class="kpi-card">
                        <div class="kpi-top">
                            <span>Total équipements</span>
                            <span class="kpi-icon">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
                            </span>
                        </div>
                        <strong class="kpi-value"><?= $stats['total'] ?></strong>
                        <span class="kpi-meta">Actifs enregistrés</span>
                    </article>

                    <article class="kpi-card">
                        <div class="kpi-top">
                            <span>Valorisation totale</span>
                            <span class="kpi-icon indigo">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                            </span>
                        </div>
                        <strong class="kpi-value"><?= number_format($stats['valeur'], 2, ',', ' ') ?> €</strong>
                        <span class="kpi-meta">Coût d'acquisition cumulé</span>
                    </article>

                    <article class="kpi-card">
                        <div class="kpi-top">
                            <span>Actifs en service</span>
                            <span class="kpi-icon emerald">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
                            </span>
                        </div>
                        <strong class="kpi-value"><?= $stats['active_count'] ?></strong>
                        <span class="kpi-meta">Déployés auprès des équipes</span>
                    </article>

                    <article class="kpi-card">
                        <div class="kpi-top">
                            <span>Maintenance &amp; Stock</span>
                            <span class="kpi-icon amber">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                            </span>
                        </div>
                        <strong class="kpi-value"><?= $stats['maint_stock'] ?></strong>
                        <span class="kpi-meta">Unités en réserve ou intervention</span>
                    </article>
                </section>

                <!-- Tableau principal -->
                <section class="card">
                    <div class="toolbar">
                        <form method="GET" action="index.php" class="search-bar">
                            <input type="hidden" name="sort" value="<?= e($sortCol) ?>">
                            <input type="hidden" name="dir" value="<?= e($sortDir) ?>">

                            <div class="search-input-wrap">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                                <input type="search" name="q" value="<?= e($search) ?>"
                                       placeholder="Rechercher référence, désignation, fabricant, service...">
                            </div>

                            <select name="categorie" aria-label="Filtrer par catégorie" onchange="this.form.submit()">
                                <option value="">Toutes catégories</option>
                                <?php foreach (ASSET_CATEGORIES as $cat): ?>
                                    <option value="<?= e($cat) ?>" <?= $categorie === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                                <?php endforeach; ?>
                            </select>

                            <select name="statut" aria-label="Filtrer par statut" onchange="this.form.submit()">
                                <option value="">Tous statuts</option>
                                <?php foreach (ASSET_STATUSES as $st): ?>
                                    <option value="<?= e($st) ?>" <?= $statut === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                                <?php endforeach; ?>
                            </select>

                            <button type="submit" class="btn btn-secondary">Filtrer</button>

                            <?php if ($search !== '' || $categorie !== '' || $statut !== ''): ?>
                                <a href="index.php" class="btn btn-ghost">Réinitialiser</a>
                            <?php endif; ?>
                        </form>

                        <a href="actions/process.php<?= e(buildQueryUrl(['action' => 'export_csv', 'page' => null], $search, $categorie, $statut, $sortCol, $sortDir, 1)) ?>"
                           class="btn btn-secondary" title="Télécharger la vue filtrée au format tableur">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                            Exporter CSV
                        </a>
                    </div>

                    <?php if (empty($assets)): ?>
                        <div class="empty-state">
                            <p>Aucun équipement ne correspond aux critères sélectionnés.</p>
                            <a href="index.php" class="btn btn-secondary">Afficher tout l'inventaire</a>
                        </div>
                    <?php else: ?>
                        <div class="table-wrap">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th><a href="<?= e(buildQueryUrl(['sort' => 'reference', 'dir' => ($sortCol === 'reference' && $sortDir === 'ASC') ? 'DESC' : 'ASC', 'page' => 1], $search, $categorie, $statut, $sortCol, $sortDir, $page)) ?>">Référence <?= sortIndicator('reference', $sortCol, $sortDir) ?></a></th>
                                        <th><a href="<?= e(buildQueryUrl(['sort' => 'designation', 'dir' => ($sortCol === 'designation' && $sortDir === 'ASC') ? 'DESC' : 'ASC', 'page' => 1], $search, $categorie, $statut, $sortCol, $sortDir, $page)) ?>">Équipement / Fabricant <?= sortIndicator('designation', $sortCol, $sortDir) ?></a></th>
                                        <th><a href="<?= e(buildQueryUrl(['sort' => 'categorie', 'dir' => ($sortCol === 'categorie' && $sortDir === 'ASC') ? 'DESC' : 'ASC', 'page' => 1], $search, $categorie, $statut, $sortCol, $sortDir, $page)) ?>">Catégorie <?= sortIndicator('categorie', $sortCol, $sortDir) ?></a></th>
                                        <th><a href="<?= e(buildQueryUrl(['sort' => 'service', 'dir' => ($sortCol === 'service' && $sortDir === 'ASC') ? 'DESC' : 'ASC', 'page' => 1], $search, $categorie, $statut, $sortCol, $sortDir, $page)) ?>">Service <?= sortIndicator('service', $sortCol, $sortDir) ?></a></th>
                                        <th><a href="<?= e(buildQueryUrl(['sort' => 'statut', 'dir' => ($sortCol === 'statut' && $sortDir === 'ASC') ? 'DESC' : 'ASC', 'page' => 1], $search, $categorie, $statut, $sortCol, $sortDir, $page)) ?>">Statut <?= sortIndicator('statut', $sortCol, $sortDir) ?></a></th>
                                        <th><a href="<?= e(buildQueryUrl(['sort' => 'date_acquisition', 'dir' => ($sortCol === 'date_acquisition' && $sortDir === 'ASC') ? 'DESC' : 'ASC', 'page' => 1], $search, $categorie, $statut, $sortCol, $sortDir, $page)) ?>">Acquisition <?= sortIndicator('date_acquisition', $sortCol, $sortDir) ?></a></th>
                                        <th class="num"><a href="<?= e(buildQueryUrl(['sort' => 'valeur', 'dir' => ($sortCol === 'valeur' && $sortDir === 'ASC') ? 'DESC' : 'ASC', 'page' => 1], $search, $categorie, $statut, $sortCol, $sortDir, $page)) ?>">Valeur <?= sortIndicator('valeur', $sortCol, $sortDir) ?></a></th>
                                        <th class="actions-col">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($assets as $a): ?>
                                        <?php $recordJson = json_encode($a, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT); ?>
                                        <tr>
                                            <td><span class="ref-pill"><?= e((string) $a['reference']) ?></span></td>
                                            <td>
                                                <div class="asset-cell">
                                                    <span class="asset-type-icon" aria-hidden="true">
                                                        <?= renderCategoryIcon((string) $a['categorie']) ?>
                                                    </span>
                                                    <div>
                                                        <button type="button" class="row-title-btn js-detail-btn" data-record="<?= e($recordJson) ?>">
                                                            <?= e((string) $a['designation']) ?>
                                                        </button>
                                                        <span class="sub-text"><?= e((string) $a['fabricant']) ?></span>
                                                    </div>
                                                </div>
                                            </td>
                                            <td><span class="cat-badge"><?= e((string) $a['categorie']) ?></span></td>
                                            <td><?= e((string) $a['service']) ?></td>
                                            <td>
                                                <span class="status-badge <?= e(statusBadgeClass((string) $a['statut'])) ?>">
                                                    <?= e((string) $a['statut']) ?>
                                                </span>
                                            </td>
                                            <td class="mono" style="font-size:.8rem; color: var(--text-secondary);">
                                                <?= e((string) $a['date_acquisition']) ?>
                                            </td>
                                            <td class="num mono" style="font-weight:600;">
                                                <?= number_format((float) $a['valeur'], 2, ',', ' ') ?> €
                                            </td>
                                            <td class="actions-col">
                                                <div class="row-actions">
                                                    <button type="button" class="btn btn-sm btn-ghost js-detail-btn" data-record="<?= e($recordJson) ?>">
                                                        Détails
                                                    </button>
                                                    <a href="?edit=<?= (int) $a['id'] ?>"
                                                       class="btn btn-sm btn-secondary js-edit-btn"
                                                       data-record="<?= e($recordJson) ?>">
                                                        Modifier
                                                    </a>
                                                    <button type="button"
                                                            class="btn btn-sm btn-danger js-delete-btn"
                                                            data-id="<?= (int) $a['id'] ?>"
                                                            data-name="<?= e((string) $a['designation']) ?>"
                                                            data-ref="<?= e((string) $a['reference']) ?>">
                                                        Supprimer
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <div class="pagination-bar">
                            <span class="pagination-info">
                                <?= $totalFiltered ?> résultat(s) · Page <?= $page ?> sur <?= $totalPages ?>
                            </span>
                            <?php if ($totalPages > 1): ?>
                                <div class="pagination-links">
                                    <?php if ($page > 1): ?>
                                        <a class="btn btn-sm btn-secondary" href="<?= e(buildQueryUrl(['page' => $page - 1], $search, $categorie, $statut, $sortCol, $sortDir, $page)) ?>">← Précédent</a>
                                    <?php endif; ?>
                                    <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                                        <a class="btn btn-sm <?= $p === $page ? 'btn-primary' : 'btn-secondary' ?>"
                                           href="<?= e(buildQueryUrl(['page' => $p], $search, $categorie, $statut, $sortCol, $sortDir, $page)) ?>"><?= $p ?></a>
                                    <?php endfor; ?>
                                    <?php if ($page < $totalPages): ?>
                                        <a class="btn btn-sm btn-secondary" href="<?= e(buildQueryUrl(['page' => $page + 1], $search, $categorie, $statut, $sortCol, $sortDir, $page)) ?>">Suivant →</a>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </section>
            <?php endif; ?>
        </main>
    </div>
</div>

<!-- Modale Création -->
<div class="modal-backdrop <?= $openCreateModal ? 'is-open' : '' ?>" id="createModal" role="dialog" aria-modal="true" aria-labelledby="createModalTitle">
    <div class="modal-card">
        <div class="modal-header">
            <h2 id="createModalTitle">Enregistrer un nouvel équipement</h2>
            <button type="button" class="modal-close" data-close-modal="createModal" aria-label="Fermer">&times;</button>
        </div>

        <form action="actions/process.php" method="POST" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="action" value="create">

            <div class="modal-body">
                <div class="form-grid">
                    <div class="field">
                        <label for="add-designation">Désignation *</label>
                        <input type="text" id="add-designation" name="designation" required maxlength="160"
                               placeholder="ex. MacBook Pro 14 M3"
                               value="<?= e((string) ($oldForm['designation'] ?? '')) ?>">
                        <?php if (!empty($formErrors['designation'])): ?>
                            <small class="field-error"><?= e($formErrors['designation']) ?></small>
                        <?php endif; ?>
                    </div>

                    <div class="field">
                        <label for="add-fabricant">Fabricant / Éditeur *</label>
                        <input type="text" id="add-fabricant" name="fabricant" required maxlength="100"
                               placeholder="ex. Apple, Dell, Cisco"
                               value="<?= e((string) ($oldForm['fabricant'] ?? '')) ?>">
                        <?php if (!empty($formErrors['fabricant'])): ?>
                            <small class="field-error"><?= e($formErrors['fabricant']) ?></small>
                        <?php endif; ?>
                    </div>

                    <div class="field">
                        <label for="add-categorie">Catégorie *</label>
                        <select id="add-categorie" name="categorie" required>
                            <?php foreach (ASSET_CATEGORIES as $cat): ?>
                                <option value="<?= e($cat) ?>" <?= (($oldForm['categorie'] ?? 'Poste de travail') === $cat) ? 'selected' : '' ?>>
                                    <?= e($cat) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="field">
                        <label for="add-service">Service affectataire *</label>
                        <select id="add-service" name="service" required>
                            <?php foreach (ASSET_DEPARTMENTS as $dept): ?>
                                <option value="<?= e($dept) ?>" <?= (($oldForm['service'] ?? 'Ingénierie') === $dept) ? 'selected' : '' ?>>
                                    <?= e($dept) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="field">
                        <label for="add-statut">Statut *</label>
                        <select id="add-statut" name="statut" required>
                            <?php foreach (ASSET_STATUSES as $st): ?>
                                <option value="<?= e($st) ?>" <?= (($oldForm['statut'] ?? 'En service') === $st) ? 'selected' : '' ?>>
                                    <?= e($st) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="field">
                        <label for="add-date">Date d'acquisition *</label>
                        <input type="date" id="add-date" name="date_acquisition" required
                               value="<?= e((string) ($oldForm['date_acquisition'] ?? date('Y-m-d'))) ?>">
                        <?php if (!empty($formErrors['date_acquisition'])): ?>
                            <small class="field-error"><?= e($formErrors['date_acquisition']) ?></small>
                        <?php endif; ?>
                    </div>

                    <div class="field">
                        <label for="add-valeur">Valeur d'acquisition (€) *</label>
                        <input type="number" id="add-valeur" name="valeur" required min="0" step="0.01"
                               value="<?= e((string) ($oldForm['valeur'] ?? '1250.00')) ?>">
                        <?php if (!empty($formErrors['valeur'])): ?>
                            <small class="field-error"><?= e($formErrors['valeur']) ?></small>
                        <?php endif; ?>
                    </div>

                    <div class="field">
                        <label for="add-ref">Référence interne <span class="hint">(auto si vide)</span></label>
                        <input type="text" id="add-ref" name="reference" maxlength="28"
                               placeholder="ex. AST-2026-099"
                               value="<?= e((string) ($oldForm['reference'] ?? '')) ?>">
                    </div>
                </div>

                <div class="field">
                    <label for="add-notes">Notes techniques / Garantie</label>
                    <textarea id="add-notes" name="notes" rows="2" maxlength="1500"
                              placeholder="Numéro de série, contrat de maintenance, emplacement..."><?= e((string) ($oldForm['notes'] ?? '')) ?></textarea>
                </div>

                <?php if ($shieldEnabled && $shieldChallenge): ?>
                    <div class="shield-inline-box">
                        <div class="shield-inline-head">
                            <strong style="font-size:.82rem; color:#1e40af;">Vérification de sécurité requise</strong>
                            <button type="button" class="btn btn-sm btn-secondary" id="refreshShieldCaptcha">↻ Régénérer</button>
                        </div>
                        <div class="shield-inline-body">
                            <img id="shieldCaptchaImg"
                                 src="../tp2-captcha/captcha.php?t=<?= e($shieldChallenge['token']) ?>"
                                 alt="Code de vérification"
                                 width="240"
                                 height="72">
                            <div class="field" style="flex:1; min-width:180px;">
                                <label for="shield-captcha-input">Code de sécurité (sensible à la casse) *</label>
                                <input type="text" id="shield-captcha-input" name="captcha_answer" required autocomplete="off" placeholder="Saisir le code exact">
                                <?php if (!empty($formErrors['captcha_answer'])): ?>
                                    <small class="field-error"><?= e($formErrors['captcha_answer']) ?></small>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-close-modal="createModal">Annuler</button>
                <button type="submit" class="btn btn-primary">Enregistrer l'équipement</button>
            </div>
        </form>
    </div>
</div>

<!-- Modale Fiche Détaillée -->
<div class="modal-backdrop" id="detailModal" role="dialog" aria-modal="true" aria-labelledby="detailTitle">
    <div class="modal-card">
        <div class="modal-header">
            <div>
                <span class="ref-pill" id="detailRef">AST-REF</span>
                <h2 id="detailTitle" style="margin-top:.35rem;">Fiche technique</h2>
            </div>
            <button type="button" class="modal-close" data-close-modal="detailModal" aria-label="Fermer">&times;</button>
        </div>

        <div class="modal-body">
            <dl class="detail-grid">
                <div><dt>Fabricant / Éditeur</dt><dd id="detailFabricant">—</dd></div>
                <div><dt>Catégorie</dt><dd id="detailCategorie">—</dd></div>
                <div><dt>Service affectataire</dt><dd id="detailService">—</dd></div>
                <div><dt>Statut</dt><dd id="detailStatut">—</dd></div>
                <div><dt>Date d'acquisition</dt><dd id="detailDate" class="mono">—</dd></div>
                <div><dt>Valeur comptable</dt><dd id="detailValeur" class="mono">—</dd></div>
                <div><dt>Créé le</dt><dd id="detailCreated" class="mono">—</dd></div>
                <div><dt>Dernière modification</dt><dd id="detailUpdated" class="mono">—</dd></div>
            </dl>

            <div class="detail-notes">
                <strong>Notes techniques &amp; contrat</strong>
                <p id="detailNotes">—</p>
            </div>
        </div>

        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-close-modal="detailModal">Fermer</button>
        </div>
    </div>
</div>

<!-- Modale Édition pré-remplie -->
<div class="modal-backdrop <?= $editRecord ? 'is-open' : '' ?>" id="editModal" role="dialog" aria-modal="true" aria-labelledby="editModalTitle">
    <div class="modal-card">
        <div class="modal-header">
            <h2 id="editModalTitle">Modifier l'équipement</h2>
            <button type="button" class="modal-close" data-close-modal="editModal" aria-label="Fermer">&times;</button>
        </div>

        <form action="actions/process.php" method="POST">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id" id="edit-id" value="<?= e((string) ($editRecord['id'] ?? '')) ?>">

            <div class="modal-body">
                <div class="form-grid">
                    <div class="field">
                        <label for="edit-designation">Désignation *</label>
                        <input type="text" id="edit-designation" name="designation" required maxlength="160"
                               value="<?= e((string) ($editRecord['designation'] ?? '')) ?>">
                    </div>

                    <div class="field">
                        <label for="edit-fabricant">Fabricant *</label>
                        <input type="text" id="edit-fabricant" name="fabricant" required maxlength="100"
                               value="<?= e((string) ($editRecord['fabricant'] ?? '')) ?>">
                    </div>

                    <div class="field">
                        <label for="edit-categorie">Catégorie *</label>
                        <select id="edit-categorie" name="categorie" required>
                            <?php foreach (ASSET_CATEGORIES as $cat): ?>
                                <option value="<?= e($cat) ?>" <?= (($editRecord['categorie'] ?? '') === $cat) ? 'selected' : '' ?>><?= e($cat) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="field">
                        <label for="edit-service">Service *</label>
                        <select id="edit-service" name="service" required>
                            <?php foreach (ASSET_DEPARTMENTS as $dept): ?>
                                <option value="<?= e($dept) ?>" <?= (($editRecord['service'] ?? '') === $dept) ? 'selected' : '' ?>><?= e($dept) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="field">
                        <label for="edit-statut">Statut *</label>
                        <select id="edit-statut" name="statut" required>
                            <?php foreach (ASSET_STATUSES as $st): ?>
                                <option value="<?= e($st) ?>" <?= (($editRecord['statut'] ?? '') === $st) ? 'selected' : '' ?>><?= e($st) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="field">
                        <label for="edit-date">Date d'acquisition *</label>
                        <input type="date" id="edit-date" name="date_acquisition" required
                               value="<?= e((string) ($editRecord['date_acquisition'] ?? '')) ?>">
                    </div>

                    <div class="field">
                        <label for="edit-valeur">Valeur (€) *</label>
                        <input type="number" id="edit-valeur" name="valeur" required min="0" step="0.01"
                               value="<?= e((string) ($editRecord['valeur'] ?? '')) ?>">
                    </div>

                    <div class="field">
                        <label for="edit-ref">Référence interne *</label>
                        <input type="text" id="edit-ref" name="reference" required maxlength="28"
                               value="<?= e((string) ($editRecord['reference'] ?? '')) ?>">
                    </div>
                </div>

                <div class="field">
                    <label for="edit-notes">Notes techniques</label>
                    <textarea id="edit-notes" name="notes" rows="2" maxlength="1500"><?= e((string) ($editRecord['notes'] ?? '')) ?></textarea>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-close-modal="editModal">Annuler</button>
                <button type="submit" class="btn btn-primary">Enregistrer les modifications</button>
            </div>
        </form>
    </div>
</div>

<!-- Modale Suppression -->
<div class="modal-backdrop" id="deleteModal" role="dialog" aria-modal="true" aria-labelledby="deleteModalTitle">
    <div class="modal-card modal-card-sm">
        <div class="modal-header">
            <h2 id="deleteModalTitle">Confirmer la suppression</h2>
            <button type="button" class="modal-close" data-close-modal="deleteModal" aria-label="Fermer">&times;</button>
        </div>

        <div class="modal-body">
            <p style="margin:0; color: var(--text-secondary);">
                Vous êtes sur le point de supprimer définitivement l'équipement
                <strong id="deleteTargetName" style="color: var(--text);">—</strong>
                de l'inventaire. Cette action est irréversible.
            </p>
        </div>

        <form action="actions/process.php" method="POST" class="modal-footer">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" id="delete-id" value="">

            <button type="button" class="btn btn-secondary" data-close-modal="deleteModal">Annuler</button>
            <button type="submit" class="btn btn-danger">Supprimer définitivement</button>
        </form>
    </div>
</div>

<script src="assets/js/app.js?v=4.0"></script>
</body>
</html>
