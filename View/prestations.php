<?php
// The controller already loaded $prestations. This view only displays that data.
$titrePage = 'Nos prestations';
require_once __DIR__ . '/layouts/header.php';
?>

<header class="page-intro">
    <h1>Nos prestations</h1>
    <p>Découvrez les formules de lavage et les soins pour l’intérieur et l’extérieur de votre véhicule.</p>
    <p class="catalogue-note">Prix hors taxes <span aria-hidden="true">·</span> Visuels d’illustration</p>
</header>

<?php if (empty($prestations)): ?>
    <!-- An empty result is a normal catalogue state. -->
    <p class="notice">Aucune prestation n’est disponible pour le moment.</p>
<?php else: ?>
    <div class="catalogue-grid">
        <?php foreach ($prestations as $prestation): ?>
            <?php
            // Use commas for decimals and a space between groups of thousands.
            $prix = number_format((float) $prestation['prix'], 2, ',', ' ');
            ?>
            <article class="catalogue-card">
                <?php if ($prestation['img'] === 'images/lavage.jpg'): ?>
                    <!-- Accept only the known local illustration path before using it in src. -->
                    <img src="Public/<?= htmlspecialchars($prestation['img'], ENT_QUOTES, 'UTF-8') ?>"
                         alt="Illustration d’un lavage de carrosserie à la mousse" width="1400" height="788" loading="lazy">
                <?php endif; ?>

                <!-- Escape database text so the browser displays it as text, even if it contains HTML characters. -->
                <div class="card-content">
                    <h2><?= htmlspecialchars($prestation['nomPrestation'], ENT_QUOTES, 'UTF-8') ?></h2>
                    <!-- Show the catalogue characteristics here. The quotation uses the separate description field. -->
                    <p class="characteristics"><?= htmlspecialchars($prestation['caracteristique'] ?? '', ENT_QUOTES, 'UTF-8') ?></p>
                    <p class="card-price"><?= htmlspecialchars($prix, ENT_QUOTES, 'UTF-8') ?>&nbsp;€ <span>HT</span></p>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/layouts/footer.php'; ?>
