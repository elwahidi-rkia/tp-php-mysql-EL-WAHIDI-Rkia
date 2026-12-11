<?php
declare(strict_types=1);

/**
 * Contrôleur CRUD (INSERT, UPDATE, DELETE) + Export CSV & Pont Bouclier Aegis (TP 02).
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../src/AssetRepository.php';
require_once __DIR__ . '/../../tp2-captcha/includes/CaptchaEngine.php';

sendSecurityHeaders();

if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['action'] ?? '') === 'export_csv') {
    try {
        $pdo = getPDO();
        $repo = new AssetRepository($pdo);
        $rows = $repo->findAllForExport(
            trim((string) ($_GET['q'] ?? '')),
            trim((string) ($_GET['categorie'] ?? '')),
            trim((string) ($_GET['statut'] ?? '')),
            (string) ($_GET['sort'] ?? 'created_at'),
            (string) ($_GET['dir'] ?? 'DESC')
        );

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="nexusops-actifs-' . date('Ymd-His') . '.csv"');
        header('Cache-Control: no-store');

        $out = fopen('php://output', 'wb');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Référence', 'Désignation', 'Fabricant', 'Catégorie', 'Service', 'Statut', 'Date acquisition', 'Valeur (€)', 'Notes'], ';');

        foreach ($rows as $r) {
            fputcsv($out, [
                sanitizeCsvCell((string) $r['reference']),
                sanitizeCsvCell((string) $r['designation']),
                sanitizeCsvCell((string) $r['fabricant']),
                sanitizeCsvCell((string) $r['categorie']),
                sanitizeCsvCell((string) $r['service']),
                sanitizeCsvCell((string) $r['statut']),
                sanitizeCsvCell((string) $r['date_acquisition']),
                number_format((float) $r['valeur'], 2, ',', ''),
                sanitizeCsvCell((string) ($r['notes'] ?? '')),
            ], ';');
        }
        fclose($out);
        exit;
    } catch (PDOException) {
        setFlash('error', 'Impossible de générer l\'export CSV pour le moment.');
        header('Location: ../index.php');
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php');
    exit;
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    setFlash('error', 'Jeton de sécurité invalide ou expiré. Veuillez réessayer.');
    header('Location: ../index.php');
    exit;
}

$action = (string) ($_POST['action'] ?? '');

if ($action === 'toggle_shield') {
    $nextState = !isAegisShieldEnabled();
    setAegisShieldEnabled($nextState);
    if ($nextState) {
        CaptchaEngine::generate(CaptchaEngine::MODE_ALNUM);
        setFlash('success', 'Vérification renforcée activée : un contrôle anti-robot est désormais requis lors de l\'ajout.');
    } else {
        setFlash('info', 'Vérification renforcée désactivée : mode saisie rapide rétabli.');
    }
    header('Location: ../index.php');
    exit;
}

try {
    $pdo  = getPDO();
    $repo = new AssetRepository($pdo);

    switch ($action) {
        case 'create':
            if (isAegisShieldEnabled()) {
                $captchaCheck = CaptchaEngine::verify((string) ($_POST['captcha_answer'] ?? ''));
                if (!$captchaCheck['ok']) {
                    $_SESSION['vv_old_form'] = $_POST;
                    $_SESSION['vv_form_errors'] = ['captcha_answer' => $captchaCheck['reason']];
                    setFlash('error', 'Vérification anti-robot échouée : ' . $captchaCheck['reason']);
                    header('Location: ../index.php?open_create=1');
                    exit;
                }
            }

            $validated = validateAssetPayload($_POST);
            if (!empty($validated['errors'])) {
                $_SESSION['vv_old_form'] = $_POST;
                $_SESSION['vv_form_errors'] = $validated['errors'];
                setFlash('error', 'Impossible d\'enregistrer l\'actif : veuillez corriger les champs signalés.');
                header('Location: ../index.php?open_create=1');
                exit;
            }

            $d = $validated['data'];
            $repo->create($d);

            if (isAegisShieldEnabled()) {
                CaptchaEngine::generate(CaptchaEngine::MODE_ALNUM);
            }

            setFlash('success', sprintf('L\'équipement « %s » (%s) a été ajouté au parc.', $d['designation'], $d['reference']));
            break;

        case 'update':
            $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
            if ($id === false || $id <= 0) {
                setFlash('error', 'Identifiant invalide pour la mise à jour.');
                break;
            }

            $validated = validateAssetPayload($_POST);
            if (!empty($validated['errors'])) {
                setFlash('error', implode(' ', $validated['errors']));
                header('Location: ../index.php?edit=' . $id);
                exit;
            }

            $d = $validated['data'];
            $repo->update($id, $d);

            setFlash('success', sprintf('La fiche « %s » (%s) a été mise à jour.', $d['designation'], $d['reference']));
            break;

        case 'delete':
            $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
            if ($id === false || $id <= 0) {
                setFlash('error', 'Identifiant invalide pour la suppression.');
                break;
            }

            $target = $repo->findById($id);
            if (!$target) {
                setFlash('error', 'Équipement introuvable ou déjà supprimé.');
                break;
            }

            $repo->delete($id);
            setFlash('success', sprintf('L\'actif « %s » (%s) a été supprimé du registre.', $target['designation'], $target['reference']));
            break;

        default:
            setFlash('error', 'Action non reconnue.');
            break;
    }
} catch (PDOException $e) {
    if ((string) $e->getCode() === '23000') {
        setFlash('error', 'Cette référence interne existe déjà. Veuillez saisir une référence unique.');
    } else {
        setFlash('error', 'Erreur base de données lors de l\'opération demandée.');
    }
}

header('Location: ../index.php');
exit;
