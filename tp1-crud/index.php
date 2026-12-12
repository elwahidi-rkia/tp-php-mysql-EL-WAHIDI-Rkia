<?php
declare(strict_types=1);

require_once __DIR__ . '/../shared/layout.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/src/AssetRepository.php';

sendSecurityHeaders();

$dbError       = null;
$assets        = [];
$totalFiltered = 0;
$totalPages    = 1;
$page          = max(1, (int) ($_GET['page'] ?? 1));
$stats         = ['total' => 0, 'valeur' => 0.0, 'active_count' => 0, 'maint_stock' => 0];
$editRecord    = null;

$search    = trim((string) ($_GET['q'] ?? ''));
$categorie = trim((string) ($_GET['categorie'] ?? ''));
$statut    = trim((string) ($_GET['statut'] ?? ''));
$sortCol   = (string) ($_GET['sort'] ?? 'created_at');
$sortDir   = strtoupper((string) ($_GET['dir'] ?? 'DESC'));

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

try {
    $pdo  = getPDO();
    $repo = new AssetRepository($pdo);

    $stats  = $repo->getStats();
    $result = $repo->search($search, $categorie, $statut, $sortCol, $sortDir, $page, 7);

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
} catch (PDOException) {
    $dbError = 'La connexion à la base de données est momentanément indisponible.';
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
        return '<span style="opacity:.4">⇅</span>';
    }
    return $currentDir === 'ASC'
        ? '<span style="color:var(--accent)">↑</span>'
        : '<span style="color:var(--accent)">↓</span>';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Workplace Services — Équipements</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../shared/suite.css?v=6.0">
</head>
<body>
<?php renderWorkplaceHeader('assets', '../'); ?>

<main class="page-wrap">
    <div class="section-head">
        <div>
            <h1>Gestion des Équipements</h1>
            <p><?= $stats['total'] ?> équipement(s) suivi(s) · Valeur globale de <?= number_format($stats['valeur'], 2, ',', ' ') ?> €</p>
        </div>

        <button type="button" class="btn btn-primary" id="openCreateModalBtn">+ Nouvel équipement</button>
    </div>

    <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?>" role="status" aria-live="polite">
            <span><?= e($flash['message']) ?></span>
            <button type="button" class="alert-close" onclick="this.parentElement.remove()" aria-label="Fermer">&times;</button>
        </div>
    <?php endif; ?>

    <?php if ($dbError !== null): ?>
        <section class="card">
            <div class="card-body">
                <strong>Service indisponible</strong>
                <p style="margin:0; color:var(--text-secondary);"><?= e($dbError) ?></p>
            </div>
        </section>
    <?php else: ?>
        <section class="card">
            <div class="toolbar">
                <form method="GET" action="index.php" class="search-bar">
                    <input type="hidden" name="sort" value="<?= e($sortCol) ?>">
                    <input type="hidden" name="dir" value="<?= e($sortDir) ?>">

                    <input type="search" name="q" value="<?= e($search) ?>" placeholder="Rechercher référence, désignation, service...">

                    <select name="categorie" aria-label="Catégorie" onchange="this.form.submit()">
                        <option value="">Toutes catégories</option>
                        <?php foreach (ASSET_CATEGORIES as $cat): ?>
                            <option value="<?= e($cat) ?>" <?= $categorie === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                        <?php endforeach; ?>
                    </select>

                    <select name="statut" aria-label="Statut" onchange="this.form.submit()">
                        <option value="">Tous statuts</option>
                        <?php foreach (ASSET_STATUSES as $st): ?>
                            <option value="<?= e($st) ?>" <?= $statut === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                        <?php endforeach; ?>
                    </select>

                    <button type="submit" class="btn btn-secondary">Rechercher</button>

                    <?php if ($search !== '' || $categorie !== '' || $statut !== ''): ?>
                        <a href="index.php" class="btn btn-ghost">Réinitialiser</a>
                    <?php endif; ?>
                </form>

                <a href="actions/process.php<?= e(buildQueryUrl(['action' => 'export_csv', 'page' => null], $search, $categorie, $statut, $sortCol, $sortDir, 1)) ?>"
                   class="btn btn-secondary">Exporter CSV</a>
            </div>

            <?php if (empty($assets)): ?>
                <div class="empty-state">
                    <p>Aucun équipement trouvé.</p>
                    <a href="index.php" class="btn btn-secondary">Tout afficher</a>
                </div>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th><a href="<?= e(buildQueryUrl(['sort' => 'reference', 'dir' => ($sortCol === 'reference' && $sortDir === 'ASC') ? 'DESC' : 'ASC', 'page' => 1], $search, $categorie, $statut, $sortCol, $sortDir, $page)) ?>">Référence <?= sortIndicator('reference', $sortCol, $sortDir) ?></a></th>
                                <th><a href="<?= e(buildQueryUrl(['sort' => 'designation', 'dir' => ($sortCol === 'designation' && $sortDir === 'ASC') ? 'DESC' : 'ASC', 'page' => 1], $search, $categorie, $statut, $sortCol, $sortDir, $page)) ?>">Équipement <?= sortIndicator('designation', $sortCol, $sortDir) ?></a></th>
                                <th><a href="<?= e(buildQueryUrl(['sort' => 'categorie', 'dir' => ($sortCol === 'categorie' && $sortDir === 'ASC') ? 'DESC' : 'ASC', 'page' => 1], $search, $categorie, $statut, $sortCol, $sortDir, $page)) ?>">Catégorie <?= sortIndicator('categorie', $sortCol, $sortDir) ?></a></th>
                                <th><a href="<?= e(buildQueryUrl(['sort' => 'service', 'dir' => ($sortCol === 'service' && $sortDir === 'ASC') ? 'DESC' : 'ASC', 'page' => 1], $search, $categorie, $statut, $sortCol, $sortDir, $page)) ?>">Service <?= sortIndicator('service', $sortCol, $sortDir) ?></a></th>
                                <th><a href="<?= e(buildQueryUrl(['sort' => 'statut', 'dir' => ($sortCol === 'statut' && $sortDir === 'ASC') ? 'DESC' : 'ASC', 'page' => 1], $search, $categorie, $statut, $sortCol, $sortDir, $page)) ?>">Statut <?= sortIndicator('statut', $sortCol, $sortDir) ?></a></th>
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
                                        <button type="button" class="row-title-btn js-detail-btn" data-record="<?= e($recordJson) ?>">
                                            <?= e((string) $a['designation']) ?>
                                        </button>
                                        <span class="sub-text"><?= e((string) $a['fabricant']) ?></span>
                                    </td>
                                    <td><?= e((string) $a['categorie']) ?></td>
                                    <td><?= e((string) $a['service']) ?></td>
                                    <td>
                                        <span class="status-badge <?= e(statusBadgeClass((string) $a['statut'])) ?>">
                                            <?= e((string) $a['statut']) ?>
                                        </span>
                                    </td>
                                    <td class="num mono" style="font-weight:600;"><?= number_format((float) $a['valeur'], 2, ',', ' ') ?> €</td>
                                    <td class="actions-col">
                                        <div class="row-actions">
                                            <a href="?edit=<?= (int) $a['id'] ?>" class="btn btn-sm btn-secondary js-edit-btn" data-record="<?= e($recordJson) ?>">Modifier</a>
                                            <button type="button" class="btn btn-sm btn-danger js-delete-btn" data-id="<?= (int) $a['id'] ?>" data-name="<?= e((string) $a['designation']) ?>" data-ref="<?= e((string) $a['reference']) ?>">Supprimer</button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="pagination-bar">
                    <span class="pagination-info"><?= $totalFiltered ?> résultat(s) · Page <?= $page ?> sur <?= $totalPages ?></span>
                    <?php if ($totalPages > 1): ?>
                        <div class="pagination-links">
                            <?php if ($page > 1): ?>
                                <a class="btn btn-sm btn-secondary" href="<?= e(buildQueryUrl(['page' => $page - 1], $search, $categorie, $statut, $sortCol, $sortDir, $page)) ?>">← Précédent</a>
                            <?php endif; ?>
                            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                                <a class="btn btn-sm <?= $p === $page ? 'btn-primary' : 'btn-secondary' ?>" href="<?= e(buildQueryUrl(['page' => $p], $search, $categorie, $statut, $sortCol, $sortDir, $page)) ?>"><?= $p ?></a>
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

<div class="modal-backdrop <?= $openCreateModal ? 'is-open' : '' ?>" id="createModal" role="dialog" aria-modal="true" aria-labelledby="createModalTitle">
    <div class="modal-card">
        <div class="modal-header">
            <h2 id="createModalTitle">Ajouter un équipement</h2>
            <button type="button" class="modal-close" data-close-modal="createModal" aria-label="Fermer">&times;</button>
        </div>

        <form action="actions/process.php" method="POST" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="action" value="create">

            <div class="modal-body">
                <div class="form-grid">
                    <div class="field">
                        <label for="add-designation">Désignation *</label>
                        <input type="text" id="add-designation" name="designation" required maxlength="160" placeholder="ex. MacBook Pro 14" value="<?= e((string) ($oldForm['designation'] ?? '')) ?>">
                        <?php if (!empty($formErrors['designation'])): ?><small class="field-error"><?= e($formErrors['designation']) ?></small><?php endif; ?>
                    </div>
                    <div class="field">
                        <label for="add-fabricant">Fabricant *</label>
                        <input type="text" id="add-fabricant" name="fabricant" required maxlength="100" placeholder="ex. Apple, Dell" value="<?= e((string) ($oldForm['fabricant'] ?? '')) ?>">
                        <?php if (!empty($formErrors['fabricant'])): ?><small class="field-error"><?= e($formErrors['fabricant']) ?></small><?php endif; ?>
                    </div>
                    <div class="field">
                        <label for="add-categorie">Catégorie *</label>
                        <select id="add-categorie" name="categorie" required>
                            <?php foreach (ASSET_CATEGORIES as $cat): ?>
                                <option value="<?= e($cat) ?>" <?= (($oldForm['categorie'] ?? 'Poste de travail') === $cat) ? 'selected' : '' ?>><?= e($cat) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field">
                        <label for="add-service">Service *</label>
                        <select id="add-service" name="service" required>
                            <?php foreach (ASSET_DEPARTMENTS as $dept): ?>
                                <option value="<?= e($dept) ?>" <?= (($oldForm['service'] ?? 'Ingénierie') === $dept) ? 'selected' : '' ?>><?= e($dept) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field">
                        <label for="add-statut">Statut *</label>
                        <select id="add-statut" name="statut" required>
                            <?php foreach (ASSET_STATUSES as $st): ?>
                                <option value="<?= e($st) ?>" <?= (($oldForm['statut'] ?? 'En service') === $st) ? 'selected' : '' ?>><?= e($st) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field">
                        <label for="add-date">Date d'acquisition *</label>
                        <input type="date" id="add-date" name="date_acquisition" required value="<?= e((string) ($oldForm['date_acquisition'] ?? date('Y-m-d'))) ?>">
                    </div>
                    <div class="field">
                        <label for="add-valeur">Valeur (€) *</label>
                        <input type="number" id="add-valeur" name="valeur" required min="0" step="0.01" value="<?= e((string) ($oldForm['valeur'] ?? '1250.00')) ?>">
                    </div>
                    <div class="field">
                        <label for="add-ref">Référence interne</label>
                        <input type="text" id="add-ref" name="reference" maxlength="28" placeholder="Auto si vide" value="<?= e((string) ($oldForm['reference'] ?? '')) ?>">
                    </div>
                </div>
                <div class="field">
                    <label for="add-notes">Notes</label>
                    <textarea id="add-notes" name="notes" rows="2" maxlength="1500"><?= e((string) ($oldForm['notes'] ?? '')) ?></textarea>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-close-modal="createModal">Annuler</button>
                <button type="submit" class="btn btn-primary">Enregistrer</button>
            </div>
        </form>
    </div>
</div>

<div class="modal-backdrop" id="detailModal" role="dialog" aria-modal="true" aria-labelledby="detailTitle">
    <div class="modal-card">
        <div class="modal-header">
            <div>
                <span class="ref-pill" id="detailRef">AST-REF</span>
                <h2 id="detailTitle" style="margin-top:.35rem;">Fiche équipement</h2>
            </div>
            <button type="button" class="modal-close" data-close-modal="detailModal" aria-label="Fermer">&times;</button>
        </div>
        <div class="modal-body">
            <dl class="detail-grid">
                <div><dt>Fabricant</dt><dd id="detailFabricant">—</dd></div>
                <div><dt>Catégorie</dt><dd id="detailCategorie">—</dd></div>
                <div><dt>Service</dt><dd id="detailService">—</dd></div>
                <div><dt>Statut</dt><dd id="detailStatut">—</dd></div>
                <div><dt>Date d'acquisition</dt><dd id="detailDate" class="mono">—</dd></div>
                <div><dt>Valeur</dt><dd id="detailValeur" class="mono">—</dd></div>
            </dl>
            <div class="detail-notes">
                <strong>Notes</strong>
                <p id="detailNotes">—</p>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-close-modal="detailModal">Fermer</button>
        </div>
    </div>
</div>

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
                    <div class="field"><label for="edit-designation">Désignation *</label><input type="text" id="edit-designation" name="designation" required value="<?= e((string) ($editRecord['designation'] ?? '')) ?>"></div>
                    <div class="field"><label for="edit-fabricant">Fabricant *</label><input type="text" id="edit-fabricant" name="fabricant" required value="<?= e((string) ($editRecord['fabricant'] ?? '')) ?>"></div>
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
                    <div class="field"><label for="edit-date">Date d'acquisition *</label><input type="date" id="edit-date" name="date_acquisition" required value="<?= e((string) ($editRecord['date_acquisition'] ?? '')) ?>"></div>
                    <div class="field"><label for="edit-valeur">Valeur (€) *</label><input type="number" id="edit-valeur" name="valeur" required min="0" step="0.01" value="<?= e((string) ($editRecord['valeur'] ?? '')) ?>"></div>
                    <div class="field"><label for="edit-ref">Référence interne *</label><input type="text" id="edit-ref" name="reference" required value="<?= e((string) ($editRecord['reference'] ?? '')) ?>"></div>
                </div>
                <div class="field"><label for="edit-notes">Notes</label><textarea id="edit-notes" name="notes" rows="2"><?= e((string) ($editRecord['notes'] ?? '')) ?></textarea></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-close-modal="editModal">Annuler</button>
                <button type="submit" class="btn btn-primary">Mettre à jour</button>
            </div>
        </form>
    </div>
</div>

<div class="modal-backdrop" id="deleteModal" role="dialog" aria-modal="true" aria-labelledby="deleteModalTitle">
    <div class="modal-card modal-card-sm">
        <div class="modal-header">
            <h2 id="deleteModalTitle">Confirmer la suppression</h2>
            <button type="button" class="modal-close" data-close-modal="deleteModal" aria-label="Fermer">&times;</button>
        </div>
        <div class="modal-body">
            <p style="margin:0; color:var(--text-secondary);">Confirmez-vous la suppression de <strong id="deleteTargetName" style="color:var(--text);">—</strong> ?</p>
        </div>
        <form action="actions/process.php" method="POST" class="modal-footer">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" id="delete-id" value="">
            <button type="button" class="btn btn-secondary" data-close-modal="deleteModal">Annuler</button>
            <button type="submit" class="btn btn-danger">Supprimer</button>
        </form>
    </div>
</div>

<?php renderWorkplaceFooter(); ?>
<script src="assets/js/app.js?v=6.0"></script>
</body>
</html>
