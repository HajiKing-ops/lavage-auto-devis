<header class="page-intro">
    <h1><?= e($title) ?></h1>
    <p><?= $categorie === 'produit' ? 'Découvrez les coffrets et produits d’entretien disponibles en magasin.' : 'Retrouvez les soins proposés en atelier et leurs conditions de réalisation.' ?></p>
    <small>Prix hors taxes · Visuels d’illustration</small>
</header>
<section class="cards" aria-label="<?= e($title) ?>">
    <?php foreach ($articles as $article): ?>
        <article class="card">
            <img src="<?= e($article['img'] ?? '') ?>" alt="" loading="lazy" width="600" height="320">
            <div class="card-body">
                <p class="price"><?= e(str_replace('.', ',', $article['prix'])) ?> € HT</p>
                <h2><?= e($article['nom']) ?></h2>
                <p class="multiline"><?= e($article['caracteristique'] ?? '') ?></p>
                <p class="conditions"><?= e($article['description'] ?? '') ?></p>
            </div>
        </article>
    <?php endforeach; ?>
</section>
