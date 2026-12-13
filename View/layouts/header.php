<?php
// The view supplies $titrePage. The router supplies $page for the active navigation link.
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <!-- Use the actual screen width so the CSS can adapt to phones and tablets. -->
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($titrePage, ENT_QUOTES, 'UTF-8') ?> | Lavage Auto</title>
    <!-- Relative URLs work under either project folder name in XAMPP. -->
    <link rel="stylesheet" href="Public/css/style.css">
    <?php if (!empty($afficherProforma)): ?>
        <!-- Only the saved quotation page needs the document and print styles. -->
        <link rel="stylesheet" href="Public/css/proforma.css">
    <?php endif; ?>
</head>
<body>
<!-- Keyboard users can move straight to the page content. -->
<a class="skip-link" href="#contenu">Aller au contenu</a>
<header class="site-header">
    <div class="container header-row">
        <a class="brand" href="index.php?page=accueil">Lavage Auto</a>

        <!-- Each link sends a fixed page name to the router. aria-current marks the current page. -->
        <nav class="site-nav" aria-label="Navigation principale">
            <a href="index.php?page=accueil"<?php if ($page === 'accueil') { echo ' aria-current="page"'; } ?>>Accueil</a>
            <a href="index.php?page=prestations"<?php if ($page === 'prestations') { echo ' aria-current="page"'; } ?>>Nos prestations</a>
            <a href="index.php?page=produits"<?php if ($page === 'produits') { echo ' aria-current="page"'; } ?>>Nos produits</a>
            <a class="nav-quote" href="index.php?page=devis"<?php if ($page === 'devis') { echo ' aria-current="page"'; } ?>>Faire un devis</a>
        </nav>
    </div>
</header>
<!-- Each view adds its own content inside this shared main element. -->
<main id="contenu" class="container page" tabindex="-1">
