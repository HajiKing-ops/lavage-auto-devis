<?php

declare(strict_types=1);

$racine = dirname(__DIR__);
require $racine . '/View/layouts/functions.php';
header("Content-Security-Policy: default-src 'self'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'; object-src 'none'");
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store');
ini_set('display_errors', '0');

try {
    $config = require $racine . '/Config/Application.php';
    require $racine . '/vendor/autoload.php';
    require $racine . '/Config/session.php';
    ouvrirSession($config);

    // Les liens utilisent ?page=... et restent donc dans le dossier choisi sous htdocs.
    $page = $_GET['page'] ?? 'accueil';
    $method = $_SERVER['REQUEST_METHOD'];
    if ($method !== 'GET' && !($method === 'POST' && $page === 'devis')) {
        header($page === 'devis' ? 'Allow: GET, POST' : 'Allow: GET');
        http_response_code(405);
        render('erreur', 'Méthode refusée', ['message' => 'Cette action est indisponible.']);
        return;
    }

    switch ($page) {
        case 'accueil':
            render('accueil', 'Accueil');
            break;
        case 'produits':
        case 'prestations':
            $catalogue = new CatalogueModel(Database::connect($config));
            $categorie = $page === 'produits' ? 'produit' : 'prestation';
            (new CatalogueController($catalogue))->afficher($categorie);
            break;
        case 'devis':
        case 'proforma':
        case 'pdf':
            $controleur = new DevisController(Database::connect($config), $config['tvaBp']);
            if ($method === 'POST') {
                $controleur->creer($_POST);
            } elseif ($page === 'devis') {
                $controleur->formulaire();
            } else {
                $controleur->consulter($_GET['id'] ?? null, $page === 'pdf');
            }
            break;
        default:
            http_response_code(404);
            render('erreur', 'Page introuvable', ['message' => 'Vérifiez le lien demandé.']);
    }
} catch (Throwable $error) {
    error_log(sprintf('Lavage Auto : %s (%s) %s:%d', get_class($error), $error->getCode(), basename($error->getFile()), $error->getLine()));
    http_response_code(500);
    render('erreur', 'Service indisponible', ['message' => 'Veuillez réessayer dans quelques instants.']);
}
