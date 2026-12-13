<!-- This fragment is shared by the browser, print layout and Dompdf. It has no navigation. -->
<article class="proforma" aria-labelledby="titre-proforma">
    <header class="proforma-header">
        <p class="proforma-brand">Lavage Auto</p>
        <h1 id="titre-proforma">DEVIS PROFORMA</h1>
        <!-- The controller formats the saved date in Paris time before loading this template. -->
        <p>N° <strong id="numero-devis"><?= htmlspecialchars((string) $idDevis, ENT_QUOTES, 'UTF-8') ?></strong>
            <span class="proforma-date">Émis le <strong id="date-devis"><?= htmlspecialchars($dateAffichee, ENT_QUOTES, 'UTF-8') ?></strong></span></p>
    </header>

    <!-- Escape saved details so characters such as < and & are displayed as text. -->
    <section class="proforma-section" aria-labelledby="titre-client">
        <h2 id="titre-client">Destinataire</h2>
        <p><strong id="nom-client"><?= htmlspecialchars($devis['prenom'] . ' ' . $devis['nom'], ENT_QUOTES, 'UTF-8') ?></strong></p>
        <p id="adresse-client"><?= htmlspecialchars($devis['adresse'], ENT_QUOTES, 'UTF-8') ?></p>
        <p id="telephone-client"><?= htmlspecialchars($devis['telephone'], ENT_QUOTES, 'UTF-8') ?></p>
        <p id="mail-client"><?= htmlspecialchars($devis['mail'], ENT_QUOTES, 'UTF-8') ?></p>
    </section>

    <section class="proforma-section" aria-labelledby="titre-article">
        <h2 id="titre-article">Article</h2>
        <!-- A regular table keeps the saved prices aligned in both the PDF and the browser. -->
        <table class="proforma-article">
            <thead>
                <tr>
                    <th scope="col">Désignation</th>
                    <th scope="col" class="proforma-quantity">Qté</th>
                    <th scope="col" class="proforma-price">Prix unitaire HT</th>
                    <th scope="col" class="proforma-price">Total HT</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><span class="proforma-category" id="categorie-article"><?= htmlspecialchars($categorieAffichee, ENT_QUOTES, 'UTF-8') ?></span>
                        <strong id="nom-article"><?= htmlspecialchars($devis['nomArticle'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                    <td class="proforma-quantity" id="quantite-article"><?= htmlspecialchars((string) $quantiteAffichee, ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="proforma-price" id="prix-unitaire-ht"><?= htmlspecialchars($prixUnitaireAffiche, ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="proforma-price"><?= htmlspecialchars($montantsAffiches['totalHtCentimes'], ENT_QUOTES, 'UTF-8') ?></td>
                </tr>
            </tbody>
        </table>
        <!-- Use only the saved description. Plain CSS preserves its line breaks after escaping. -->
        <p class="proforma-description" id="description-article"><?= htmlspecialchars($descriptionAffichee, ENT_QUOTES, 'UTF-8') ?></p>
    </section>

    <!-- These are the saved monetary values formatted by the controller. -->
    <table class="proforma-totaux">
        <caption>Récapitulatif</caption>
        <tbody>
            <tr><th scope="row">Total HT</th><td id="total-ht"><?= htmlspecialchars($montantsAffiches['totalHtCentimes'], ENT_QUOTES, 'UTF-8') ?></td></tr>
            <tr><th scope="row">Taux de TVA</th><td id="taux-tva"><?= htmlspecialchars($tauxAffiche, ENT_QUOTES, 'UTF-8') ?></td></tr>
            <tr><th scope="row">Montant de la TVA</th><td id="montant-tva"><?= htmlspecialchars($montantsAffiches['tvaCentimes'], ENT_QUOTES, 'UTF-8') ?></td></tr>
            <tr class="proforma-total"><th scope="row">Total TTC</th><td id="total-ttc"><?= htmlspecialchars($montantsAffiches['totalTtcCentimes'], ENT_QUOTES, 'UTF-8') ?></td></tr>
        </tbody>
    </table>
</article>
