<?php

declare(strict_types=1);

require __DIR__ . '/support.php';
require dirname(__DIR__) . '/vendor/autoload.php';

$db = testDatabase();
$catalogue = new CatalogueModel($db);
$attendus = [
    'produit' => ['Coffret lavage normal' => '12.00', 'Coffret lavage prémium' => '21.00',
        'Coffret lavage exclusif' => '35.00', 'Bouteille de savon ultra moussant' => '6.90',
        'Pulvérisateur lustrant déperlant' => '4.90', 'Cire lustrante' => '16.90'],
    'prestation' => ['Lavage extérieur' => '69.00', 'Lavage intérieur' => '59.00',
        'Lavage extérieur et intérieur' => '109.00', 'Traitement céramique' => '39.00', 'Lustrage intégral' => '49.00'],
];
foreach ($attendus as $categorie => $liste) {
    $articles = $catalogue->tous($categorie);
    verify(array_column($articles, 'prix', 'nom') === $liste, "noms et tarifs du PDF $categorie");
    foreach ($articles as $article) {
        verify($article['caracteristique'] !== '' && $article['description'] !== ''
            && is_file(dirname(__DIR__) . '/Public/' . $article['img']), 'fiche complète ' . $article['nom']);
    }
}
foreach ([
    [690, 1, 2000, [690, 138, 828]],
    [490, 3, 2000, [1470, 294, 1764]],
    [6900, 1, 2000, [6900, 1380, 8280]],
    [5, 1, 1000, [5, 1, 6]], // Demi-centime, arrondi supérieur.
    [4, 1, 1000, [4, 0, 4]],
    [99999999, 2147483647, 10000, [214748362552516353, 214748362552516353, 429496725105032706]],
] as [$prix, $quantite, $taux, $resultat]) {
    verify(array_values(Montants::calculer($prix, $quantite, $taux)) === $resultat, "calcul $prix × $quantite au taux $taux");
}
$produit = $catalogue->tous('produit')[0];
$saisie = ['nom' => "D'Essai", 'prenom' => 'Élodie', 'mail' => 'essai@example.invalid', 'adresse' => 'Adresse de test',
    'telephone' => '+33 (0)1 23 45 67 89', 'categorie' => 'produit', 'article' => (string) $produit['id'],
    'quantite' => '2', 'prixCentimes' => (string) Montants::centimes($produit['prix'])];
$service = new DevisService($db, 2000);
$id = $service->creer($saisie);
$model = new DevisModel($db);
$original = $model->retrouver($id);
$db->beginTransaction();
try {
    $db->prepare("UPDATE produit SET prix=0.01, nomProduit='Tarif de test', description='Texte de test' WHERE idProduit=?")
        ->execute([$produit['id']]);
    verify($model->retrouver($id) === $original, 'prix, nom et description historiques indépendants du catalogue');
} finally {
    $db->rollBack();
}
$autreId = (new DevisService($db, 550))->creer($saisie);
verify((int) $model->retrouver($autreId)['tauxTvaBp'] === 550 && (int) $model->retrouver($id)['tauxTvaBp'] === 2000,
    'deux devis indépendants, TVA historique préservée');
$avant = (int) $db->query('SELECT COUNT(*) FROM deviProfoma')->fetchColumn();
// La table temporaire masque Asso_4 uniquement pour cette connexion de recette.
$db->exec('CREATE TEMPORARY TABLE Asso_4 (
    idDeviProfoma INT, idProduit INT, deviPrix DECIMAL(8,2), quantite_ INT CHECK (quantite_ < 1)
) ENGINE=InnoDB');
try {
    $service->creer($saisie);
    verify(false, 'échec attendu sur la ligne');
} catch (PDOException $error) {
    verify($error->getCode() === '23000', 'échec relationnel après insertion de l’entête');
}
verify((int) $db->query('SELECT COUNT(*) FROM deviProfoma')->fetchColumn() === $avant, 'rollback sans entête orpheline');
