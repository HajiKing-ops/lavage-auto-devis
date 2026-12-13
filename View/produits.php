<?php
// The controller already loaded $produits. This view only displays that data.
$titrePage = 'Nos produits';
require_once __DIR__ . '/layouts/header.php';
?>

<header class="page-intro">
    <h1>Nos produits</h1>
    <p>Coffrets et soins pour nettoyer, protéger et faire briller votre véhicule.</p>
    <p class="catalogue-note">Prix hors taxes <span aria-hidden="true">·</span> Visuels d’illustration</p>
</header>

<?php if (empty($produits)): ?>
    <!-- An empty result is a normal catalogue state. -->
    <p class="notice">Aucun produit n’est disponible pour le moment.</p>
<?php else: ?>
    <div class="catalogue-grid">
        <?php foreach ($produits as $produit): ?>
            <?php
            // Use commas for decimals and a space between groups of thousands.
            $prix = number_format((float) $produit['prix'], 2, ',', ' ');
            ?>
            <article class="catalogue-card">
                <?php if ($produit['img'] === 'images/entretien.jpg'): ?>
                    <!-- Accept only the known local illustration path before using it in src. -->
                    <img src="Public/<?= htmlspecialchars($produit['img'], ENT_QUOTES, 'UTF-8') ?>"
                         alt="Illustration de matériel d’entretien automobile" width="850" height="567" loading="lazy">
                <?php endif; ?>

                <!-- Escape database text so the browser displays it as text, even if it contains HTML characters. -->
                <div class="card-content">
                    <h2><?= htmlspecialchars($produit['nomProduit'], ENT_QUOTES, 'UTF-8') ?></h2>
                    <!-- Show the catalogue characteristics here. The quotation uses the separate description field. -->
                    <p class="characteristics"><?= htmlspecialchars($produit['caracteristique'] ?? '', ENT_QUOTES, 'UTF-8') ?></p>
                    <p class="card-price"><?= htmlspecialchars($prix, ENT_QUOTES, 'UTF-8') ?>&nbsp;€ <span>HT</span></p>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/layouts/footer.php'; ?>
