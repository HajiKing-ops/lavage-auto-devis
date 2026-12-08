<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> · Lavage Auto</title>
    <link rel="stylesheet" href="css/site.css">
    <?php if ($view === 'proforma'): ?><link rel="stylesheet" href="css/document.css"><?php endif; ?>
</head>
<body>
<a class="skip" href="#contenu">Aller au contenu</a>
<header class="site-header">
    <nav class="wrap nav" aria-label="Navigation principale">
        <a class="brand" href="?page=accueil" aria-label="Lavage Auto, accueil"><span class="mark" aria-hidden="true">///</span> Lavage Auto</a>
        <div class="nav-links">
            <a href="?page=prestations"<?= $title === 'Nos prestations' ? ' aria-current="page"' : '' ?>>Nos prestations</a>
            <a href="?page=produits"<?= $title === 'Nos produits' ? ' aria-current="page"' : '' ?>>Nos produits</a>
            <a class="button" href="?page=devis"<?= $view === 'devis' ? ' aria-current="page"' : '' ?>>Faire un devis</a>
        </div>
    </nav>
</header>
<main id="contenu" class="wrap">
