<?php
declare(strict_types=1);

/**
 * Pont de persistance optionnel vers MySQL pour TP 02 — Aegis Gate.
 * Si MySQL est actif, archive les soumissions validées dans `aegis_tickets` (base `tp1_vinylvault`).
 * Si MySQL est indisponible, TP 02 reste 100 % fonctionnel en mode session pure.
 */
final class TicketStorage
{
    public static function saveTicket(array $ticket): bool
    {
        $pdo = self::tryConnect();
        if (!$pdo) {
            return false;
        }

        $stmt = $pdo->prepare(
            'INSERT INTO aegis_tickets (ticket_ref, nom, email, categorie, message, mode_captcha)
             VALUES (:ref, :nom, :email, :categorie, :message, :mode)'
        );

        return $stmt->execute([
            ':ref'       => $ticket['ticket_id'],
            ':nom'       => $ticket['nom'],
            ':email'     => $ticket['email'],
            ':categorie' => $ticket['categorie'],
            ':message'   => $ticket['message'],
            ':mode'      => $ticket['mode'],
        ]);
    }

    /**
     * @return array{connected: bool, tickets: array<int, array<string, mixed>>}
     */
    public static function getRecentTickets(int $limit = 5): array
    {
        $pdo = self::tryConnect();
        if (!$pdo) {
            return ['connected' => false, 'tickets' => []];
        }

        $stmt = $pdo->prepare('SELECT * FROM aegis_tickets ORDER BY id DESC LIMIT :limit');
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'connected' => true,
            'tickets'   => $stmt->fetchAll(),
        ];
    }

    private static function tryConnect(): ?PDO
    {
        static $cachedPdo = null;
        static $attempted = false;

        if ($attempted) {
            return $cachedPdo;
        }
        $attempted = true;

        $host = getenv('DB_HOST') ?: '127.0.0.1';
        $port = getenv('DB_PORT') ?: '3306';
        $db   = getenv('DB_NAME') ?: 'tp1_vinylvault';
        $user = getenv('DB_USER') ?: 'root';
        $pass = getenv('DB_PASS') !== false ? (string) getenv('DB_PASS') : '';

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_TIMEOUT            => 2,
        ];

        try {
            $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $db);
            $pdo = new PDO($dsn, $user, $pass, $options);
        } catch (PDOException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1049) {
                try {
                    $serverDsn = sprintf('mysql:host=%s;port=%s;charset=utf8mb4', $host, $port);
                    $boot = new PDO($serverDsn, $user, $pass, $options);
                    $boot->exec(sprintf(
                        'CREATE DATABASE IF NOT EXISTS `%s` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci',
                        str_replace('`', '``', $db)
                    ));
                    $pdo = new PDO(sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $db), $user, $pass, $options);
                } catch (PDOException) {
                    return null;
                }
            } else {
                return null;
            }
        }

        try {
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `aegis_tickets` (
                  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                  `ticket_ref` VARCHAR(20) NOT NULL,
                  `nom` VARCHAR(120) NOT NULL,
                  `email` VARCHAR(160) NOT NULL,
                  `categorie` VARCHAR(80) NOT NULL,
                  `message` TEXT NOT NULL,
                  `mode_captcha` VARCHAR(16) NOT NULL,
                  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                  PRIMARY KEY (`id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
            $cachedPdo = $pdo;
        } catch (PDOException) {
            return null;
        }

        return $cachedPdo;
    }
}
