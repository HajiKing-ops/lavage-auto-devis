<?php

declare(strict_types=1);

final class CatalogueModel
{
    private const SELECT = [
        'produit' => 'SELECT idProduit AS id, nomProduit AS nom, caracteristique, description, prix, img FROM produit',
        'prestation' => 'SELECT idPrestation AS id, nomPrestation AS nom, caracteristique, description, prix, img FROM prestation',
    ];

    public function __construct(private PDO $db)
    {
    }

    public function tous(string $categorie): array
    {
        return $this->db->query(self::SELECT[$categorie] . ' ORDER BY id')->fetchAll();
    }

    public function verrouiller(string $categorie, int $id): array|false
    {
        $colonne = $categorie === 'produit' ? 'idProduit' : 'idPrestation';
        $query = $this->db->prepare(self::SELECT[$categorie] . " WHERE $colonne = ? FOR UPDATE");
        $query->execute([$id]);
        return $query->fetch();
    }
}
