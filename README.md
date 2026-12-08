# Lavage Auto

Projet de BTS SIO, option SLAM. Un client consulte les catalogues d’un atelier, choisit un article et obtient un devis proforma qu’il peut imprimer ou télécharger en PDF.

## Installer sous XAMPP

1. Placer le **contenu du dépôt**, y compris `.htaccess`, directement dans `C:\xampp\htdocs\lavageAuto`. Le fichier `composer.json` et le dossier `Public` doivent se trouver à ce niveau.
2. Depuis ce dossier, installer les dépendances avec le PHP de XAMPP et Composer.

   ```powershell
   composer install
   composer check-platform-reqs
   ```

3. Démarrer **Apache** et **MySQL** depuis le panneau XAMPP. La configuration utilisée est Apache 2.4 avec PHP 8.2 64 bits, PDO MySQL, DOM, mbstring et iconv. Apache lit le fichier `.htaccess` sous `htdocs` (`AllowOverride All`, modules rewrite et headers actifs sur le poste testé).
4. Utiliser la base existante. Pour une première installation sur un poste vierge, suivre le paragraphe suivant.
5. Ouvrir [Lavage Auto en local](http://localhost/lavageAuto/).

### Base de données

Dans `Config/Application.php`, la connexion vise la base `lavageauto` sur `localhost`, port `3306`, avec l’utilisateur `root` et un mot de passe vide. La connexion PDO utilise `utf8mb4` et le mode SQL strict. Pour un autre port ou compte local, copier `Config/local.example.php` dans `Config/local.php` et adapter la copie privée.

**Uniquement pour installer sur une base neuve**, exécuter depuis la racine du projet dans PowerShell. Le client MariaDB de XAMPP comprend les délimiteurs utilisés par les triggers.

```powershell
$mysql = 'C:\xampp\mysql\bin\mysql.exe'
& $mysql -u root -e "CREATE DATABASE IF NOT EXISTS lavageauto CHARACTER SET utf8mb4"
if ($LASTEXITCODE) { throw "Création de la base impossible" }
foreach ($script in 'schema', 'migration_001', 'seed') {
    & $mysql -u root --default-character-set=utf8mb4 lavageauto -e "source Database/$script.sql"
    if ($LASTEXITCODE) { throw "Échec de l’import de $script" }
}
```

Le schéma crée les tables et les deux triggers. La migration ajoute les colonnes historiques et les contraintes de prix. Le dernier script installe les onze articles. Pour une ancienne installation avec des devis, sauvegarder la base avant toute évolution de schéma.

## Utiliser l’application

L’accueil donne accès aux **six produits**, aux **cinq prestations** et au **formulaire de devis**. Les deux photos sont des illustrations de catégorie. Les caractéristiques et conditions viennent du catalogue du sujet.

Le formulaire demande les coordonnées et un seul article. Un produit admet une quantité entière positive. Une prestation compte pour une unité. JavaScript actualise le récapitulatif pendant la saisie. Pour cet exercice, les tarifs catalogue sont **HT** et la **TVA initiale est de 20 %**. Le serveur recalcule les montants à la confirmation.

Après l’enregistrement, la proforma affiche la référence, la date, les conditions et les montants historiques. **Imprimer** utilise la mise en page d’impression du navigateur. **Télécharger le PDF** produit le même document au format A4 avec Dompdf. Le client doit conserver son PDF s’il souhaite le relire après la fin de la session.

## Organisation du dépôt

| Emplacement | Responsabilité |
|---|---|
| `.htaccess` | Accès local, règles Apache et protection des fichiers internes |
| `Public/` | Point d’entrée PHP, CSS, JavaScript et images |
| `Controllers/` | Traiter les requêtes catalogue et devis, choisir la réponse HTTP |
| `Models/` | Lire le catalogue, enregistrer et relire le devis avec PDO |
| `Services/` | Valider le devis, calculer les montants, coordonner la transaction, produire le PDF |
| `View/` | Afficher les pages et le document partagé, avec les gabarits de `layouts/` |
| `Config/` | Paramètres, connexion et session |
| `Database/` | Schéma, migration et données du catalogue |
| `docs/` | Guide technique et synthèse de recette |
| `composer.json`, `composer.lock` | Dépendances et versions à installer |
| `vendor/`, `var/` | Bibliothèques installées et sessions créées localement, ignorées par Git |

## Sécurité et vérifications

Apache donne accès au point d’entrée et aux CSS, JavaScript et JPEG publics. Les requêtes préparées séparent les valeurs du SQL. Les vues échappent les données client. La création exige un jeton CSRF de la session. Le serveur vérifie le prix en base et enregistre l’ensemble du devis dans une transaction. La consultation HTML et PDF exige la session qui a créé le document.

La recette précédente comptait 133 contrôles réussis. Une vérification distincte après nettoyage a couvert le lancement depuis le sous-répertoire, les deux types de devis, les montants historiques, les protections Apache, le PDF et l’affichage responsive dans Chrome. L’exercice vise un poste local avec JavaScript activé. L’impression papier et les navigateurs mobiles natifs restent hors des essais réalisés.

[Comprendre le parcours MVC](docs/technique.md) · [Consulter les scénarios, résultats et limites](docs/recette.md)
