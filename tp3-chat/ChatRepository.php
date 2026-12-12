<?php
declare(strict_types=1);

require_once __DIR__ . '/../shared/db.php';

final class ChatRepository
{
    public const MAX_RECENT = 25;

    public function __construct(private readonly PDO $pdo)
    {
        $this->ensureTable();
    }

    public function getRecentMessages(int $limit = self::MAX_RECENT): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, pseudo, salon, message, created_at
             FROM (
                 SELECT id, pseudo, salon, message, created_at
                 FROM chat_messages
                 ORDER BY id DESC
                 LIMIT :limit
             ) AS recent
             ORDER BY id ASC'
        );
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function addMessage(string $pseudo, string $message, string $salon = 'Général'): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO chat_messages (pseudo, salon, message) VALUES (:pseudo, :salon, :message)'
        );
        $stmt->execute([
            ':pseudo'  => $pseudo,
            ':salon'   => $salon,
            ':message' => $message,
        ]);
    }

    public function countMessages(): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM chat_messages')->fetchColumn();
    }

    private function ensureTable(): void
    {
        $exists = $this->pdo->query("SHOW TABLES LIKE 'chat_messages'")->fetchColumn();
        if ($exists !== false) {
            return;
        }

        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS `chat_messages` (
              `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
              `pseudo` VARCHAR(40) NOT NULL,
              `salon` VARCHAR(40) NOT NULL DEFAULT 'Général',
              `message` VARCHAR(600) NOT NULL,
              `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $seed = [
            ['Nadia K.', 'Général', 'Bonjour l\'équipe, la maintenance réseau de la baie B2 est terminée.'],
            ['Youssef M.', 'Général', 'Parfait, les nouveaux postes MacBook Pro ont bien été rattachés au domaine.'],
            ['Sanaa B.', 'Général', 'Merci ! N\'hésitez pas à signaler ici toute demande urgente pour cet après-midi.'],
        ];

        $stmt = $this->pdo->prepare('INSERT INTO chat_messages (pseudo, salon, message) VALUES (:p, :s, :m)');
        foreach ($seed as $row) {
            $stmt->execute([':p' => $row[0], ':s' => $row[1], ':m' => $row[2]]);
        }
    }
}
