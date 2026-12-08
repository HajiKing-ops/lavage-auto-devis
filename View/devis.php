<header class="page-intro"><h1>Faire un devis</h1><p>Choisissez un produit ou une prestation pour obtenir votre devis proforma.</p></header>
<?php if ($erreur !== ''): ?><p class="alert" role="alert"><?= e($erreur) ?></p><?php endif; ?>
<noscript><p class="alert">Activez JavaScript pour sélectionner un article et calculer votre devis.</p></noscript>
<form id="devis" method="post" action="?page=devis" class="quote-grid" data-taux="<?= e($tauxBp) ?>">
    <input type="hidden" name="ticket" value="<?= e($ticket) ?>">
    <input type="hidden" id="prixCentimes" name="prixCentimes">
    <div class="panel">
        <fieldset><legend>Vos coordonnées</legend>
            <div class="form-fields">
            <?php foreach ([
                ['nom', 'Nom', 'text', 'family-name', 50], ['prenom', 'Prénom', 'text', 'given-name', 50],
                ['adresse', 'Adresse', 'text', 'street-address', 100], ['telephone', 'Téléphone', 'tel', 'tel', 35],
                ['mail', 'Mail', 'email', 'email', 150],
            ] as [$cle, $label, $type, $auto, $longueur]): ?>
                <label for="<?= e($cle) ?>"><?= e($label) ?>
                    <input id="<?= e($cle) ?>" name="<?= e($cle) ?>" type="<?= e($type) ?>" autocomplete="<?= e($auto) ?>"
                           required maxlength="<?= e($longueur) ?>" value="<?= e(is_string($saisie[$cle] ?? null) ? $saisie[$cle] : '') ?>">
                </label>
            <?php endforeach; ?>
            </div>
        </fieldset>
        <fieldset><legend>Votre sélection</legend>
            <label for="categorie">Catégorie</label>
            <select id="categorie" name="categorie" required>
                <option value="">Choisir une catégorie</option><option value="produit">Produit</option><option value="prestation">Prestation</option>
            </select>
            <label for="article">Article</label>
            <select id="article" name="article" required disabled><option value="">Choisir un article</option></select>
            <div id="champ-quantite" hidden>
                <label for="quantite">Quantité</label>
                <input type="number" id="quantite" name="quantite" min="1" step="1" max="<?= Montants::MAX_QUANTITE ?>" value="1" disabled required>
            </div>
        </fieldset>
    </div>
    <aside class="panel recap" aria-label="Aperçu du devis">
        <h2>Votre devis</h2>
        <div aria-live="polite" aria-atomic="true">
            <h3 id="selection">Aucun article sélectionné</h3><p id="description"></p>
            <dl class="totaux">
                <dt>Prix unitaire HT</dt><dd id="unitaire">—</dd>
                <dt>Total HT</dt><dd id="ht">—</dd>
                <dt>TVA (<?= e(Montants::decimal($tauxBp)) ?> %)</dt><dd id="tva">—</dd>
                <dt><strong>Total TTC</strong></dt><dd id="ttc">—</dd>
            </dl>
        </div>
        <button id="etablir" class="button" type="submit" disabled>Établir le devis</button>
    </aside>
</form>
<?php foreach ($catalogues as $cle => $articles): ?>
<template id="options-<?= e($cle) ?>">
    <select><?php foreach ($articles as $article): ?>
        <option value="<?= e($article['id']) ?>" data-prix="<?= e(Montants::centimes($article['prix'])) ?>"
                data-description="<?= e($article['description'] ?? '') ?>"><?= e($article['nom']) ?></option>
    <?php endforeach; ?></select>
</template>
<?php endforeach; ?>
<script defer src="js/devis.js"></script>
