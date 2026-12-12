<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

final class UserRepository
{
    public function __construct(private readonly PDO $pdo)
    {
        $this->ensureTable();
    }

    public function findByLogin(string $login): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, nom_complet, identifiant, email, service, role_poste, mot_de_passe, created_at
             FROM utilisateurs
             WHERE email = :login_email OR identifiant = :login_id
             LIMIT 1'
        );
        $stmt->execute([
            ':login_email' => $login,
            ':login_id'    => $login,
        ]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function existsByEmailOrUsername(string $email, string $username): ?string
    {
        $stmt = $this->pdo->prepare(
            'SELECT email, identifiant FROM utilisateurs WHERE email = :email OR identifiant = :id LIMIT 1'
        );
        $stmt->execute([':email' => $email, ':id' => $username]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        if (strcasecmp((string) $row['email'], $email) === 0) {
            return 'email';
        }
        return 'identifiant';
    }

    public function createUser(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO utilisateurs (nom_complet, identifiant, email, service, role_poste, mot_de_passe)
             VALUES (:nom, :identifiant, :email, :service, :role, :hash)'
        );
        $stmt->execute([
            ':nom'         => $data['nom_complet'],
            ':identifiant' => $data['identifiant'],
            ':email'       => $data['email'],
            ':service'     => $data['service'],
            ':role'        => $data['role_poste'],
            ':hash'        => password_hash($data['password'], PASSWORD_DEFAULT),
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function countUsers(): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM utilisateurs')->fetchColumn();
    }

    private function ensureTable(): void
    {
        $exists = $this->pdo->query("SHOW TABLES LIKE 'utilisateurs'")->fetchColumn();
        if ($exists !== false) {
            return;
        }

        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS `utilisateurs` (
              `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
              `nom_complet` VARCHAR(120) NOT NULL,
              `identifiant` VARCHAR(40) NOT NULL,
              `email` VARCHAR(160) NOT NULL,
              `service` VARCHAR(80) NOT NULL DEFAULT 'Ingénierie',
              `role_poste` VARCHAR(80) NOT NULL DEFAULT 'Collaborateur',
              `mot_de_passe` VARCHAR(255) NOT NULL,
              `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              UNIQUE KEY `uniq_email` (`email`),
              UNIQUE KEY `uniq_identifiant` (`identifiant`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $defaults = [
            ['Nadia El Idrissi', 'admin.dsi', 'admin@helios.fr', 'Direction IT', 'Responsable Systèmes', 'Helios@2026'],
            ['Sanaa Benali', 'sanaa.b', 'sanaa@helios.fr', 'Ingénierie', 'Ingénieure Web', 'Sanaa@2026'],
        ];

        $stmt = $this->pdo->prepare(
            'INSERT INTO utilisateurs (nom_complet, identifiant, email, service, role_poste, mot_de_passe)
             VALUES (:nom, :id, :email, :service, :role, :hash)'
        );

        foreach ($defaults as $u) {
            $stmt->execute([
                ':nom'     => $u[0],
                ':id'      => $u[1],
                ':email'   => $u[2],
                ':service' => $u[3],
                ':role'    => $u[4],
                ':hash'    => password_hash($u[5], PASSWORD_DEFAULT),
            ]);
        }
    }
}
