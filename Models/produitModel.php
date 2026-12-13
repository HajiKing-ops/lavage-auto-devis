<?php

// This model reads products from the produit table.
class ProduitModel
{
    // This property stores the connection used by the model's queries.
    private $pdo;

    public function __construct(PDO $pdo)
    {
        // Receive the existing connection so the model can reuse its PDO settings.
        $this->pdo = $pdo;
    }

    // Return all products in identifier order for a stable catalogue display.
    public function getAllProduits()
    {
        // Select the identifier and the five saved catalogue fields.
        $sql = 'SELECT idProduit, nomProduit, caracteristique, description, img, prix
                FROM produit
                ORDER BY idProduit';

        // Prepare the SQL statement, then ask MariaDB to run it.
        $statement = $this->pdo->prepare($sql);
        $statement->execute();

        // fetchAll() returns all rows as associative arrays using the connection settings.
        // An empty table produces an empty array.
        $rows = $statement->fetchAll();
        return $rows;
    }

    // $idProduit is the integer identifier of the requested product.
    public function getProduitById(int $idProduit)
    {
        // The WHERE clause selects the row with the matching primary key.
        $sql = 'SELECT idProduit, nomProduit, caracteristique, description, img, prix
                FROM produit
                WHERE idProduit = :idProduit';

        // Prepare the SQL, bind the identifier separately as an integer, then run the query.
        $statement = $this->pdo->prepare($sql);
        $statement->bindValue(':idProduit', $idProduit, PDO::PARAM_INT);
        $statement->execute();

        // fetch() returns one associative row or false if the identifier does not exist.
        $row = $statement->fetch();
        return $row;
    }
}
