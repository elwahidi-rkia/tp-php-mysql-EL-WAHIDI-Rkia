-- ============================================================================
-- TP 01 — CRUD PHP & MySQL : NexusOps Assets (Gestion de Parc Informatique)
-- Base de données : tp1_vinylvault
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `tp1_vinylvault`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `tp1_vinylvault`;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `actifs_it` (`reference`, `designation`, `fabricant`, `categorie`, `service`, `statut`, `date_acquisition`, `valeur`, `notes`)
VALUES
  ('AST-2026-001', 'MacBook Pro 16" M3 Max (64 Go)', 'Apple', 'Poste de travail', 'Ingénierie', 'En service', '2026-01-15', 4290.00, 'Poste principal équipe Architecture Backend. Garantie AppleCare+ 3 ans.'),
  ('AST-2026-002', 'Serveur PowerEdge R750 Rack 2U', 'Dell Technologies', 'Serveur & Réseau', 'Infrastructure', 'En service', '2025-11-04', 8950.00, 'Nœud de virtualisation cluster production — Baie B2 Datacenter.'),
  ('AST-2026-003', 'Suite Figma Organization (25 sièges)', 'Figma Inc.', 'Licence Logicielle', 'Design Produit', 'En service', '2026-02-01', 11250.00, 'Renouvellement annuel facturation entreprise, SSO SAML activé.'),
  ('AST-2026-004', 'Commutateur Catalyst 9300-48P PoE+', 'Cisco', 'Serveur & Réseau', 'Infrastructure', 'En maintenance', '2025-06-20', 5400.00, 'Mise à jour firmware IOS-XE planifiée ce week-end.'),
  ('AST-2026-005', 'Écran UltraSharp 32" 6K Thunderbolt', 'Dell Technologies', 'Périphérique', 'Design Produit', 'En stock', '2026-03-10', 2190.00, 'Unité neuve en réserve pour la prochaine intégration.'),
  ('AST-2026-006', 'Pare-feu FortiGate 100F Next-Gen', 'Fortinet', 'Sécurité', 'Cybersécurité', 'En service', '2025-09-12', 3680.00, 'Passerelle VPN SSL & inspection IPS active sur le site principal.'),
  ('AST-2026-007', 'Station ZBook Fury 16 G10 RTX', 'HP Inc.', 'Poste de travail', 'Data Science', 'En service', '2026-01-28', 3850.00, 'Calcul local ML et conteneurs Docker GPU.'),
  ('AST-2025-008', 'Pack JetBrains All Products (15 postes)', 'JetBrains', 'Licence Logicielle', 'Ingénierie', 'En service', '2025-12-05', 4485.00, 'Licences PhpStorm, DataGrip et IntelliJ IDEA.');
