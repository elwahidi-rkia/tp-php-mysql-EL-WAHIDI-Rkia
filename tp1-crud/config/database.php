<?php
declare(strict_types=1);

/**
 * Configuration et connexion PDO sécurisée pour TP 01 — NexusOps Assets.
 * Compatible XAMPP / Laragon / WAMP et Docker (variables d'environnement).
 */

define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'tp1_vinylvault');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') !== false ? (string) getenv('DB_PASS') : '');
define('DB_CHARSET', 'utf8mb4');

/**
 * Retourne une instance PDO unique et initialise automatiquement la table `actifs_it` si absente.
 */
function getPDO(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_PORT,
        DB_NAME,
        DB_CHARSET
    );

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        ensureSchemaExists($pdo);
        return $pdo;
    } catch (PDOException $e) {
        if ((int) ($e->errorInfo[1] ?? 0) === 1049) {
            $serverDsn = sprintf('mysql:host=%s;port=%s;charset=%s', DB_HOST, DB_PORT, DB_CHARSET);
            $bootstrapPdo = new PDO($serverDsn, DB_USER, DB_PASS, $options);
            $bootstrapPdo->exec(sprintf(
                'CREATE DATABASE IF NOT EXISTS `%s` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci',
                str_replace('`', '``', DB_NAME)
            ));

            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
            ensureSchemaExists($pdo);
            return $pdo;
        }

        throw $e;
    }
}

function ensureSchemaExists(PDO $pdo): void
{
    $tableCheck = $pdo->query("SHOW TABLES LIKE 'actifs_it'");
    if ($tableCheck->fetchColumn() !== false) {
        return;
    }

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `actifs_it` (
          `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
          `reference` VARCHAR(28) NOT NULL,
          `designation` VARCHAR(160) NOT NULL,
          `fabricant` VARCHAR(100) NOT NULL,
          `categorie` ENUM('Poste de travail', 'Serveur & Réseau', 'Licence Logicielle', 'Périphérique', 'Sécurité') NOT NULL DEFAULT 'Poste de travail',
          `service` VARCHAR(80) NOT NULL DEFAULT 'Ingénierie',
          `statut` ENUM('En service', 'En maintenance', 'En stock', 'Retiré') NOT NULL DEFAULT 'En service',
          `date_acquisition` DATE NOT NULL,
          `valeur` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
          `notes` TEXT NULL,
          `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
          `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`),
          UNIQUE KEY `uniq_reference` (`reference`),
          INDEX `idx_categorie` (`categorie`),
          INDEX `idx_statut` (`statut`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $samples = [
        ['AST-2026-001', 'MacBook Pro 16" M3 Max (64 Go)', 'Apple', 'Poste de travail', 'Ingénierie', 'En service', '2026-01-15', 4290.00, 'Poste principal équipe Architecture Backend. Garantie AppleCare+ 3 ans.'],
        ['AST-2026-002', 'Serveur PowerEdge R750 Rack 2U', 'Dell Technologies', 'Serveur & Réseau', 'Infrastructure', 'En service', '2025-11-04', 8950.00, 'Nœud de virtualisation cluster production — Baie B2 Datacenter.'],
        ['AST-2026-003', 'Suite Figma Organization (25 sièges)', 'Figma Inc.', 'Licence Logicielle', 'Design Produit', 'En service', '2026-02-01', 11250.00, 'Renouvellement annuel facturation entreprise, SSO SAML activé.'],
        ['AST-2026-004', 'Commutateur Catalyst 9300-48P PoE+', 'Cisco', 'Serveur & Réseau', 'Infrastructure', 'En maintenance', '2025-06-20', 5400.00, 'Mise à jour firmware IOS-XE planifiée ce week-end.'],
        ['AST-2026-005', 'Écran UltraSharp 32" 6K Thunderbolt', 'Dell Technologies', 'Périphérique', 'Design Produit', 'En stock', '2026-03-10', 2190.00, 'Unité neuve en réserve pour la prochaine intégration.'],
        ['AST-2026-006', 'Pare-feu FortiGate 100F Next-Gen', 'Fortinet', 'Sécurité', 'Cybersécurité', 'En service', '2025-09-12', 3680.00, 'Passerelle VPN SSL & inspection IPS active sur le site principal.'],
        ['AST-2026-007', 'Station ZBook Fury 16 G10 RTX', 'HP Inc.', 'Poste de travail', 'Data Science', 'En service', '2026-01-28', 3850.00, 'Calcul local ML et conteneurs Docker GPU.'],
        ['AST-2025-008', 'Pack JetBrains All Products (15 postes)', 'JetBrains', 'Licence Logicielle', 'Ingénierie', 'En service', '2025-12-05', 4485.00, 'Licences PhpStorm, DataGrip et IntelliJ IDEA.'],
    ];

    $stmt = $pdo->prepare(
        'INSERT INTO actifs_it (reference, designation, fabricant, categorie, service, statut, date_acquisition, valeur, notes)
         VALUES (:ref, :designation, :fabricant, :categorie, :service, :statut, :date_acq, :valeur, :notes)'
    );

    foreach ($samples as $row) {
        $stmt->execute([
            ':ref'         => $row[0],
            ':designation' => $row[1],
            ':fabricant'   => $row[2],
            ':categorie'   => $row[3],
            ':service'     => $row[4],
            ':statut'      => $row[5],
            ':date_acq'    => $row[6],
            ':valeur'      => $row[7],
            ':notes'       => $row[8],
        ]);
    }
}
