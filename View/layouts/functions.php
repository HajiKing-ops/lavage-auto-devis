<?php

declare(strict_types=1);

function e(string|int $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function render(string $view, string $title, array $data = []): void
{
    extract($data, EXTR_SKIP);
    require __DIR__ . '/header.php';
    require dirname(__DIR__) . '/' . $view . '.php';
    require __DIR__ . '/footer.php';
}
