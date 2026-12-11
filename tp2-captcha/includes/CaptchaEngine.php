<?php
declare(strict_types=1);

/**
 * Moteur CAPTCHA Aegis Gate (TP 02)
 * - Génération aléatoire cryptographique (random_int)
 * - Deux modes : Code alphanumérique (sensible à la casse) & Calcul arithmétique
 * - Stockage sécurisé en $_SESSION avec expiration (TTL) et jeton anti-rejeu
 * - Rendu SVG vectoriel bruité généré côté serveur (sans dépendance GD requise)
 */
final class CaptchaEngine
{
    public const MODE_ALNUM = 'alnum';
    public const MODE_MATH  = 'math';
    public const TTL_SECONDS = 300; // 5 minutes

    private const SESSION_KEY = 'aegis_captcha';
    private const ALNUM_CHARS = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789';

    /**
     * Génère un nouveau défi CAPTCHA et le stocke dans $_SESSION.
     *
     * @return array{mode: string, display: string, answer: string, created_at: int, token: string}
     */
    public static function generate(string $mode = self::MODE_ALNUM): array
    {
        $mode = self::normalizeMode($mode);

        if ($mode === self::MODE_MATH) {
            [$display, $answer] = self::buildArithmeticChallenge();
        } else {
            $display = self::buildAlphanumericCode(6);
            $answer  = $display;
        }

        $challenge = [
            'mode'       => $mode,
            'display'    => $display,
            'answer'     => $answer,
            'created_at' => time(),
            'token'      => strtoupper(bin2hex(random_bytes(4))),
        ];

        $_SESSION[self::SESSION_KEY] = $challenge;

        return $challenge;
    }

    /**
     * Retourne le défi actif en session ou en génère un nouveau s'il est absent/expiré.
     */
    public static function getOrCreate(?string $requestedMode = null): array
    {
        $current = $_SESSION[self::SESSION_KEY] ?? null;

        if (is_array($current) && !self::isExpired($current)) {
            if ($requestedMode === null || self::normalizeMode($requestedMode) === $current['mode']) {
                return $current;
            }
        }

        return self::generate($requestedMode ?? ($current['mode'] ?? self::MODE_ALNUM));
    }

    /**
     * Vérifie strictement la réponse utilisateur avant tout traitement du formulaire.
     * En cas d'échec ou d'expiration, régénère immédiatement un nouveau défi en session.
     *
     * @return array{ok: bool, reason: string, mode: string}
     */
    public static function verify(string $userInput): array
    {
        $current = $_SESSION[self::SESSION_KEY] ?? null;

        if (!is_array($current) || empty($current['answer'])) {
            self::generate(self::MODE_ALNUM);
            return [
                'ok'     => false,
                'reason' => 'Aucun défi actif en session. Un nouveau code vient d\'être généré.',
                'mode'   => self::MODE_ALNUM,
            ];
        }

        $mode = (string) $current['mode'];

        if (self::isExpired($current)) {
            self::generate($mode);
            return [
                'ok'     => false,
                'reason' => 'Le défi CAPTCHA a expiré (délai de 5 minutes dépassé). Un nouveau code a été généré.',
                'mode'   => $mode,
            ];
        }

        $trimmedInput = trim($userInput);
        $expected     = (string) $current['answer'];

        // Comparaison stricte en temps constant (sensible à la casse pour alnum, valeur exacte pour math)
        if ($trimmedInput === '' || !hash_equals($expected, $trimmedInput)) {
            self::generate($mode);
            $detail = $mode === self::MODE_ALNUM
                ? 'Code CAPTCHA incorrect (attention à la casse majuscules/minuscules). Un nouveau code a été généré.'
                : 'Résultat arithmétique incorrect. Un nouveau calcul a été généré.';

            return [
                'ok'     => false,
                'reason' => $detail,
                'mode'   => $mode,
            ];
        }

        // Succès : invalidation immédiate pour bloquer toute réutilisation (anti-replay)
        unset($_SESSION[self::SESSION_KEY]);

        return [
            'ok'     => true,
            'reason' => 'Vérification humaine validée.',
            'mode'   => $mode,
        ];
    }

    public static function normalizeMode(string $mode): string
    {
        return $mode === self::MODE_MATH ? self::MODE_MATH : self::MODE_ALNUM;
    }

    public static function isExpired(array $challenge): bool
    {
        $createdAt = (int) ($challenge['created_at'] ?? 0);
        return (time() - $createdAt) > self::TTL_SECONDS;
    }

    public static function remainingSeconds(): int
    {
        $current = $_SESSION[self::SESSION_KEY] ?? null;
        if (!is_array($current)) {
            return 0;
        }
        return max(0, self::TTL_SECONDS - (time() - (int) ($current['created_at'] ?? 0)));
    }

    /**
     * Génère un code alphanumérique aléatoire sans caractères ambigus (0/O, 1/I/l).
     */
    private static function buildAlphanumericCode(int $length): string
    {
        $chars = self::ALNUM_CHARS;
        $maxIndex = strlen($chars) - 1;
        $code = '';

        for ($i = 0; $i < $length; $i++) {
            $code .= $chars[random_int(0, $maxIndex)];
        }

        return $code;
    }

    /**
     * Génère un calcul arithmétique aléatoire à résultat entier positif.
     *
     * @return array{0: string, 1: string}
     */
    private static function buildArithmeticChallenge(): array
    {
        $operators = ['+', '-', '×'];
        $op = $operators[random_int(0, 2)];

        if ($op === '+') {
            $a = random_int(11, 49);
            $b = random_int(7, 38);
            $result = $a + $b;
        } elseif ($op === '-') {
            $a = random_int(25, 68);
            $b = random_int(6, $a - 3);
            $result = $a - $b;
        } else {
            $a = random_int(3, 12);
            $b = random_int(3, 9);
            $result = $a * $b;
        }

        return [sprintf('%d %s %d = ?', $a, $op, $b), (string) $result];
    }

    /**
     * Construit le document SVG dynamique bruité du défi actif.
     */
    public static function renderSvg(array $challenge): string
    {
        $text = (string) $challenge['display'];
        $mode = (string) $challenge['mode'];

        $width  = 320;
        $height = 96;
        $palette = ['#93C5FD', '#E2E8F0', '#A5B4FC', '#6EE7B7', '#F8FAFC'];

        $svgParts = [];
        $svgParts[] = sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %d %d" width="%d" height="%d" role="img" aria-label="Défi de vérification CAPTCHA">',
            $width,
            $height,
            $width,
            $height
        );

        $svgParts[] = '<defs>
            <linearGradient id="bgGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                <stop offset="0%" stop-color="#0B1120"/>
                <stop offset="50%" stop-color="#131C35"/>
                <stop offset="100%" stop-color="#0F172A"/>
            </linearGradient>
            <pattern id="grid" width="16" height="16" patternUnits="userSpaceOnUse">
                <path d="M 16 0 L 0 0 0 16" fill="none" stroke="rgba(148,163,184,0.09)" stroke-width="1"/>
            </pattern>
        </defs>';

        $svgParts[] = sprintf('<rect width="%d" height="%d" rx="12" fill="url(#bgGrad)"/>', $width, $height);
        $svgParts[] = sprintf('<rect width="%d" height="%d" rx="12" fill="url(#grid)"/>', $width, $height);

        // Cercles lumineux subtils en arrière-plan
        for ($i = 0; $i < 3; $i++) {
            $cx = random_int(30, $width - 30);
            $cy = random_int(18, $height - 18);
            $r  = random_int(22, 48);
            $col = $palette[random_int(0, count($palette) - 1)];
            $svgParts[] = sprintf('<circle cx="%d" cy="%d" r="%d" fill="%s" opacity="0.06"/>', $cx, $cy, $r, $col);
        }

        // Courbes de Bézier de brouillage
        for ($i = 0; $i < 5; $i++) {
            $x1 = random_int(0, 40);
            $y1 = random_int(10, $height - 10);
            $cx1 = random_int(70, 150);
            $cy1 = random_int(4, $height - 4);
            $cx2 = random_int(170, 250);
            $cy2 = random_int(4, $height - 4);
            $x2 = random_int($width - 40, $width);
            $y2 = random_int(10, $height - 10);
            $col = $palette[random_int(0, count($palette) - 1)];
            $strokeW = (random_int(10, 18) / 10);
            $svgParts[] = sprintf(
                '<path d="M %d %d C %d %d, %d %d, %d %d" fill="none" stroke="%s" stroke-width="%.1f" opacity="0.28"/>',
                $x1, $y1, $cx1, $cy1, $cx2, $cy2, $x2, $y2, $col, $strokeW
            );
        }

        // Caractères du défi avec rotation, décalage vertical et taille variables
        $chars = preg_split('//u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $count = count($chars);
        $marginX = $mode === self::MODE_MATH ? 22 : 34;
        $usableWidth = $width - ($marginX * 2);
        $stepX = $count > 1 ? ($usableWidth / ($count - 1)) : 0;

        foreach ($chars as $idx => $ch) {
            if ($ch === ' ') {
                continue;
            }
            $x = (int) round($marginX + ($idx * $stepX) + random_int(-3, 3));
            $y = (int) round(($height / 2) + random_int(-6, 12));
            $angle = $mode === self::MODE_MATH ? random_int(-10, 10) : random_int(-20, 20);
            $fontSize = $mode === self::MODE_MATH ? random_int(23, 27) : random_int(27, 34);
            $col = $palette[random_int(0, count($palette) - 1)];
            $safeChar = htmlspecialchars($ch, ENT_QUOTES | ENT_XML1, 'UTF-8');

            $svgParts[] = sprintf(
                '<text x="%d" y="%d" fill="%s" font-family="monospace, sans-serif" font-size="%d" font-weight="700" text-anchor="middle" dominant-baseline="central" transform="rotate(%d %d %d)">%s</text>',
                $x,
                $y,
                $col,
                $fontSize,
                $angle,
                $x,
                $y,
                $safeChar
            );
        }

        // Points parasites au premier plan
        for ($i = 0; $i < 38; $i++) {
            $px = random_int(6, $width - 6);
            $py = random_int(6, $height - 6);
            $pr = random_int(1, 2);
            $col = $palette[random_int(0, count($palette) - 1)];
            $svgParts[] = sprintf('<circle cx="%d" cy="%d" r="%d" fill="%s" opacity="0.35"/>', $px, $py, $pr, $col);
        }

        // Ligne transversale fine de brouillage
        $ly1 = random_int(25, $height - 25);
        $ly2 = random_int(25, $height - 25);
        $svgParts[] = sprintf(
            '<line x1="12" y1="%d" x2="%d" y2="%d" stroke="rgba(226,232,240,0.22)" stroke-width="1.3" stroke-dasharray="6 4"/>',
            $ly1,
            $width - 12,
            $ly2
        );

        $svgParts[] = '</svg>';

        return implode("\n", $svgParts);
    }
}
