# Comprendre et vérifier Lavage Auto

## Du sujet au catalogue

La lecture intégrale de *Générateur de devis lavage auto*, *Produits* et *Prestations* a fixé les noms, prix, caractéristiques et descriptions du catalogue ainsi que le contenu du formulaire et de la proforma. Le sujet impose JavaScript et laisse le choix entre page et document téléchargeable. La demande complémentaire de l’étudiant comprend les deux formats, la persistance, la validation côté serveur, les protections de session et la recette.

`Database/seed.sql` contient les onze fiches. Les caractéristiques décrivent le contenu d’un coffret ou le travail réalisé. La description d’un produit porte sur le stock, le passage en magasin et l’absence de livraison. Celle d’une prestation donne la durée et les conditions de rendez-vous. Le traitement céramique et le lustrage intégral exigent un lavage extérieur préalable. Le groupement des lignes et les ligatures coupées par l’extraction PDF ont été rétablis dans les textes.

Aucun cliché n’accompagnait les trois PDF. Le générateur d’images intégré a produit deux illustrations locales, converties en JPEG. Les sujets demandés étaient un gros plan sans marque sur l’aile et le phare d’un coupé bleu couvert de mousse (`Public/images/lavage.jpg`) et une nature morte de produits d’entretien avec flacons neutres, microfibre et éponge sur fond clair (`Public/images/entretien.jpg`). Ces visuels représentent les catégories. Les caractéristiques de chaque article restent celles du PDF.

## Suivre une requête pendant la soutenance

1. **Entrée HTTP.** Apache publie `Public/`. Son `index.php` appelle le routeur à la racine du dépôt. Le routeur autorise des pages et des méthodes précises. Une requête GET lit une page. Seul POST sur la route devis déclenche la création.
2. **Lecture du catalogue.** `Config/Database.php` ouvre PDO en utf8mb4, avec exceptions, préparations natives et mode SQL strict. `Models/CatalogueModel.php` utilise deux requêtes définies dans le code. Elles donnent les mêmes alias aux colonnes des deux tables, ce qui permet de partager la vue catalogue. Les valeurs d’identifiant sont liées dans une requête préparée.
3. **Formulaire.** `Controllers/DevisController.php` charge les deux petites listes en une page et émet un ticket aléatoire lié à la session. `View/devis.php` fournit des options HTML échappées dans deux éléments `template`. `Public/js/devis.js` remplace les options lors d’un changement de catégorie, réinitialise quantité et aperçu, puis active la confirmation dès que le choix est valide. Toutes les données nécessaires sont déjà dans la page, ce qui évite une requête réseau à chaque sélection.
4. **Confirmation.** Le contrôleur vérifie le ticket côté serveur. `Services/DevisService.php` valide les champs autorisés, leurs types, longueurs, l’adresse mail, le téléphone et l’entier positif pour un produit. Une sélection mixte ou une quantité jointe à une prestation est rejetée. Les prix saisis par le navigateur servent uniquement à détecter une divergence.
5. **Écriture.** Le service ouvre une transaction InnoDB. Un `SELECT ... FOR UPDATE` retrouve et verrouille l’article pendant le calcul. Un écart de prix entraîne un conflit HTTP 409. `Models/DevisModel.php` insère l’en-tête et une ligne dans la table d’association appropriée. Les deux écritures sont validées ensemble. Une exception annule la transaction.
6. **Consultation.** Après succès, le contrôleur associe la référence à la session et redirige avec HTTP 303. Un nouvel envoi du même ticket renvoie au devis déjà créé. Le rechargement et le téléchargement sont des lectures. Une nouvelle confirmation, même avec les mêmes coordonnées, produit un autre devis.
7. **Document.** L’identifiant seul ne permet pas de lire les coordonnées. Après contrôle de session, le modèle lit l’en-tête et sa ligne historique. `View/document.php` échappe les données et génère le fragment partagé. La page ajoute les actions d’impression et de téléchargement. `Services/PdfService.php` utilise Dompdf, A4 et DejaVu Sans pour les accents et l’euro. Les ressources distantes, le PHP embarqué et le JavaScript dans le PDF sont désactivés.

## Expliquer la base et les calculs

| Table de l’étudiant | Rôle dans un devis |
|---|---|
| `produit`, `prestation` | Caractéristiques, description de devis, image et tarif courant |
| `deviProfoma` | Identifiant unique, coordonnées, instant UTC, libellé et description figés, taux et totaux historiques |
| `Asso_3` | Liens vers le devis et la prestation, prix unitaire historique |
| `Asso_4` | Liens vers le devis et le produit, prix unitaire historique et quantité |

Les deux clés composites et les quatre clés étrangères du schéma initial sont conservées. Les triggers `verifier_quantite_insert` et `verifier_quantite_update` s’exécutent avant l’écriture. Une quantité inférieure ou égale à zéro, ou SQL NULL, provoque le signal SQLSTATE 45000. L’ancienne quantité reste en place après un UPDATE refusé. `DELIMITER ;;` permet au client MariaDB de transmettre tout le bloc du trigger avant de terminer l’instruction. `DELIMITER ;` rétablit ensuite le délimiteur habituel.

La migration ajoute quatre contraintes interdisant les prix négatifs, élargit la colonne téléphone et ajoute les instantanés au devis. Les anciennes lignes éventuelles gardent NULL pour les informations historiques inconnues. Le contrôleur ne donne accès qu’aux devis créés dans la session. La règle « une ligne, dans une seule association » est appliquée lors de la création par le service. Un administrateur intervenant directement en SQL doit respecter cette règle entre tables.

Les DECIMAL de MariaDB arrivent en PHP sous forme de chaînes. `Services/Montants.php` convertit le prix en centimes et utilise des entiers 64 bits. Exemple pour trois pulvérisateurs à 4,90 € HT avec le taux pédagogique de 20 %.

| Calcul | Résultat |
|---|---:|
| 490 centimes × 3 | 1 470 centimes HT |
| 1 470 × 2 000 / 10 000 | 294 centimes de TVA |
| 1 470 + 294 | 17,64 € TTC |

La TVA est arrondie au centime le plus proche, le demi-centime vers le haut. PHP décompose la multiplication pour rester dans la plage d’un entier 64 bits aux limites des colonnes SQL. L’aperçu JavaScript utilise BigInt. La date, le prix unitaire, la quantité, le taux et les totaux persistés permettent de relire le même document après un changement de tarif ou de TVA.

## Protection des données

Le ticket contient 32 octets aléatoires. Le serveur conserve les formulaires ouverts et les confirmations dans la session PHP. Le stockage de session est privé, séparé par installation et par base. Le cookie est HttpOnly, SameSite=Lax et Secure sous HTTPS. En local, l’instance fournie utilise HTTP sur la boucle locale. Les documents personnalisés portent une directive de cache privé sans stockage. Les erreurs techniques journalisées donnent la classe, le code et l’emplacement de l’erreur. Le visiteur reçoit un message en français. Aucune identité commerciale officielle n’a été inventée.

## Reproduire la recette

Démarrer MySQL dans XAMPP et exécuter `composer install` à la racine. Utiliser les paramètres locaux par défaut de cet exercice. Les scripts de recette requièrent un nom commençant par `lavageauto_test_`. La suite HTTP vérifie l’identité de l’installation de recette avant le premier POST. Les données d’essai utilisent des adresses en `.invalid`.

**Premier terminal PowerShell**, depuis le dépôt, ouvrir une session qui autorise les scripts locaux pour ce processus puis exécuter les commandes suivantes.

```powershell
powershell -NoProfile -ExecutionPolicy Bypass
.\Tests\prepare.ps1
php Tests/metier.php
php Tests/erreur.php
$env:LAVAGE_DB_NAME = $env:LAVAGE_TEST_DB
.\demarrer.ps1 -Port 8086
```

Le script de préparation crée une base neuve avec un suffixe aléatoire, affiche son nom, importe deux fois le schéma, la migration et le catalogue et exécute les tests relationnels. La base dédiée est conservée pour l’inspection. Le test d’erreur simule un nom de base absent et produit une ligne de journal attendue.

**Second terminal**, depuis le même dépôt, remplacer la valeur entre chevrons par le nom complet affiché dans le premier terminal.

```powershell
$env:LAVAGE_TEST_DB = '<nom de la base de recette>'
php Tests/http.php
python Tests/navigateur.py
```

L’extraction du texte PDF utilise `pdftotext.exe` fourni par Git pour Windows. La variable `PDFTOTEXT` permet d’en préciser le chemin. La recette navigateur utilise Chrome headless, Python 3.10+ et le module `websocket-client`, présents sur le poste testé. Ces outils servent uniquement à la recette. La variable `CHROME` permet d’indiquer un autre emplacement de l’exécutable. Ctrl+C dans le premier terminal arrête l’instance de recette.

## Résultats du 8 décembre 2026

| Suite | Contrôles réussis | Portée |
|---|---:|---|
| `Tests/database.php` | 25 | Tables et clés, réimport, triggers INSERT/UPDATE, valeurs refusées et prix obligatoires |
| `Tests/metier.php` | 23 | Noms et prix des onze fiches, illustrations, calculs aux bornes, arrondis, deux taux successifs et rollback après l’en-tête |
| `Tests/http.php` | 61 | Apache réel, navigation, ressources, saisies invalides, ticket, prix modifié, échappement, accès intersession, absence de doublon et texte commun HTML/PDF |
| `Tests/erreur.php` | 2 | Erreur de connexion contrôlée et confidentialité du message HTML |
| `Tests/navigateur.py` | 22 | Quatre pages à 320, 768 et 1366 px, changement de catégorie, aperçu, soumission, commande d’impression et rendu imprimable Chrome |
| **Total** | **133** | **0 échec et 0 contrôle ignoré lors des dernières exécutions** |

Les 26 fichiers PHP du projet ont passé `php -l`. Composer a installé Dompdf 3.1.6 depuis le verrou et validé les prérequis. L’audit Composer n’a signalé aucun avis de vulnérabilité pour les versions installées à la date du test. La validation du manifeste conseille d’indiquer une licence. Le choix de licence reste à l’auteur.

**Écarts corrigés pendant la recette.** Apache avait d’abord refusé les requêtes à cause de la lecture du fichier .htaccess parent. La configuration locale désactive cette lecture dès la racine. MariaDB en mode permissif convertissait un prix NULL en zéro lors d’un UPDATE direct. La connexion applicative active désormais le mode SQL strict et le test vérifie l’erreur attendue. La première simulation de panne d’association échouait à construire sa table temporaire. Sa définition explicite permet maintenant de provoquer un véritable échec après l’insertion de l’en-tête. Le premier lancement de Chrome dans le bac à sable s’est interrompu. La recette complète a abouti dans un profil temporaire distinct.

La portée mesurée couvre Chrome sur Windows et le rendu d’impression en PDF. Une imprimante physique, un lecteur d’écran et les navigateurs mobiles natifs n’ont pas été testés. La base principale contenait six produits, cinq prestations et zéro devis à l’issue de la recette.
