<?php
declare(strict_types=1);

/**
 * Utilitaires de session, en-têtes HTTP, XSS, CSRF, rate-limiting et audit pour TP 02 — Aegis Gate.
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

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function getCsrfToken(): string
{
    if (empty($_SESSION['aegis_csrf'])) {
        $_SESSION['aegis_csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['aegis_csrf'];
}

function verifyCsrfToken(?string $token): bool
{
    if (!is_string($token) || empty($_SESSION['aegis_csrf'])) {
        return false;
    }

    return hash_equals($_SESSION['aegis_csrf'], $token);
}

/**
 * Initialise ou retourne les compteurs de télémétrie en session.
 *
 * @return array{passed: int, blocked: int, refreshed: int, consecutive_fails: int}
 */
function getSecurityStats(): array
{
    if (!isset($_SESSION['aegis_stats'])) {
        $_SESSION['aegis_stats'] = [
            'passed'            => 0,
            'blocked'           => 0,
            'refreshed'         => 0,
            'consecutive_fails' => 0,
        ];
    }

    return $_SESSION['aegis_stats'];
}

function incrementSecurityStat(string $metric): void
{
    getSecurityStats();
    if (isset($_SESSION['aegis_stats'][$metric])) {
        $_SESSION['aegis_stats'][$metric]++;
    }
}

function registerCaptchaFailure(): int
{
    getSecurityStats();
    $_SESSION['aegis_stats']['blocked']++;
    $_SESSION['aegis_stats']['consecutive_fails']++;

    // Après 5 échecs consécutifs, temporisation anti-bruteforce de 15 secondes
    if ($_SESSION['aegis_stats']['consecutive_fails'] >= 5) {
        $_SESSION['aegis_lockout_until'] = time() + 15;
        $_SESSION['aegis_stats']['consecutive_fails'] = 0;
        return 15;
    }

    return 0;
}

function registerCaptchaSuccess(): void
{
    getSecurityStats();
    $_SESSION['aegis_stats']['passed']++;
    $_SESSION['aegis_stats']['consecutive_fails'] = 0;
    unset($_SESSION['aegis_lockout_until']);
}

function getLockoutRemainingSeconds(): int
{
    $until = (int) ($_SESSION['aegis_lockout_until'] ?? 0);
    $diff = $until - time();
    if ($diff <= 0) {
        unset($_SESSION['aegis_lockout_until']);
        return 0;
    }
    return $diff;
}

function recordAuditEvent(string $status, string $label, string $detail): void
{
    if (!isset($_SESSION['aegis_audit']) || !is_array($_SESSION['aegis_audit'])) {
        $_SESSION['aegis_audit'] = [];
    }

    array_unshift($_SESSION['aegis_audit'], [
        'time'   => date('H:i:s'),
        'status' => $status,
        'label'  => $label,
        'detail' => $detail,
    ]);

    $_SESSION['aegis_audit'] = array_slice($_SESSION['aegis_audit'], 0, 8);
}

function getAuditLog(): array
{
    return $_SESSION['aegis_audit'] ?? [];
}
