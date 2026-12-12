<?php
declare(strict_types=1);

require_once __DIR__ . '/../shared/db.php';

final class DocumentRepository
{
    public const MAX_FILE_SIZE = 5242880;

    public const ALLOWED_TYPES = [
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png'  => 'image/png',
        'webp' => 'image/webp',
        'gif'  => 'image/gif',
        'pdf'  => 'application/pdf',
        'txt'  => 'text/plain',
        'csv'  => 'text/csv',
    ];

    public function __construct(private readonly PDO $pdo)
    {
        $this->ensureTable();
    }

    public function getAll(): array
    {
        return $this->pdo->query('SELECT * FROM documents_upload ORDER BY id DESC')->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM documents_upload WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO documents_upload (nom_original, nom_stocke, extension, mime_type, taille_octets)
             VALUES (:orig, :stored, :ext, :mime, :size)'
        );
        $stmt->execute([
            ':orig'   => $data['nom_original'],
            ':stored' => $data['nom_stocke'],
            ':ext'    => $data['extension'],
            ':mime'   => $data['mime_type'],
            ':size'   => $data['taille_octets'],
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM documents_upload WHERE id = :id');
        return $stmt->execute([':id' => $id]);
    }

    public function getStats(): array
    {
        $row = $this->pdo->query(
            'SELECT COUNT(*) AS total, COALESCE(SUM(taille_octets), 0) AS total_bytes FROM documents_upload'
        )->fetch();

        return [
            'total'       => (int) ($row['total'] ?? 0),
            'total_bytes' => (int) ($row['total_bytes'] ?? 0),
        ];
    }

    private function ensureTable(): void
    {
        $exists = $this->pdo->query("SHOW TABLES LIKE 'documents_upload'")->fetchColumn();
        if ($exists !== false) {
            return;
        }

        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS `documents_upload` (
              `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
              `nom_original` VARCHAR(180) NOT NULL,
              `nom_stocke` VARCHAR(100) NOT NULL,
              `extension` VARCHAR(12) NOT NULL,
              `mime_type` VARCHAR(80) NOT NULL,
              `taille_octets` INT UNSIGNED NOT NULL,
              `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              UNIQUE KEY `uniq_nom_stocke` (`nom_stocke`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    }
}
