<?php

// __DIR__ is the Controllers folder. Go up one level to reach Config and Models.
// require_once loads the database connection and the model class only once per request.
require_once __DIR__ . '/../Config/database.php';
require_once __DIR__ . '/../Models/produitModel.php';

// new creates the model object. Its constructor receives the existing PDO connection.
$produitModel = new ProduitModel($pdo);

try {
    // Store the products returned by the model. An empty array is a valid result.
    $produits = $produitModel->getAllProduits();
} catch (PDOException $error) {
    // Record the error code on the server and give the visitor a simple message.
    error_log('Lavage Auto products query failed. PDO code: ' . $error->getCode());
    http_response_code(500);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Le catalogue des produits est indisponible. Veuillez réessayer plus tard.';
    exit;
}

// The included view can read $produits because it runs in the same scope as this controller.
$view = __DIR__ . '/../View/produits.php';
if (is_file($view)) {
    require_once $view;
} else {
    // Temporary response until the catalogue view is added in Stage 6.
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Nos produits : page en préparation.';
}
