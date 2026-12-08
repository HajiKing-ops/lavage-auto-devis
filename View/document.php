<article class="document">
    <div class="doc-head">
        <p class="doc-brand">Lavage Auto</p>
        <h1>Devis proforma</h1>
        <p>Référence <strong><?= e($reference) ?></strong> · Établi le <?= e($date) ?></p>
    </div>
    <section class="client">
        <h2>Destinataire</h2>
        <p><strong><?= e($devis['prenom']) ?> <?= e($devis['nom']) ?></strong><br>
        <?= e($devis['adresse']) ?><br>
        <?= e($devis['telephone']) ?><br>
        <?= e($devis['mail']) ?></p>
    </section>
    <section>
        <h2><?= $devis['quantite_'] === null ? 'Prestation' : 'Produit' ?></h2>
        <h3><?= e($devis['nomArticle']) ?></h3>
        <p><?= e($devis['descriptionArticle'] ?? '') ?></p>
        <?php if ($devis['quantite_'] !== null): ?><p>Quantité : <?= e($devis['quantite_']) ?></p><?php endif; ?>
        <p>Prix unitaire HT : <?= e(Montants::decimal(Montants::centimes($devis['prixUnitaire']))) ?> €</p>
    </section>
    <table class="doc-totals" aria-label="Montants du devis">
        <tbody>
            <tr><th scope="row">Total HT</th><td><?= e(Montants::decimal((int) $devis['totalHtCentimes'])) ?> €</td></tr>
            <tr><th scope="row">TVA (<?= e(Montants::decimal((int) $devis['tauxTvaBp'])) ?> %)</th><td><?= e(Montants::decimal((int) $devis['tvaCentimes'])) ?> €</td></tr>
            <tr class="doc-final"><th scope="row">Total TTC</th><td><?= e(Montants::decimal((int) $devis['totalTtcCentimes'])) ?> €</td></tr>
        </tbody>
    </table>
</article>
