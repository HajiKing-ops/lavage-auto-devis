<?php

// This model reads saved quotations and their product or service lines.
class DevisModel
{
    // This property stores the connection used by the quotation queries.
    private $pdo;

    public function __construct(PDO $pdo)
    {
        // Use the existing connection and its PDO settings for both queries.
        $this->pdo = $pdo;
    }

    // $idDeviProfoma is the integer identifier of the requested quotation.
    public function getDevisById(int $idDeviProfoma)
    {
        // Read the customer details and saved quotation values from the quotation header.
        // Selecting those fields directly preserves NULL when a historical value is missing.
        $sql = 'SELECT idDeviProfoma, nom, prenom, adresse, telephone, mail,
                       creeLe, nomArticle, descriptionArticle, tauxTvaBp,
                       totalHtCentimes, tvaCentimes, totalTtcCentimes
                FROM deviProfoma
                WHERE idDeviProfoma = :idDeviProfoma';

        // Prepare the SQL, bind the identifier separately as an integer, then run the query.
        $statement = $this->pdo->prepare($sql);
        $statement->bindValue(':idDeviProfoma', $idDeviProfoma, PDO::PARAM_INT);
        $statement->execute();

        // fetch() returns one associative row or false if the quotation does not exist.
        $row = $statement->fetch();
        return $row;
    }

    // Return the lines saved for the quotation identified by $idDeviProfoma.
    public function getLignesDevis(int $idDeviProfoma)
    {
        // Asso_4 stores products and their quantities. Asso_3 stores services.
        // UNION ALL returns the rows from both SELECT queries in one list.
        // Mark each row with its category and use NULL for the quantity of a service.
        // Read the saved unit price from deviPrix so changes to the catalogue do not affect it.
        $sql = "SELECT 'produit' AS categorie, idProduit AS idArticle, quantite_, deviPrix
                FROM Asso_4
                WHERE idDeviProfoma = :idDevisProduit
                UNION ALL
                SELECT 'prestation' AS categorie, idPrestation AS idArticle, NULL AS quantite_, deviPrix
                FROM Asso_3
                WHERE idDeviProfoma = :idDevisPrestation";

        // Prepare the SQL. Native PDO prepares need a separate placeholder for each use.
        $statement = $this->pdo->prepare($sql);
        $statement->bindValue(':idDevisProduit', $idDeviProfoma, PDO::PARAM_INT);
        $statement->bindValue(':idDevisPrestation', $idDeviProfoma, PDO::PARAM_INT);
        $statement->execute();

        // fetchAll() returns all matching associative rows or an empty array.
        $rows = $statement->fetchAll();
        return $rows;
    }
}
