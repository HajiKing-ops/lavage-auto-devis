<?php

declare(strict_types=1);

/** Ouvre le stockage privé qui relie un navigateur à ses formulaires et à ses devis. */
function ouvrirSession(array $config): void
{
    ini_set('session.use_strict_mode', '1');
    // Deux bases ou installations locales peuvent attribuer le même numéro de devis.
    $installation = hash('sha256', dirname(__DIR__) . '|' . $config['host'] . '|' . $config['port'] . '|' . $config['database']);
    $identifiant = substr($installation, 0, 16);
    $sessions = dirname(__DIR__) . '/var/sessions-' . $identifiant;
    if (!is_dir($sessions) && !mkdir($sessions, 0700, true) && !is_dir($sessions)) {
        throw new RuntimeException('Stockage de session indisponible.');
    }
    session_save_path($sessions);
    session_name('lavage_' . $identifiant);
    // Le navigateur envoie le cookie uniquement sous le dossier de cette application.
    $cheminCookie = rtrim(dirname($_SERVER['SCRIPT_NAME'], 2), '/\\') . '/';
    session_set_cookie_params([
        'path' => $cheminCookie,
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    if (!session_start()) {
        throw new RuntimeException('Ouverture de session impossible.');
    }
}
