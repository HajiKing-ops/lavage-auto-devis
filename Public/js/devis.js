// The DOM is the browser's representation of the HTML page.
// getElementById finds each element by the id written in the form.
const formulaire = document.getElementById('devis');
const categorie = document.getElementById('categorie');
const article = document.getElementById('article');
const champQuantite = document.getElementById('champ-quantite');
const quantite = document.getElementById('quantite');
const articleResume = document.getElementById('article-resume');
const articleNom = document.getElementById('article-nom');
const articleDescription = document.getElementById('article-description');
const prixUnitaire = document.getElementById('prix-unitaire');
const totalHt = document.getElementById('total-ht');
const tauxTvaAffiche = document.getElementById('taux-tva');
const montantTva = document.getElementById('montant-tva');
const totalTtc = document.getElementById('total-ttc');
const messageArticle = document.getElementById('message-article');
const messageQuantite = document.getElementById('message-quantite');
const messageEstimation = document.getElementById('message-estimation');

// Use the approved classroom VAT rate, equal to one fifth of the price before tax.
const tauxTva = 20;

function formaterEuros(centimes) {
    // Keep euros and the last two digits separate to preserve cents even for large totals.
    const resteCentimes = centimes % 100;
    const euros = (centimes - resteCentimes) / 100;
    const decimales = String(resteCentimes).padStart(2, '0');
    return euros.toLocaleString('fr-FR') + ',' + decimales + '\u00a0€';
}

function actualiserEstimation() {
    // Clear the previous amount and messages before checking the current selection.
    prixUnitaire.textContent = '—';
    totalHt.textContent = '—';
    tauxTvaAffiche.textContent = '—';
    montantTva.textContent = '—';
    totalTtc.textContent = '—';
    messageQuantite.textContent = '';
    messageEstimation.textContent = '';
    quantite.removeAttribute('aria-invalid');

    // The option value holds the article ID. The placeholder has an empty value.
    if (article.value === '') {
        return;
    }

    // PHP supplies a decimal price such as "6.90" in data-prix.
    // Split the digits to make cents without multiplying a decimal number.
    const prix = article.selectedOptions[0].dataset.prix;
    if (!/^[0-9]{1,6}\.[0-9]{2}$/.test(prix)) {
        messageEstimation.textContent = 'Le prix de cet article est indisponible.';
        return;
    }
    const partiesPrix = prix.split('.');
    const prixCentimes = Number(partiesPrix[0]) * 100 + Number(partiesPrix[1]);
    prixUnitaire.textContent = formaterEuros(prixCentimes);

    // A service always counts as one unit. A product needs a whole number within the input limits.
    let nombre = 1;
    if (categorie.value === 'produit') {
        nombre = Number(quantite.value);
        const maximum = Number(quantite.max);
        if (!/^[0-9]+$/.test(quantite.value) || nombre < 1 || nombre > maximum) {
            quantite.setAttribute('aria-invalid', 'true');
            messageQuantite.textContent = 'Saisissez un nombre entier de 1 à ' + maximum.toLocaleString('fr-FR') + '.';
            return;
        }
    }

    // This is a preview only. PHP must later read the current database price and recalculate.
    const htCentimes = prixCentimes * nombre;
    if (!Number.isSafeInteger(htCentimes)) {
        messageEstimation.textContent = 'Ce montant est trop élevé pour être estimé avec précision.';
        return;
    }

    // At 20%, divide by five. Remove the remainder before dividing to get exact whole cents.
    // A remainder of three or four is more than half a cent, so round up by one cent.
    const diviseurTva = 100 / tauxTva;
    const resteTva = htCentimes % diviseurTva;
    let tvaCentimes = (htCentimes - resteTva) / diviseurTva;
    if (resteTva * 2 >= diviseurTva) {
        tvaCentimes += 1;
    }

    // Check the final sum too. JavaScript numbers cannot represent every large integer exactly.
    const ttcCentimes = htCentimes + tvaCentimes;
    if (!Number.isSafeInteger(ttcCentimes)) {
        messageEstimation.textContent = 'Ce montant est trop élevé pour être estimé avec précision.';
        return;
    }

    totalHt.textContent = formaterEuros(htCentimes);
    tauxTvaAffiche.textContent = tauxTva + '\u00a0%';
    montantTva.textContent = formaterEuros(tvaCentimes);
    totalTtc.textContent = formaterEuros(ttcCentimes);
}

function changerArticle() {
    // Quantity belongs to the selected product. Start each new product at one unit.
    const articleChoisi = article.value !== '';
    const produitChoisi = articleChoisi && categorie.value === 'produit';
    champQuantite.hidden = !produitChoisi;
    quantite.disabled = !produitChoisi;
    quantite.value = '';
    if (produitChoisi) {
        quantite.value = '1';
    }

    // textContent shows catalogue data as text and prevents it from creating HTML elements.
    articleResume.hidden = !articleChoisi;
    articleNom.textContent = '';
    articleDescription.textContent = '';
    if (articleChoisi) {
        const option = article.selectedOptions[0];
        articleNom.textContent = option.textContent;
        articleDescription.textContent = option.dataset.description;
    }

    // Update amounts after the description and quantity reflect the new article.
    actualiserEstimation();
}

function changerCategorie() {
    // Keep the placeholder and remove the previous category's article options.
    article.options.length = 1;
    article.selectedIndex = 0;
    messageArticle.textContent = '';

    // A template holds the PHP-generated options without displaying them in the form.
    let modele = null;
    if (categorie.value === 'produit') {
        modele = document.getElementById('catalogue-produits');
    } else if (categorie.value === 'prestation') {
        modele = document.getElementById('catalogue-prestations');
    }

    if (modele !== null) {
        const options = modele.content.querySelectorAll('option');
        // Copy each option so the template remains available for the next category change.
        options.forEach(function (option) {
            article.appendChild(option.cloneNode(true));
        });
        if (options.length === 0) {
            messageArticle.textContent = 'Aucun article n’est disponible dans cette catégorie.';
        }
    }

    // Only the placeholder remains when the category is empty or the catalogue has no entries.
    article.disabled = article.options.length === 1;
    changerArticle();
}

function bloquerEnvoi(evenement) {
    // Keep the preview form from sending data, even if a browser tries to submit it with Enter.
    evenement.preventDefault();
}

// Listeners run a function when the visitor changes a selection or edits the quantity.
// change runs after a choice is made. input runs each time the quantity value is edited.
categorie.addEventListener('change', changerCategorie);
article.addEventListener('change', changerArticle);
quantite.addEventListener('input', actualiserEstimation);
formulaire.addEventListener('submit', bloquerEnvoi);

// Set up the form once using the current category.
changerCategorie();
