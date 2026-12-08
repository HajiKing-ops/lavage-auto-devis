# Recette de Lavage Auto

## Recette antérieure au nettoyage

Le 8 décembre 2026, la recette de la version `0506bc6` a été consignée avec **133 contrôles réussis, aucun échec et aucun contrôle ignoré**. Elle comprenait 25 contrôles SQL, 23 métier, 61 HTTP, 2 de gestion d’erreur et 22 dans Chrome. Les scripts de cette campagne restent consultables dans l’historique Git.

## Vérification après nettoyage

Une copie temporaire des fichiers de l’application a été installée directement dans `C:\xampp\htdocs\lavageAuto`. L’Apache standard de XAMPP a servi **http://localhost/lavageAuto/**. Le dépôt Git est resté dans son dossier d’origine. Les écritures ont utilisé une base MariaDB de recette dédiée. Les quatre pages ont ensuite été relues avec les paramètres par défaut de la base principale.

| Scénario exécuté | Résultat observé |
|---|---|
| Installation et syntaxe | Installation depuis le verrou dans un dossier sans `vendor`. Les cinq paquets et les extensions requises ont été vérifiés. Les 21 fichiers PHP du projet et les 233 fichiers PHP installés de `vendor` ont passé `php -l`. |
| Routage et catalogue | Accueil, produits, prestations et devis en HTTP 200. Six produits et cinq prestations, noms et tarifs vérifiés. URL sans barre finale redirigée vers le dossier. Page inconnue en 404 et méthode refusée en 405. |
| Ressources et écran | Deux CSS, deux JS et deux JPEG servis avec le bon type. Chrome a chargé le CSS et décodé les images visibles du catalogue. Les quatre pages ont tenu sans débordement horizontal à 320, 768 et 1366 px. |
| Choix dynamique | Six produits et quantité active. Après passage aux cinq prestations, sélection et aperçu réinitialisés, quantité désactivée. Le bouton de confirmation suit la validité du choix. |
| Produit et prestation | Trois pulvérisateurs à 4,90 € donnent 14,70 € HT, 2,94 € de TVA et 17,64 € TTC. Un traitement céramique à 39 € donne 46,80 € TTC. Le POST renvoie 303. Un renvoi du ticket conserve la même référence. |
| HTML, PDF et impression | PDF téléchargeable relu par un extracteur indépendant. Référence, nom accentué, taux et montants identiques à la proforma HTML. Chrome a déclenché la commande d’impression et produit un document imprimable avec les boutons masqués. |
| Validation et confidentialité | Quantités absentes, nulles, négatives, décimales ou excessives refusées. Coordonnées invalides en 422, prix divergent en 409, jeton absent ou d’une autre session en 403. HTML et PDF d’un autre client en 404. Texte saisi échappé dans le HTML. |
| Transactions et historique | Double import sur base neuve, clés étrangères et deux triggers vérifiés. Une erreur provoquée lors de la seconde insertion a annulé l’en-tête. Changer le tarif, le libellé, la description ou le taux applicable aux nouveaux devis a préservé les données du devis initial. |
| Protection Apache et session | Requêtes directes en 403 pour Config, SQL, modèles, contrôleurs, services, vues, Composer, documentation, fichiers de session, Git, journal, tests et accès physique à Public. Vérification avec un véritable fichier de session, une configuration privée et des fichiers témoins. Cookie limité à `/lavageAuto/`, HttpOnly et SameSite=Lax. |
| Indisponibilité SQL | Une base volontairement absente dans la copie a provoqué une page HTTP 500 en français. Le nom de la base et les détails de l’exception sont restés privés. |
| Intégrité de la base principale | Empreintes MariaDB identiques avant et après pour les cinq tables. Six produits, cinq prestations et deux devis préexistants. |

Les essais fonctionnels ont abouti. La vérification responsive porte sur Chrome sous Windows. Une imprimante physique, un lecteur d’écran et les navigateurs mobiles natifs restent à tester pour étendre cette couverture.

## Vérification rapide après le placement manuel

1. Démarrer Apache et MySQL, ouvrir l’accueil et suivre les liens vers les deux catalogues puis le formulaire. Vérifier les images et les onze choix.
2. Choisir le pulvérisateur, saisir 3 et lire 17,64 € TTC dans l’aperçu. Basculer sur une prestation et vérifier la remise à zéro. Cette vérification peut s’arrêter avant confirmation pour éviter de créer un devis.
3. Ouvrir `http://localhost/lavageAuto/Database/schema.sql`. Le résultat attendu est **403**. Refaire le contrôle si la configuration Apache change.
4. Pour une démonstration complète, confirmer un devis destiné à être conservé, télécharger le PDF dans cette session et comparer sa référence et ses montants à la page imprimable.
