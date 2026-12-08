<div class="doc-actions">
    <a class="button" href="?page=pdf&amp;id=<?= e($id) ?>">Télécharger le PDF</a>
    <button class="button secondary" id="imprimer" type="button">Imprimer</button>
    <a href="?page=devis">Faire un autre devis</a>
</div>
<div class="sheet"><?= $document /* Fragment HTML échappé dans document.php. */ ?></div>
<script defer src="js/imprimer.js"></script>
