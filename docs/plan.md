# Plan de réalisation
| Étape | Critère de validation | État |
|---|---|---|
| 1. Audit | Dépôt, PDF, outils et base existante inspectés | Vérifié |
| 2. Base | Installation et migration sans perte, 11 articles, triggers opérationnels | Vérifié en base de recette |
| 3. Socle MVC | Entrée Apache publique, configuration PDO, routage et vues partagées | Implémenté |
| 4. Catalogue | Accueil et deux listes issues de MariaDB avec visuels locaux | Vérifié sous Apache |
| 5. Formulaire | Choix exclusif, quantité et aperçu réinitialisés en JavaScript | Implémenté |
| 6. Création | Validation, calcul exact, transaction, historique et accès par session | Implémenté |
| 7. Document | HTML, impression et téléchargement du même devis | Implémenté |
| 8. Revue | Accès aux fichiers, formulaires, navigation responsive et erreurs contrôlés | Revu, parcours en recette |
| 9. Recette | Résultats réels des tests consignés sur données isolées | 133 contrôles réussis |
| 10. Transmission | Installation reproductible et guide de soutenance en français | Documenté et vérifié |

## Point de départ
Branche main propre à fe262a2. Le README initial décrit un projet à réaliser, index.php est vide et les répertoires MVC contiennent des marqueurs Git. Le schéma comporte cinq tables InnoDB utf8mb4, quatre clés étrangères, deux clés primaires composites et deux triggers BEFORE. Les cinq tables étaient vides. Le délimiteur double point-virgule du script initial est valide et le script rétablit le point-virgule.

Lecture intégrale des trois PDF du dossier enseignant. Aucun fichier image ni objet image dans les PDF. Le sujet impose les quatre pages, le formulaire JavaScript, un article par devis et une proforma. Produits.pdf distingue les caractéristiques des conditions de retrait. Prestations.pdf précise les durées, les rendez-vous et les deux soins nécessitant un lavage extérieur préalable.

La demande étudiante ajoute notamment la persistance, la protection des coordonnées, l'impression, le PDF et les tests. Les prix HT et la TVA initiale de 20 % sont des hypothèses approuvées. Le choix technique porte sur un répertoire public limité, des montants en centimes et un accès aux devis par session.

Environnement constaté sous Windows dans C:/xampp : PHP 8.2.12 avec PDO MySQL, mbstring et DOM, MariaDB 10.4.32 sur le port 3306, Apache 2.4.58 installé, Composer 2.10.3. MariaDB fonctionnait, Apache XAMPP était arrêté.
