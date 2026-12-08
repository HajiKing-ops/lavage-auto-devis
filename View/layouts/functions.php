<?php

declare(strict_types=1);

/** Échappe une valeur au moment de l'affichage pour que le navigateur la lise comme du texte. */
function e(string|int $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function render(string $view, string $title, array $data = []): void
{
    // Le contrôleur choisit la vue et lui fournit ses variables sans écraser celles de la mise en page.
    extract($data, EXTR_SKIP);
    require __DIR__ . '/header.php';
    require dirname(__DIR__) . '/' . $view . '.php';
    require __DIR__ . '/footer.php';
}
