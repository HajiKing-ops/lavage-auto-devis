<?php

// This stage only prepares the form. Reject submissions before opening the database connection.
if ($_SERVER['REQUEST_METHOD'] !== 'GET' && $_SERVER['REQUEST_METHOD'] !== 'HEAD') {
    // Tell the browser which methods are allowed and stop before reading any submitted data.
    http_response_code(405);
    header('Allow: GET, HEAD');
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'L’envoi de devis est indisponible pour le moment.';
    exit;
}

// __DIR__ is the Controllers folder. Go up one level to reach Config and Models.
// require_once opens the database connection and loads each model class only once per request.
require_once __DIR__ . '/../Config/database.php';
require_once __DIR__ . '/../Models/produitModel.php';
require_once __DIR__ . '/../Models/prestationModel.php';

// Create two model objects and pass the same PDO connection to both constructors.
$produitModel = new ProduitModel($pdo);
$prestationModel = new PrestationModel($pdo);

try {
    // Prepare the lists for the form. An empty list means there are no items in that category.
    $produits = $produitModel->getAllProduits();
    $prestations = $prestationModel->getAllPrestations();
} catch (PDOException $error) {
    // Record the error code on the server and stop before showing an incomplete form.
    error_log('Lavage Auto quotation form query failed. PDO code: ' . $error->getCode());
    http_response_code(500);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Le formulaire de devis est indisponible. Veuillez réessayer plus tard.';
    exit;
}

// The included view can read $produits and $prestations as ordinary PHP variables.
$view = __DIR__ . '/../View/devis.php';
if (is_file($view)) {
    require_once $view;
} else {
    // Temporary response until the form view is added in Stage 6.
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Faire un devis : page en préparation.';
}
