# NexusOps Suite — TP 01 (CRUD PHP/MySQL) & TP 02 (CAPTCHA $_SESSION)

Suite web professionnelle d'administration IT et de sécurité applicative regroupant **TP 01** et **TP 02** autour d'un design system unifié (*Light Executive SaaS* avec barre latérale fixe).

---

## Architecture & Liaison entre les deux TPs

1. **Autonomie complète** : `tp1-crud/` et `tp2-captcha/` fonctionnent chacun indépendamment pour l'évaluation.
2. **Synergie professionnelle** :
   - **TP 01 → TP 02 (« Bouclier TP 02 »)** : activable en un clic dans la barre d'actions du TP 01 pour imposer une vérification `CaptchaEngine` avant l'insertion en base.
   - **TP 02 → MySQL (`TicketStorage`)** : archive automatiquement les tickets validés dans la table `aegis_tickets` lorsque MySQL est disponible (repli transparent en session pure sinon).

---

## Structure du projet

```text
tp-php-mysql/
├── index.php                       # Tableau de bord & diagnostic PHP / PDO / MySQL
├── shared/suite.css                # Design system unifié NexusOps (Sidebar + composants)
├── Dockerfile                      # Image PHP 8.3 Apache + pdo_mysql
├── docker-compose.yml              # Stack PHP 8.3 + MySQL 8.0
├── tp1-crud/                       # TP 01 — Gestion du Parc Informatique
│   ├── src/AssetRepository.php     # Repository PDO (SELECT, INSERT, UPDATE, DELETE, pagination, export)
│   ├── config/database.php         # Connexion PDO sécurisée + auto-création de `actifs_it`
│   ├── database.sql                # Script SQL complet + jeu d'essai entreprise
│   ├── includes/helpers.php        # En-têtes HTTP, CSRF, XSS, validation, anti-CSV-injection
│   ├── actions/process.php         # Contrôleur CRUD + Export CSV + Toggle Bouclier TP 02
│   ├── assets/js/app.js
│   └── index.php
└── tp2-captcha/                    # TP 02 — Portail Support & Vérification CAPTCHA
    ├── includes/CaptchaEngine.php  # Génération random_int, $_SESSION, SVG vectoriel bruité
    ├── includes/TicketStorage.php  # Persistance MySQL optionnelle (`aegis_tickets`)
    ├── includes/helpers.php        # En-têtes HTTP, CSRF, XSS, rate-limit (15 s / 5 échecs), audit
    ├── captcha.php                 # Endpoint SVG sans cache + API JSON de rafraîchissement
    ├── assets/js/app.js
    └── index.php
```

---

## Lancement rapide (Docker)

```powershell
cd C:\Users\sanaa\.gemini\antigravity\scratch\tp-php-mysql
docker compose up -d --build
```

Puis ouvrez `http://localhost:8090` (faites `Ctrl + F5` si vous aviez déjà ouvert une version précédente en cache).
"# tp-php-mysql-EL-WAHIDI-Rkia" 
