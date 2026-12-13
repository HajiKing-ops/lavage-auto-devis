<?php

// This model creates and reads quotations with one product or one service.
class DevisModel
{
    // This property stores the connection used by the quotation queries.
    private $pdo;

    public function __construct(PDO $pdo)
    {
        // Use the same connection for the article lock, inserts and transaction.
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

    // The controller supplies validated customer fields, selection, quantity and expected price.
    public function creerDevis(array $client, string $categorie, int $idArticle, int $quantite, string $prixAttendu, int $tauxBp): int
    {
        // Begin a transaction so the article stays locked and both inserts succeed together.
        $this->pdo->beginTransaction();
        try {
            $article = $this->lireArticleVerrouille($categorie, $idArticle);
            if ($article === false) {
                throw new DomainException('Cet article n’est plus disponible.', 422);
            }

            // Compare the browser's price with the price just read under the database lock.
            if ($article['prix'] !== $prixAttendu) {
                throw new DomainException('Le prix de cet article a changé. Vérifiez le nouveau prix puis renvoyez le formulaire.', 409);
            }

            $montants = $this->calculerMontants($article['prix'], $quantite, $tauxBp);
            $idDevis = $this->enregistrerEntete($client, $article, $tauxBp, $montants);
            $this->enregistrerLigne($categorie, $idDevis, $idArticle, $quantite, $article['prix']);

            // Commit saves the two rows together and releases the article lock.
            $this->pdo->commit();
            return $idDevis;
        } catch (Throwable $erreur) {
            // Roll back changes and release locks if a validation error or a database error occurs.
            // Check that the transaction is active because MariaDB can already have ended it.
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $erreur;
        }
    }

    // Read the catalogue name, description and price from the selected category.
    private function lireArticleVerrouille(string $categorie, int $idArticle)
    {
        // Fixed SQL selects a known table. FOR UPDATE locks the row until commit or rollback.
        if ($categorie === 'produit') {
            $sql = 'SELECT nomProduit AS nom, description, prix FROM produit
                    WHERE idProduit = :idArticle FOR UPDATE';
        } else {
            $sql = 'SELECT nomPrestation AS nom, description, prix FROM prestation
                    WHERE idPrestation = :idArticle FOR UPDATE';
        }

        // Bind the identifier as an integer, separately from the SQL.
        $statement = $this->pdo->prepare($sql);
        $statement->bindValue(':idArticle', $idArticle, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetch();
    }

    // Return the totals in cents from validated database values.
    // Creation uses the locked catalogue price. A document check uses only archived values.
    public function calculerMontants(string $prix, int $quantite, int $tauxBp): array
    {
        // On 64-bit PHP the price, quantity and SMALLINT UNSIGNED rate ranges keep TTC within PHP_INT_MAX.
        if (PHP_INT_SIZE < 8 || $tauxBp < 0 || $tauxBp > 65535) {
            throw new RuntimeException('Unsupported integer size or VAT configuration.');
        }

        // DECIMAL arrives as a string such as "6.90". Split euros and cents to avoid floats.
        $partiesPrix = explode('.', $prix);
        $prixCentimes = (int) $partiesPrix[0] * 100 + (int) $partiesPrix[1];
        $ht = $prixCentimes * $quantite;

        // intdiv keeps whole groups of 10,000 cents. Modulo (%) returns the cents left over.
        // Split the amount before multiplying by the basis points so the product fits in an integer.
        $groupes = intdiv($ht, 10000);
        $reste = $ht % 10000;
        $tvaGroupes = $groupes * $tauxBp;
        $tvaReste = $reste * $tauxBp;

        // Adding half the divisor rounds the remainder to the nearest cent, with ties rounded up.
        $tva = $tvaGroupes + intdiv($tvaReste + 5000, 10000);
        $ttc = $ht + $tva;
        return ['ht' => $ht, 'tva' => $tva, 'ttc' => $ttc];
    }

    // Save the customer and a copy of the catalogue and financial values used today.
    private function enregistrerEntete(array $client, array $article, int $tauxBp, array $montants): int
    {
        // Store the creation time in UTC and keep the saved article independent of the catalogue.
        $sql = 'INSERT INTO deviProfoma
                (nom, prenom, adresse, telephone, mail, creeLe, nomArticle, descriptionArticle,
                 tauxTvaBp, totalHtCentimes, tvaCentimes, totalTtcCentimes)
                VALUES (:nom, :prenom, :adresse, :telephone, :mail, UTC_TIMESTAMP(), :article, :description,
                        :taux, :ht, :tva, :ttc)';
        $statement = $this->pdo->prepare($sql);

        // Bind the five validated customer fields to their matching named placeholders.
        foreach ($client as $champ => $valeur) {
            $statement->bindValue(':' . $champ, $valeur, PDO::PARAM_STR);
        }
        $statement->bindValue(':article', $article['nom']);
        $statement->bindValue(':description', $article['description']);
        $statement->bindValue(':taux', $tauxBp, PDO::PARAM_INT);
        $statement->bindValue(':ht', $montants['ht'], PDO::PARAM_INT);
        $statement->bindValue(':tva', $montants['tva'], PDO::PARAM_INT);
        $statement->bindValue(':ttc', $montants['ttc'], PDO::PARAM_INT);
        $statement->execute();

        // PDO returns the generated ID as a string. The line needs this ID as its foreign key.
        $idDevis = (int) $this->pdo->lastInsertId();
        if ($idDevis < 1) {
            throw new RuntimeException('Missing generated quotation ID.');
        }
        return $idDevis;
    }

    // Save exactly one line and keep deviPrix as the accepted unit price.
    private function enregistrerLigne(string $categorie, int $idDevis, int $idArticle, int $quantite, string $prix): void
    {
        // Only a product has a quantity column. A service uses the separate association table.
        if ($categorie === 'produit') {
            $sql = 'INSERT INTO Asso_4 (idDeviProfoma, idProduit, quantite_, deviPrix)
                    VALUES (:idDevis, :idArticle, :quantite, :prix)';
            $statement = $this->pdo->prepare($sql);
            $statement->bindValue(':quantite', $quantite, PDO::PARAM_INT);
        } else {
            $sql = 'INSERT INTO Asso_3 (idDeviProfoma, idPrestation, deviPrix)
                    VALUES (:idDevis, :idArticle, :prix)';
            $statement = $this->pdo->prepare($sql);
        }

        // Pass both IDs as integers and the exact DECIMAL price as a string.
        $statement->bindValue(':idDevis', $idDevis, PDO::PARAM_INT);
        $statement->bindValue(':idArticle', $idArticle, PDO::PARAM_INT);
        $statement->bindValue(':prix', $prix, PDO::PARAM_STR);
        $statement->execute();
    }
}
