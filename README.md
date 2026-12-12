# Helios Ops — Plateforme complète (TP 01 à TP 06)

Plateforme web professionnelle unifiant l'ensemble des 6 ateliers PHP & MySQL dans une interface épurée sans mentions techniques apparentes :

1. **Tableau de bord** (`index.php`) : vue d'ensemble, indicateurs clés, répartition par catégorie et accès rapides.
2. **TP 01 — Parc & Équipements** (`tp1-crud/`) : gestion complète CRUD (`INSERT`, `SELECT`, `UPDATE`, `DELETE` via requêtes préparées PDO), recherche multicritère, filtres, tri, pagination, fiche détaillée, export CSV et vérification optionnelle.
3. **TP 02 — Portail Assistance** (`tp2-captcha/`) : formulaire protégé par CAPTCHA serveur (`$_SESSION`), double mode alphanumérique (sensible à la casse) / calcul arithmétique, rafraîchissement instantané, renouvellement en cas d'échec, pause anti-bruteforce et archivage MySQL.
4. **TP 03 — Messagerie Équipe** (`tp3-chat/`) : salon en direct avec choix du pseudonyme, publication `POST`, horodatage, historique limité aux 25 messages les plus récents et actualisation automatique/manuelle.
5. **TP 04 — Création de Compte** (`tp4-formulaire/`) : formulaire d'inscription avec validation rigoureuse (`preg_match`, `filter_var`, `filter_input`), erreurs ciblées, conservation des champs valides et récapitulatif sécurisé (`htmlspecialchars`).
6. **TP 05 — Espace Membre** (`tp5-session/`) : authentification avec mots de passe hachés (`password_verify`), redirection automatique des visiteurs non connectés, profil personnalisé et déconnexion détruisant la session (`session_unset`, `session_destroy`).
7. **TP 06 — Coffre Documents** (`tp6-upload/`) : téléversement sécurisé (`enctype="multipart/form-data"`, `$_FILES`, `move_uploaded_file`), contrôle d'extension, type MIME réel (`finfo`) et taille max (5 Mo), renommage unique, gestion des erreurs d'envoi, galerie avec aperçu/téléchargement et suppression.

## Accès local

Ouvrez `http://localhost:8090` (rechargez avec `Ctrl + F5` si besoin).
