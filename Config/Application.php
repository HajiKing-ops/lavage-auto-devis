<?php

declare(strict_types=1);

$defaults = [
    'host' => 'localhost',
    'port' => 3306,
    'database' => 'lavageauto',
    'user' => 'root',
    'password' => '',
    'tvaBp' => 2000, // Points de base : 2 000 / 10 000 = 20 %.
];
$privateFile = __DIR__ . '/local.php';
return is_file($privateFile) ? array_replace($defaults, require $privateFile) : $defaults;
