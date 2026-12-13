<?php
// The controller supplies $produits and $prestations for the catalogue options below.
$titrePage = 'Faire un devis';
require_once __DIR__ . '/layouts/header.php';
?>

<header class="page-intro">
    <h1>Faire un devis</h1>
    <p>Renseignez vos coordonnées et choisissez un produit ou une prestation.</p>
</header>

<!-- Labels are linked to inputs by matching for and id values. The controller will validate submitted data later. -->
<form id="devis" class="quote-layout" method="post" action="index.php?page=devis">
    <div class="form-panel">
        <fieldset>
            <legend>Vos coordonnées</legend>
            <!-- Autocomplete helps the browser fill in the right kind of contact information. -->
            <div class="contact-grid">
                <div class="form-field">
                    <label for="nom">Nom</label>
                    <input type="text" id="nom" name="nom" autocomplete="family-name" maxlength="50" required>
                </div>
                <div class="form-field">
                    <label for="prenom">Prénom</label>
                    <input type="text" id="prenom" name="prenom" autocomplete="given-name" maxlength="50" required>
                </div>
                <div class="form-field field-wide">
                    <label for="adresse">Adresse</label>
                    <input type="text" id="adresse" name="adresse" autocomplete="street-address" maxlength="100" required>
                </div>
                <div class="form-field">
                    <label for="telephone">Téléphone</label>
                    <input type="tel" id="telephone" name="telephone" autocomplete="tel" maxlength="35" required>
                </div>
                <div class="form-field">
                    <label for="mail">Mail</label>
                    <input type="email" id="mail" name="mail" autocomplete="email" maxlength="150" required>
                </div>
            </div>
        </fieldset>

        <!-- JavaScript will fill the article list from the selected category and enable the right controls. -->
        <fieldset>
            <legend>Votre sélection</legend>
            <div class="contact-grid">
                <div class="form-field">
                    <label for="categorie">Catégorie</label>
                    <select id="categorie" name="categorie" required>
                        <option value="">Sélectionner une catégorie</option>
                        <option value="produit">Produit</option>
                        <option value="prestation">Prestation</option>
                    </select>
                </div>
                <div class="form-field">
                    <label for="article">Article</label>
                    <select id="article" name="article" required disabled>
                        <option value="">Sélectionner un article</option>
                    </select>
                </div>
                <!-- Keep quantity hidden and disabled until the JavaScript enables it for products. -->
                <div class="form-field" id="champ-quantite" hidden>
                    <label for="quantite">Quantité</label>
                    <input type="number" id="quantite" name="quantite" min="1" step="1" value="1" required disabled>
                </div>
            </div>
        </fieldset>
    </div>

    <section class="quote-summary" aria-labelledby="titre-estimation">
        <h2 id="titre-estimation">Estimation</h2>

        <!-- The list pairs each label with its future value. A dash means no amount has been calculated. -->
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

        <!-- Submission stays disabled until PHP can validate and save a quotation safely. -->
        <button class="button" type="submit" id="etablir" aria-describedby="devis-indisponible" disabled>Établir le devis</button>
        <p class="quote-note" id="devis-indisponible">L’établissement d’un devis est temporairement indisponible.</p>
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

<?php require_once __DIR__ . '/layouts/footer.php'; ?>
