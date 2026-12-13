<?php

// The homepage only displays navigation, so this controller needs no model or database connection.
// __DIR__ is the Controllers folder. The path goes up one level to find the view.
$view = __DIR__ . '/../View/accueil.php';

if (is_file($view)) {
    // Load the view once to display the homepage.
    require_once $view;
} else {
    // Temporary response until the homepage view is added in Stage 6.
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Accueil : page en préparation.';
}
