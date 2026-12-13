<?php
// The controller already checked session access and prepared the historical values.
$titrePage = 'Devis enregistré';
$afficherProforma = true;
require_once __DIR__ . '/layouts/header.php';
?>

<div class="proforma-page">
    <!-- The controls are part of the website. Print CSS hides them and the PDF never loads them. -->
    <div class="proforma-controls">
        <p>Votre devis a été enregistré.</p>
        <div class="proforma-actions">
            <button type="button" class="button" id="imprimer-devis">Imprimer le devis</button>
            <!-- Only the validated quotation ID travels in the URL. The controller checks access again. -->
            <a class="button button-accent" href="index.php?page=devis&amp;id=<?= $idDevis ?>&amp;format=pdf">Télécharger le PDF</a>
            <a class="button" href="index.php?page=devis">Faire un autre devis</a>
        </div>
    </div>

    <?php require __DIR__ . '/layouts/documentDevis.php'; ?>
</div>

<!-- Load the printing script only on the quotation page. -->
<script src="Public/js/imprimer.js" defer></script>
<?php require_once __DIR__ . '/layouts/footer.php'; ?>
