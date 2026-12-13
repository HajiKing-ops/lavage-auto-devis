<?php

// The homepage only displays navigation, so this controller needs no model or database connection.
// __DIR__ is the Controllers folder. The path goes up one level to find the view.
$view = __DIR__ . '/../View/accueil.php';

// Treat a missing view as an application error and keep file paths private.
if (!is_file($view)) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Cette page est indisponible. Veuillez réessayer plus tard.';
    exit;
}

// Load the fixed view once in the controller's scope.
require_once $view;
