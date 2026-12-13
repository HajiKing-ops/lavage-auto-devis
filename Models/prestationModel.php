<?php

// This model reads services from the prestation table.
class PrestationModel
{
    // This property stores the connection used by the model's queries.
    private $pdo;

    public function __construct(PDO $pdo)
    {
        // Receive the existing connection so the model can reuse its PDO settings.
        $this->pdo = $pdo;
    }

    // Return all services in identifier order for a stable catalogue display.
    public function getAllPrestations()
    {
        // Select the identifier and the five saved catalogue fields.
        $sql = 'SELECT idPrestation, nomPrestation, caracteristique, description, img, prix
                FROM prestation
                ORDER BY idPrestation';

        // Prepare the SQL statement, then ask MariaDB to run it.
        $statement = $this->pdo->prepare($sql);
        $statement->execute();

        // fetchAll() returns all rows as associative arrays using the connection settings.
        // An empty table produces an empty array.
        $rows = $statement->fetchAll();
        return $rows;
    }

    // $idPrestation is the integer identifier of the requested service.
    public function getPrestationById(int $idPrestation)
    {
        // The WHERE clause selects the row with the matching primary key.
        $sql = 'SELECT idPrestation, nomPrestation, caracteristique, description, img, prix
                FROM prestation
                WHERE idPrestation = :idPrestation';

        // Prepare the SQL, bind the identifier separately as an integer, then run the query.
        $statement = $this->pdo->prepare($sql);
        $statement->bindValue(':idPrestation', $idPrestation, PDO::PARAM_INT);
        $statement->execute();

        // fetch() returns one associative row or false if the identifier does not exist.
        $row = $statement->fetch();
        return $row;
    }
}
