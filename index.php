<?php

// This file is the application's entry point. It chooses the controller for the requested page.

// Use the homepage when the visitor opens the site without a page parameter.
$page = 'accueil';

// $_GET contains the query parameters from the URL, such as page=produits.
if (isset($_GET['page'])) {
    $page = $_GET['page'];
}

// A route needs a name. Reject empty values and parameters sent as arrays.
if (!is_string($page) || trim($page) === '') {
    http_response_code(400);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Le paramètre page doit contenir un nom de page.';
    exit;
}

// The switch compares the page name with the four allowed names.
// __DIR__ is the folder containing index.php, so each path works from any working directory.
// Each filename is fixed in the code to prevent the URL from choosing a file to include.
switch ($page) {
    case 'accueil':
        // The homepage will show links to the catalogues and the quotation form.
        $controller = __DIR__ . '/Controllers/controleurAccueil.php';
        break;

    case 'produits':
        // The products page will show the product catalogue.
        $controller = __DIR__ . '/Controllers/controleurProduit.php';
        break;

    case 'prestations':
        // The services page will show the service catalogue.
        $controller = __DIR__ . '/Controllers/controleurPrestation.php';
        break;

    case 'devis':
        // The quotation page will show the form used to request a quotation.
        $controller = __DIR__ . '/Controllers/controleurDevis.php';
        break;

    default:
        // An unknown name matches no controller. Send a 404 and stop here.
        http_response_code(404);
        header('Content-Type: text/plain; charset=UTF-8');
        echo 'Page introuvable.';
        exit;
}

// Each break leaves the switch as soon as the correct path has been chosen.
// A missing controller is an application error. Show a generic message and stop.
if (!is_file($controller)) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Cette page est indisponible. Veuillez réessayer plus tard.';
    exit;
}

// Load the selected controller once so it can prepare the data and display the view.
require_once $controller;
