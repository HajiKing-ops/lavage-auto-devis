# Lavage Auto — Générateur de devis

Projet de BTS SIO, option SLAM. Une entreprise de lavage automobile souhaite présenter ses services et ses produits et permettre à un client d’établir un devis proforma. L’application fonctionne en français sur le poste XAMPP. Les quatre pages et le téléchargement PDF ont été vérifiés sous Apache.

## Parcours client

Depuis l’accueil, **Nos prestations** ouvre les cinq soins en atelier et **Nos produits** présente les six articles d’entretien. Les fiches proviennent de MariaDB. Elles affichent les caractéristiques, le prix HT et les conditions du catalogue.

**Faire un devis** demande les coordonnées et le choix d’un seul article. Pour un produit, la quantité est obligatoire. Pour une prestation, le calcul porte sur une unité. Le récapitulatif évolue pendant la saisie. **Établir le devis** confirme l’enregistrement puis ouvre une page avec référence, date, conditions et montants. Le client peut imprimer le document ou choisir **Télécharger le PDF** dans la même session.

## Lancer sur le poste existant

1. Dans le panneau de contrôle XAMPP, démarrer **MySQL** s’il est arrêté.
2. Ouvrir PowerShell et exécuter les commandes suivantes. Le catalogue est déjà installé sur ce poste.

```powershell
Set-Location -LiteralPath 'C:\Users\r.salamzada\Desktop\lavageAuto\lavage-auto-devis'
composer install
powershell -NoProfile -ExecutionPolicy Bypass -File .\demarrer.ps1
```

Ouvrir [Lavage Auto en local](http://127.0.0.1:8085/). Le script lance Apache depuis XAMPP au premier plan sur la boucle locale. Il utilise le répertoire `Public/` comme racine HTTP. Ctrl+C arrête cette instance. Si elle est déjà démarrée, ouvrir directement le lien. Le paramètre `-Port 8087` permet de choisir un autre port.

## Installer sur un autre poste Windows

Installer XAMPP avec PHP 8.2 **64 bits**, Apache 2.4 et MariaDB compatible 10.4. Installer Git et Composer pour Windows en sélectionnant le PHP de XAMPP pendant l’installation de Composer. Dans un nouveau PowerShell, vérifier les exécutables et les extensions.

```powershell
Get-Command php,composer
php -v
php -m
composer --version
```

Dans le dossier du dépôt, exécuter `composer install` puis `composer check-platform-reqs`. Composer utilise le verrou de versions et installe Dompdf dans `vendor/`. Le projet utilise PDO MySQL, DOM, mbstring et iconv. Les tests HTTP utilisent aussi l’extension cURL. Le script de démarrage accepte par exemple `-Xampp 'D:\xampp'` pour une autre installation.

### Installer la base

Démarrer MySQL dans XAMPP. Depuis la racine du dépôt, ces commandes créent la base si nécessaire, conservent les tables existantes et importent les fichiers en UTF-8. Les commandes `source` sont interprétées par le client MariaDB, qui comprend aussi `DELIMITER`.

```powershell
$mysql = 'C:\xampp\mysql\bin\mysql.exe'
& $mysql -u root -e "CREATE DATABASE IF NOT EXISTS lavageauto CHARACTER SET utf8mb4"
foreach ($script in 'schema','migration_001','seed') {
    & $mysql -u root --default-character-set=utf8mb4 lavageauto -e "source Database/$script.sql"
    if ($LASTEXITCODE) { throw "Échec de $script" }
}
& $mysql -u root lavageauto -e "SHOW TABLES; SHOW TRIGGERS; SELECT COUNT(*) FROM produit; SELECT COUNT(*) FROM prestation;"
```

Une base neuve doit contenir six produits et cinq prestations. Les noms déjà présents sont conservés au réimport. Si une contrainte refuse des données historiques lors de la migration, examiner les valeurs avant toute correction. La migration peut être relancée.

### Configurer l’application

`Config/Application.php` contient les valeurs locales par défaut. La connexion vise `127.0.0.1:3306/lavageauto`, utilisateur `root` et mot de passe vide, pour cet exercice local. Pour adapter ces réglages, copier `Config/local.example.php` vers `Config/local.php` et modifier la copie privée. Ce fichier est ignoré par Git. La variable `LAVAGE_DB_NAME` permet de sélectionner une base de recette en l’absence de surcharge privée du nom de base.

Les PDF pédagogiques donnent les prix et demandent le détail HT, TVA et TTC. Les **prix catalogue HT et la TVA initiale de 20 %** sont des hypothèses approuvées pour l’exercice. La clé `tvaBp` exprime le taux en points de base, entre 0 et 10 000. Par exemple, 2 000 correspond à 20 %. Une modification du taux s’applique aux nouveaux devis.

## Organisation MVC

| Emplacement | Rôle |
|---|---|
| `Public/` | Entrée HTTP, feuilles de style, scripts JavaScript et illustrations |
| `index.php` | Routage, session, en-têtes HTTP et traitement des erreurs |
| `Config/` | Connexion PDO, paramètres métier et configuration Apache |
| `Controllers/` | Coordination du catalogue, du formulaire, de la consultation et du téléchargement |
| `Models/` | Lectures et écritures SQL |
| `Services/` | Validation, calcul en centimes, transaction et génération du PDF |
| `View/` | Pages PHP, document proforma et mise en page partagée |
| `Database/` | Schéma de l’étudiant, migration additive et données du professeur |
| `Tests/`, `docs/` | Recette reproductible, plan et explications pour la soutenance |
| `var/`, `vendor/` | Journaux, sessions et bibliothèques locales, exclus de Git |

## Sécurité et limites

Les requêtes paramétrées, la liste fermée de catégories, le contrôle du ticket de formulaire et la validation serveur protègent la création. Les données affichées sont échappées dans les vues et JavaScript utilise le DOM. Les deux formats du devis exigent la session qui l’a créé. Il faut télécharger le PDF avant l’expiration de cette session pour en garder une copie.

Les fichiers de configuration, le SQL, les sessions et les dépendances sont hors de la racine publique. L’instance Apache fournie écoute uniquement sur `127.0.0.1`. Le serveur MariaDB préexistant de ce poste écoute sur toutes les interfaces IPv4. Tous les comptes MariaDB inspectés sont limités à des hôtes de boucle locale. Pour limiter également l’écoute réseau sur un poste dédié, le réglage serveur est `bind-address=127.0.0.1` dans la section `[mysqld]` de XAMPP, à appliquer au redémarrage du service. L’application utilise la connexion locale et conserve les réglages partagés de XAMPP.

Le dossier enseignant contient trois PDF et aucune photographie. Les deux JPEG locaux sont des illustrations génériques de remplacement, signalées sur les catalogues. Les conditions de stock et de rendez-vous sont reprises du sujet. Le périmètre couvre la consultation et les devis.

## Tests et état

La recette finale rassemble **133 contrôles réussis** sur données fictives. Les étapes pour la reproduire, les résultats par suite, les limites de validation et le guide de soutenance se trouvent dans le [guide technique](docs/technique.md). Le [plan de développement](docs/plan.md) retrace les étapes et leurs critères de validation.
