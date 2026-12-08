<?php

declare(strict_types=1);

require __DIR__ . '/support.php';
$db = testDatabase();
function rejects(PDO $db, string $sql, string $state): bool
{
    try {
        $db->exec($sql);
        return false;
    } catch (PDOException $error) {
        return $error->getCode() === $state;
    }
}

verify(count($db->query('SHOW TABLES')->fetchAll()) === 5, 'cinq tables');
verify(count($db->query('SHOW TRIGGERS')->fetchAll()) === 2, 'deux triggers');
foreach (['produit' => 6, 'prestation' => 5] as $table => $count) {
    verify((int) $db->query("SELECT COUNT(*) FROM $table")->fetchColumn() === $count, "catalogue $table après double import");
}
$db->beginTransaction();
try {
    $db->exec("INSERT INTO deviProfoma (nom, prenom, adresse, telephone, mail) VALUES ('Test','Test','Test','0123456789','test@example.invalid')");
    $id = (int) $db->lastInsertId();
    $product = (int) $db->query('SELECT MIN(idProduit) FROM produit')->fetchColumn();
    $service = (int) $db->query('SELECT MIN(idPrestation) FROM prestation')->fetchColumn();
    foreach (['0', '-1', 'NULL'] as $quantity) {
        verify(rejects($db, "INSERT INTO Asso_4 VALUES ($id,$product,$quantity,1)", '45000'), "INSERT refuse $quantity");
    }
    $db->exec("INSERT INTO Asso_4 VALUES ($id,$product,2,1)");
    verify(true, 'quantité positive acceptée');
    foreach (['0', '-1', 'NULL'] as $quantity) {
        verify(rejects($db, "UPDATE Asso_4 SET quantite_=$quantity WHERE idDeviProfoma=$id", '45000'), "UPDATE refuse $quantity");
        verify((int) $db->query("SELECT quantite_ FROM Asso_4 WHERE idDeviProfoma=$id")->fetchColumn() === 2, 'ancienne quantité conservée');
    }
    verify(rejects($db, "INSERT INTO Asso_4 VALUES ($id,$product,1,1)", '23000'), 'clé primaire composite');
    verify(rejects($db, "INSERT INTO Asso_3 VALUES (-1,$id,1)", '23000'), 'clé étrangère prestation');
    verify(rejects($db, "INSERT INTO Asso_4 VALUES ($id,-1,1,1)", '23000'), 'clé étrangère produit');
    verify(rejects($db, "INSERT INTO Asso_3 VALUES ($service,-1,1)", '23000'), 'clé étrangère devis prestation');
    verify(rejects($db, "INSERT INTO Asso_4 VALUES (-1,$product,1,1)", '23000'), 'clé étrangère devis produit');
    foreach (["UPDATE produit SET prix=-1 WHERE idProduit=$product",
              "UPDATE prestation SET prix=-1 WHERE idPrestation=$service",
              "INSERT INTO Asso_3 VALUES ($service,$id,-1)",
              "UPDATE Asso_4 SET deviPrix=-1 WHERE idDeviProfoma=$id"] as $sql) {
        verify(rejects($db, $sql, '23000'), 'prix négatif refusé');
    }
    verify(rejects($db, "UPDATE produit SET prix=NULL WHERE idProduit=$product", '23000'), 'prix produit obligatoire');
    verify(rejects($db, "UPDATE prestation SET prix=NULL WHERE idPrestation=$service", '23000'), 'prix prestation obligatoire');
} finally {
    $db->rollBack();
}
