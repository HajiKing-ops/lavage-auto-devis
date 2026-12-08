<?php

declare(strict_types=1);

final class DevisModel
{
    public function __construct(private PDO $db)
    {
    }

    public function enregistrer(array $client, string $categorie, array $article, int $quantite, int $taux, array $montants): int
    {
        $entete = $this->db->prepare(
            'INSERT INTO deviProfoma (nom, prenom, adresse, telephone, mail, creeLe, nomArticle,
                descriptionArticle, tauxTvaBp, totalHtCentimes, tvaCentimes, totalTtcCentimes)
             VALUES (:nom, :prenom, :adresse, :telephone, :mail, UTC_TIMESTAMP(), :article, :description, :taux, :ht, :tva, :ttc)'
        );
        // Les clés du tableau correspondent aux paramètres nommés de la requête préparée.
        $entete->execute($client + $montants + [
            'article' => $article['nom'], 'description' => $article['description'], 'taux' => $taux,
        ]);
        $id = (int) $this->db->lastInsertId();
        if ($categorie === 'produit') {
            $ligne = $this->db->prepare('INSERT INTO Asso_4 (idDeviProfoma, idProduit, quantite_, deviPrix) VALUES (?, ?, ?, ?)');
            $ligne->execute([$id, $article['id'], $quantite, $article['prix']]);
        } else {
            $ligne = $this->db->prepare('INSERT INTO Asso_3 (idDeviProfoma, idPrestation, deviPrix) VALUES (?, ?, ?)');
            $ligne->execute([$id, $article['id'], $article['prix']]);
        }
        return $id;
    }

    /** Relit le prix enregistré dans l’association, même si le tarif du catalogue a changé. */
    public function retrouver(int $id): array|false
    {
        $query = $this->db->prepare(
            'SELECT d.*, p.quantite_, COALESCE(p.deviPrix, s.deviPrix) AS prixUnitaire
             FROM deviProfoma d
             LEFT JOIN Asso_4 p ON p.idDeviProfoma = d.idDeviProfoma
             LEFT JOIN Asso_3 s ON s.idDeviProfoma = d.idDeviProfoma
             WHERE d.idDeviProfoma = ?'
        );
        $query->execute([$id]);
        return $query->fetch();
    }
}
