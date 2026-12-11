<?php
declare(strict_types=1);

/**
 * Utilitaires de sécurité, validation, CSRF, export CSV et session pour TP 01 — NexusOps Assets.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
    ]);
}

function sendSecurityHeaders(): void
{
    if (headers_sent()) {
        return;
    }
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

const ASSET_CATEGORIES = [
    'Poste de travail',
    'Serveur & Réseau',
    'Licence Logicielle',
    'Périphérique',
    'Sécurité',
];

const ASSET_STATUSES = [
    'En service',
    'En maintenance',
    'En stock',
    'Retiré',
];

const ASSET_DEPARTMENTS = [
    'Ingénierie',
    'Infrastructure',
    'Design Produit',
    'Cybersécurité',
    'Data Science',
    'Direction',
    'Support Client',
];

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function sanitizeCsvCell(string $value): string
{
    if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
        return "'" . $value;
    }
    return $value;
}

function isAegisShieldEnabled(): bool
{
    return !empty($_SESSION['vv_aegis_shield']);
}

function setAegisShieldEnabled(bool $enabled): void
{
    $_SESSION['vv_aegis_shield'] = $enabled;
}

function getCsrfToken(): string
{
    if (empty($_SESSION['vv_csrf_token'])) {
        $_SESSION['vv_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['vv_csrf_token'];
}

function verifyCsrfToken(?string $token): bool
{
    if (!is_string($token) || empty($_SESSION['vv_csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['vv_csrf_token'], $token);
}

function setFlash(string $type, string $message): void
{
    $_SESSION['vv_flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

function consumeFlash(): ?array
{
    if (empty($_SESSION['vv_flash'])) {
        return null;
    }
    $flash = $_SESSION['vv_flash'];
    unset($_SESSION['vv_flash']);
    return $flash;
}

/**
 * Valide et nettoie les données d'un actif IT soumises par formulaire.
 *
 * @return array{data: array<string, mixed>, errors: array<string, string>}
 */
function validateAssetPayload(array $input): array
{
    $errors = [];

    $designation = trim((string) ($input['designation'] ?? ''));
    $fabricant   = trim((string) ($input['fabricant'] ?? ''));
    $categorie   = trim((string) ($input['categorie'] ?? ''));
    $service     = trim((string) ($input['service'] ?? 'Ingénierie'));
    $statut      = trim((string) ($input['statut'] ?? ''));
    $dateAcq     = trim((string) ($input['date_acquisition'] ?? date('Y-m-d')));
    $valeurRaw   = str_replace(',', '.', trim((string) ($input['valeur'] ?? '0')));
    $valeur      = filter_var($valeurRaw, FILTER_VALIDATE_FLOAT);
    $reference   = strtoupper(trim((string) ($input['reference'] ?? '')));
    $notes       = trim((string) ($input['notes'] ?? ''));

    if ($designation === '' || mb_strlen($designation) > 160) {
        $errors['designation'] = 'La désignation est requise (160 caractères max).';
    }

    if ($fabricant === '' || mb_strlen($fabricant) > 100) {
        $errors['fabricant'] = 'Le fabricant ou éditeur est requis (100 caractères max).';
    }

    if (!in_array($categorie, ASSET_CATEGORIES, true)) {
        $errors['categorie'] = 'Veuillez sélectionner une catégorie valide.';
    }

    if ($service === '' || mb_strlen($service) > 80) {
        $errors['service'] = 'Le service affectataire est requis.';
    }

    if (!in_array($statut, ASSET_STATUSES, true)) {
        $errors['statut'] = 'Veuillez sélectionner un statut valide.';
    }

    $dt = DateTime::createFromFormat('Y-m-d', $dateAcq);
    if (!$dt || $dt->format('Y-m-d') !== $dateAcq) {
        $errors['date_acquisition'] = 'Format de date invalide (AAAA-MM-JJ).';
    }

    if ($valeur === false || $valeur < 0 || $valeur > 9999999.99) {
        $errors['valeur'] = 'La valeur doit être un montant positif valide.';
    }

    if ($reference === '') {
        $reference = sprintf('AST-%s-%s', date('Y'), strtoupper(bin2hex(random_bytes(2))));
    } elseif (!preg_match('/^[A-Z0-9\-]{3,28}$/', $reference)) {
        $errors['reference'] = 'La référence doit contenir 3 à 28 caractères (A-Z, 0-9, tirets).';
    }

    if (mb_strlen($notes) > 1500) {
        $errors['notes'] = 'Les notes ne doivent pas dépasser 1500 caractères.';
    }

    return [
        'data' => [
            'reference'        => $reference,
            'designation'      => $designation,
            'fabricant'        => $fabricant,
            'categorie'        => $categorie,
            'service'          => $service,
            'statut'           => $statut,
            'date_acquisition' => $dateAcq,
            'valeur'           => $valeur !== false ? round((float) $valeur, 2) : 0.0,
            'notes'            => $notes,
        ],
        'errors' => $errors,
    ];
}

function statusBadgeClass(string $statut): string
{
    return match ($statut) {
        'En service'     => 'st-active',
        'En maintenance' => 'st-maint',
        'En stock'       => 'st-stock',
        default          => 'st-retired',
    };
}
