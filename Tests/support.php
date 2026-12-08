<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit(1);
}

function testDatabase(): PDO
{
    $name = getenv('LAVAGE_TEST_DB');
    if (!is_string($name) || !preg_match('/^lavageauto_test_[a-z0-9_]+$/D', $name)) {
        throw new RuntimeException('Définir LAVAGE_TEST_DB avec une base dédiée lavageauto_test_...');
    }
    require_once dirname(__DIR__) . '/Config/Database.php';
    $config = require dirname(__DIR__) . '/Config/Application.php';
    $config['database'] = $name;
    return Database::connect($config);
}

function verify(bool $condition, string $label): void
{
    if (!$condition) {
        throw new RuntimeException("ÉCHEC — $label");
    }
    echo "OK — $label\n";
}
