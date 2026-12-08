<?php

declare(strict_types=1);

final class DevisController
{
    public function __construct(private PDO $db, private int $tauxBp)
    {
    }

    public function formulaire(array $saisie = [], string $erreur = ''): void
    {
        $catalogue = new CatalogueModel($this->db);
        $ticket = bin2hex(random_bytes(32));
        $_SESSION['formulaires'][$ticket] = true;
        // Limiter les formulaires ouverts et jamais envoyés.
        if (count($_SESSION['formulaires']) > 40) {
            array_shift($_SESSION['formulaires']);
        }
        render('devis', 'Faire un devis', [
            'catalogues' => ['produit' => $catalogue->tous('produit'), 'prestation' => $catalogue->tous('prestation')],
            'tauxBp' => $this->tauxBp,
            'ticket' => $ticket,
            'saisie' => $saisie,
            'erreur' => $erreur,
        ]);
    }
}
