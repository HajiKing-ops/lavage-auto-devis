<?php
// The controller already checked session access and loaded the saved quotation.
$titrePage = 'Devis enregistré';
require_once __DIR__ . '/layouts/header.php';
?>

<header class="page-intro">
    <h1>Devis enregistré</h1>
    <p>Devis n° <?= htmlspecialchars((string) $idDevis, ENT_QUOTES, 'UTF-8') ?></p>
</header>

<!-- Show information from the saved header and line. Escape customer and catalogue text. -->
<div class="quote-layout">
    <section class="form-panel">
        <h2>Coordonnées</h2>
        <p><?= htmlspecialchars($devis['prenom'] . ' ' . $devis['nom'], ENT_QUOTES, 'UTF-8') ?></p>
        <p><?= htmlspecialchars($devis['adresse'], ENT_QUOTES, 'UTF-8') ?></p>
        <p><?= htmlspecialchars($devis['telephone'], ENT_QUOTES, 'UTF-8') ?></p>
        <p><?= htmlspecialchars($devis['mail'], ENT_QUOTES, 'UTF-8') ?></p>
    </section>

    <section class="quote-summary">
        <h2><?= htmlspecialchars($devis['nomArticle'], ENT_QUOTES, 'UTF-8') ?></h2>
        <?php if ($devis['descriptionArticle'] === null || $devis['descriptionArticle'] === ''): ?>
            <p class="quote-note">Description indisponible.</p>
        <?php else: ?>
            <p class="quote-note"><?= htmlspecialchars($devis['descriptionArticle'], ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
        <?php if ($ligne['categorie'] === 'produit'): ?>
            <p>Quantité : <?= htmlspecialchars((string) $ligne['quantite_'], ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <!-- Display the saved totals prepared by the controller, without recalculating the quotation. -->
        <dl class="estimate">
            <dt>Total HT</dt>
            <dd id="total-ht"><?= htmlspecialchars($montantsAffiches['totalHtCentimes'], ENT_QUOTES, 'UTF-8') ?></dd>
            <dt>Taux de TVA</dt>
            <dd id="taux-tva"><?= htmlspecialchars($tauxAffiche, ENT_QUOTES, 'UTF-8') ?></dd>
            <dt>Montant de la TVA</dt>
            <dd id="montant-tva"><?= htmlspecialchars($montantsAffiches['tvaCentimes'], ENT_QUOTES, 'UTF-8') ?></dd>
            <dt class="estimate-total">Total TTC</dt>
            <dd class="estimate-total" id="total-ttc"><?= htmlspecialchars($montantsAffiches['totalTtcCentimes'], ENT_QUOTES, 'UTF-8') ?></dd>
        </dl>
        <a class="button button-accent" href="index.php?page=devis">Faire un autre devis</a>
    </section>
</div>

<?php require_once __DIR__ . '/layouts/footer.php'; ?>
