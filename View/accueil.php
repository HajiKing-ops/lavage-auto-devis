<?php
// Set the page title before including the shared layout.
$titrePage = 'Accueil';
require_once __DIR__ . '/layouts/header.php';
?>

<!-- Present the business and give visitors a direct link to the quotation form. -->
<section class="hero">
    <div class="hero-copy">
        <h1>Lavage et entretien <span>automobile</span></h1>
        <p>Découvrez nos prestations de lavage intérieur et extérieur ainsi que nos produits pour entretenir votre véhicule.</p>
        <a class="button button-accent" href="index.php?page=devis">Faire un devis</a>
    </div>
    <img class="hero-image" src="Public/images/lavage.jpg" alt="Carrosserie couverte de mousse pendant un lavage" width="1400" height="788" fetchpriority="high">
</section>

<!-- These two links complete the three main homepage actions. -->
<div class="home-links">
    <a class="home-link" href="index.php?page=prestations">
        <span>
            <strong>Nos prestations</strong>
            <span class="home-link-text">Lavage intérieur, extérieur et soins de la carrosserie.</span>
        </span>
        <span class="link-arrow" aria-hidden="true">→</span>
    </a>
    <a class="home-link" href="index.php?page=produits">
        <span>
            <strong>Nos produits</strong>
            <span class="home-link-text">Coffrets et produits d’entretien automobile.</span>
        </span>
        <span class="link-arrow" aria-hidden="true">→</span>
    </a>
</div>

<?php
// Reuse the same footer on all four pages.
require_once __DIR__ . '/layouts/footer.php';
