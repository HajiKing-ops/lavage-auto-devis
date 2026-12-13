<?php

// A session stores data on the server. PHP's cookie tells it which session belongs to this browser.
// Separate cookies by installation, database and maintenance revision.
// A restored database may reuse IDs, so the revision allows the site to start new sessions.
$installation = __DIR__ . '|' . $host . '|' . $port . '|' . $database . '|' . REVISION_SESSION_DEVIS;
session_name('lavage_' . substr(hash('sha256', $installation), 0, 16));

// Accept an ID from a cookie only if PHP has already created that session.
ini_set('session.use_only_cookies', '1');
ini_set('session.use_strict_mode', '1');

// Scope the cookie to the application's URL folder and use Secure when the request uses HTTPS.
$cheminCookie = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\') . '/';
$connexionHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
session_set_cookie_params([
    'path' => $cheminCookie,
    'httponly' => true, // Keep browser scripts from reading the session ID.
    'samesite' => 'Lax', // Limit the cookie on requests sent from another site.
    'secure' => $connexionHttps,
]);

// Load the session into $_SESSION and keep PHP's normal lock while handling a submission.
if (!session_start()) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=UTF-8');
    exit('Cette page est indisponible. Veuillez réessayer plus tard.');
}

// Quotation pages can contain personal details. Ask the browser and proxies not to cache them.
header('Cache-Control: no-store');
