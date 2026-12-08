# Suivre un devis pendant la soutenance

**Navigateur → routage → contrôleur → modèle ou service → PDO → MySQL → vue → navigateur.** La lecture du catalogue illustre ce parcours en une requête. La création d’un devis le parcourt en deux temps, avec un POST pour enregistrer puis un GET pour afficher.

## Lire une page

1. Le lien `?page=produits` conserve le chemin courant. Apache réécrit la requête vers `Public/index.php`. Les URL relatives des CSS, des scripts et des images du catalogue sont dirigées vers leurs dossiers dans `Public/`.
2. Le routeur sélectionne une page autorisée. `CatalogueController` demande les produits à `CatalogueModel`. La connexion définie dans `Config/Database.php` renvoie les résultats de MySQL sous forme de tableaux associatifs.
3. Les deux requêtes du catalogue donnent les mêmes noms aux colonnes nécessaires à l’affichage. La vue `View/catalogue.php` peut ainsi présenter les deux catégories. La fonction `e()` échappe les valeurs insérées dans le HTML.

## Confirmer une sélection

- **Formulaire.** Le contrôleur transmet deux listes d’options et un jeton CSRF aléatoire. JavaScript clone les options de la catégorie choisie, réinitialise quantité et aperçu, puis écoute les événements de saisie. Les listes sont déjà dans la page. Aucun appel Fetch n’intervient.
- **Validation.** `DevisController` vérifie le jeton de la session. `DevisService` contrôle les coordonnées, les champs autorisés, l’article et la quantité. La base fournit le prix de référence. Une divergence avec le prix affiché entraîne une réponse HTTP 409 et demande une nouvelle confirmation.
- **Calcul.** Trois pulvérisateurs à 4,90 € HT donnent 1 470 centimes HT. À 20 %, la TVA vaut 294 centimes, soit 17,64 € TTC. PHP travaille en centimes entiers et arrondit la TVA au centime le plus proche, vers le haut à mi-centime. Dans le code, 2 000 points de base représentent 20 %. Le calcul décompose les grands montants pour tenir sur un entier 64 bits.
- **Écriture.** Le service ouvre une transaction. Le modèle relit l’article avec `FOR UPDATE` pour stabiliser son prix. `DevisModel` insère l’en-tête et une ligne associée. Le commit valide l’ensemble. Une exception déclenche un rollback et évite un devis incomplet.
- **Redirection.** Le contrôleur mémorise le numéro du devis pour le jeton confirmé, puis répond par HTTP 303. Renvoyer le même formulaire ou actualiser la proforma ramène au devis enregistré.

## Relire le document

| Table | Informations utilisées |
|---|---|
| `produit`, `prestation` | Article et tarif courant au moment du choix |
| `deviProfoma` | Identifiant du devis, client, date UTC, nom et description figés, TVA et totaux |
| `Asso_3` | Devis, prestation et prix unitaire historique |
| `Asso_4` | Devis, produit, quantité et prix unitaire historique |

Chaque association a une clé primaire composée et deux clés étrangères. Les triggers `verifier_quantite_insert` et `verifier_quantite_update` refusent une quantité nulle, négative ou SQL NULL. Le service crée une seule ligne dans l’association correspondant à la catégorie. Les colonnes historiques inconnues sur des devis antérieurs à la migration peuvent rester NULL.

Avant de lire un devis, le contrôleur vérifie que son numéro figure parmi les confirmations de la session. Le cookie HttpOnly et SameSite=Lax est limité au dossier de l’application et devient Secure sous HTTPS. Le stockage privé est distinct pour chaque installation et chaque base. Déplacer le projet démarre donc de nouvelles sessions.

Le modèle relit les valeurs enregistrées à la confirmation du devis. La proforma reste identique après une modification du catalogue. Le fragment `View/document.php` alimente l’écran et Dompdf. Le service PDF charge le CSS local, génère la page A4 puis envoie le contenu en pièce jointe. Les ressources distantes et l’exécution de scripts dans Dompdf sont désactivées.
