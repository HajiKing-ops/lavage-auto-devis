<?php

declare(strict_types=1);

if (realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    header('Location: Public/', true, 302);
    exit;
}

require __DIR__ . '/View/layouts/functions.php';
header("Content-Security-Policy: default-src 'self'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'; object-src 'none'");
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store');
ini_set('display_errors', '0');

try {
    $config = require __DIR__ . '/Config/Application.php';
    require __DIR__ . '/vendor/autoload.php';
    ini_set('session.use_strict_mode', '1');
    // Deux bases ou installations locales peuvent attribuer le même numéro de devis.
    $installation = hash('sha256', __DIR__ . '|' . $config['host'] . '|' . $config['port'] . '|' . $config['database']);
    $sessions = __DIR__ . '/var/sessions-' . substr($installation, 0, 16);
    if (!is_dir($sessions) && !mkdir($sessions, 0700, true) && !is_dir($sessions)) {
        throw new RuntimeException('Stockage de session indisponible.');
    }
    session_save_path($sessions);
    session_name('lavage_' . substr($installation, 0, 16));
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
    if (!session_start()) {
        throw new RuntimeException('Ouverture de session impossible.');
    }
    $page = $_GET['page'] ?? 'accueil';
    $method = $_SERVER['REQUEST_METHOD'];
    if ($method === 'POST' && $page === 'devis') {
        (new DevisController(Database::connect($config), $config['tvaBp']))->creer($_POST);
    } elseif ($method !== 'GET') {
        header($page === 'devis' ? 'Allow: GET, POST' : 'Allow: GET');
        http_response_code(405);
        render('erreur', 'Méthode refusée', ['message' => 'Cette action est indisponible.']);
    } elseif ($page === 'accueil') {
        render('accueil', 'Accueil');
    } elseif ($page === 'devis') {
        (new DevisController(Database::connect($config), $config['tvaBp']))->formulaire();
    } elseif (in_array($page, ['proforma', 'pdf'], true)) {
        (new DevisController(Database::connect($config), $config['tvaBp']))->consulter($_GET['id'] ?? null, $page === 'pdf');
    } elseif (in_array($page, ['produits', 'prestations'], true)) {
        $catalogue = new CatalogueModel(Database::connect($config));
        (new CatalogueController($catalogue))->afficher($page === 'produits' ? 'produit' : 'prestation');
    } else {
        http_response_code(404);
        render('erreur', 'Page introuvable', ['message' => 'Vérifiez le lien demandé.']);
    }
} catch (Throwable $error) {
    error_log(sprintf('Lavage Auto : %s (%s) %s:%d', get_class($error), $error->getCode(), basename($error->getFile()), $error->getLine()));
    http_response_code(500);
    render('erreur', 'Service indisponible', ['message' => 'Veuillez réessayer dans quelques instants.']);
}
