<?php
// The controller supplies $produits and $prestations for the catalogue options below.
$titrePage = 'Faire un devis';
require_once __DIR__ . '/layouts/header.php';
?>

<header class="page-intro">
    <h1>Faire un devis</h1>
    <p>Renseignez vos coordonnées et choisissez un produit ou une prestation.</p>
</header>

<?php if ($erreurs !== []): ?>
    <!-- The controller supplies French messages. Escape each message before showing it as text. -->
    <div class="notice form-message" role="alert">
        <p>Vérifiez votre formulaire.</p>
        <ul>
            <?php foreach ($erreurs as $message): ?>
                <li><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<!-- The data attributes restore a valid selection after an error and give JavaScript the configured VAT rate. -->
<form id="devis" class="quote-layout" method="post" action="index.php?page=devis"
      data-taux-tva-bp="<?= TAUX_TVA_BP ?>"
      data-article="<?= htmlspecialchars((string) $idArticle, ENT_QUOTES, 'UTF-8') ?>"
      data-quantite="<?= htmlspecialchars((string) $quantite, ENT_QUOTES, 'UTF-8') ?>">
    <!-- The token is linked to this session. The expected price is only used to check for a change. -->
    <input type="hidden" name="jeton" value="<?= htmlspecialchars($jeton, ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" id="prix-attendu" name="prixAttendu" value="">
    <div class="form-panel">
        <fieldset>
            <legend>Vos coordonnées</legend>
            <!-- Labels use matching IDs. Escape the accepted values that the controller returns after an error. -->
            <div class="contact-grid">
                <div class="form-field">
                    <label for="nom">Nom</label>
                    <input type="text" id="nom" name="nom" autocomplete="family-name" maxlength="50" required
                           value="<?= htmlspecialchars($client['nom'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div class="form-field">
                    <label for="prenom">Prénom</label>
                    <input type="text" id="prenom" name="prenom" autocomplete="given-name" maxlength="50" required
                           value="<?= htmlspecialchars($client['prenom'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div class="form-field field-wide">
                    <label for="adresse">Adresse</label>
                    <input type="text" id="adresse" name="adresse" autocomplete="street-address" maxlength="100" required
                           value="<?= htmlspecialchars($client['adresse'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div class="form-field">
                    <label for="telephone">Téléphone</label>
                    <input type="tel" id="telephone" name="telephone" autocomplete="tel" maxlength="35" required
                           value="<?= htmlspecialchars($client['telephone'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div class="form-field">
                    <label for="mail">Mail</label>
                    <input type="email" id="mail" name="mail" autocomplete="email" maxlength="150" required
                           value="<?= htmlspecialchars($client['mail'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                </div>
            </div>
        </fieldset>

        <!-- JavaScript fills the article list from the selected category and enables the right controls. -->
        <fieldset>
            <legend>Votre sélection</legend>
            <div class="contact-grid">
                <div class="form-field">
                    <label for="categorie">Catégorie</label>
                    <select id="categorie" name="categorie" required>
                        <option value="">Sélectionner une catégorie</option>
                        <option value="produit"<?php if ($categorie === 'produit') { echo ' selected'; } ?>>Produit</option>
                        <option value="prestation"<?php if ($categorie === 'prestation') { echo ' selected'; } ?>>Prestation</option>
                    </select>
                </div>
                <div class="form-field">
                    <label for="article">Article</label>
                    <select id="article" name="article" required disabled>
                        <option value="">Sélectionner un article</option>
                    </select>
                    <p class="form-message" id="message-article" role="status"></p>
                </div>
                <!-- Keep quantity hidden and disabled until the JavaScript enables it for products. -->
                <div class="form-field" id="champ-quantite" hidden>
                    <label for="quantite">Quantité</label>
                    <!-- The maximum is the largest value the signed INT column can store. -->
                    <input type="number" id="quantite" name="quantite" min="1" max="<?= MAX_ENTIER_DEVIS ?>"
                           step="1" aria-describedby="message-quantite" required disabled>
                    <p class="form-message" id="message-quantite" role="status"></p>
                </div>
            </div>
        </fieldset>
    </div>

    <section class="quote-summary" aria-labelledby="titre-estimation">
        <h2 id="titre-estimation">Estimation</h2>

        <!-- JavaScript fills this area with text from the selected option. -->
        <div class="article-resume" id="article-resume" hidden>
            <p><strong id="article-nom"></strong></p>
            <p id="article-description"></p>
            <p>Prix unitaire HT : <strong id="prix-unitaire">—</strong></p>
        </div>

        <!-- The list pairs each label with its preview value. A dash means no amount has been calculated. -->
        <dl class="estimate" aria-live="polite">
            <dt>Total HT</dt>
            <dd id="total-ht">—</dd>
            <dt>Taux de TVA</dt>
            <dd id="taux-tva">—</dd>
            <dt>Montant de la TVA</dt>
            <dd id="montant-tva">—</dd>
            <dt class="estimate-total">Total TTC</dt>
            <dd class="estimate-total" id="total-ttc">—</dd>
        </dl>
        <p class="form-message" id="message-estimation" role="status"></p>

        <!-- JavaScript enables the button once it has an exact estimate. PHP validates the POST separately. -->
        <button class="button" type="submit" id="etablir" disabled>Établir le devis</button>
    </section>
</form>

<!-- Templates keep the database options out of the visible form until JavaScript copies them. -->
<!-- Escape names and attribute values so database text cannot change the HTML structure. -->
<template id="catalogue-produits">
    <select>
        <?php foreach ($produits as $produit): ?>
            <option value="<?= htmlspecialchars((string) $produit['idProduit'], ENT_QUOTES, 'UTF-8') ?>"
                    data-prix="<?= htmlspecialchars((string) $produit['prix'], ENT_QUOTES, 'UTF-8') ?>"
                    data-description="<?= htmlspecialchars($produit['description'] ?? '', ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($produit['nomProduit'], ENT_QUOTES, 'UTF-8') ?></option>
        <?php endforeach; ?>
    </select>
</template>
<template id="catalogue-prestations">
    <select>
        <?php foreach ($prestations as $prestation): ?>
            <option value="<?= htmlspecialchars((string) $prestation['idPrestation'], ENT_QUOTES, 'UTF-8') ?>"
                    data-prix="<?= htmlspecialchars((string) $prestation['prix'], ENT_QUOTES, 'UTF-8') ?>"
                    data-description="<?= htmlspecialchars($prestation['description'] ?? '', ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($prestation['nomPrestation'], ENT_QUOTES, 'UTF-8') ?></option>
        <?php endforeach; ?>
    </select>
</template>

<!-- defer waits for the page and both templates to be available before running the script. -->
<script src="Public/js/devis.js" defer></script>

<?php require_once __DIR__ . '/layouts/footer.php'; ?>
