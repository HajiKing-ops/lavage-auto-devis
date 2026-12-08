<?php

declare(strict_types=1);

final class CatalogueController
{
    public function __construct(private CatalogueModel $catalogue)
    {
    }

    public function afficher(string $categorie): void
    {
        $titre = $categorie === 'produit' ? 'Nos produits' : 'Nos prestations';
        render('catalogue', $titre, ['articles' => $this->catalogue->tous($categorie), 'categorie' => $categorie]);
    }
}
