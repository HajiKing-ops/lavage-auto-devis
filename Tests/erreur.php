<?php

declare(strict_types=1);

require __DIR__ . '/support.php';
$absente = 'lavageauto_test_absente_' . bin2hex(random_bytes(6));
putenv('LAVAGE_DB_NAME=' . $absente);
$config = require dirname(__DIR__) . '/Config/Application.php';
if ($config['database'] !== $absente) {
    throw new RuntimeException('La configuration privée masque la base de recette.');
}
$_SERVER['SCRIPT_FILENAME'] = dirname(__DIR__) . '/Public/index.php';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_GET['page'] = 'produits';
ob_start();
require $_SERVER['SCRIPT_FILENAME'];
$body = ob_get_clean();
verify(http_response_code() === 500 && str_contains($body, 'Service indisponible'), 'panne de connexion traitée');
verify(!str_contains($body, $absente) && !str_contains($body, 'PDOException') && !str_contains($body, 'SQLSTATE'), 'erreur technique absente du HTML');
