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
    return new PDO("mysql:host=127.0.0.1;port=3306;dbname=$name;charset=utf8mb4", 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}

function verify(bool $condition, string $label): void
{
    if (!$condition) {
        throw new RuntimeException("ÉCHEC — $label");
    }
    echo "OK — $label\n";
}
