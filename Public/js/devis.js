'use strict';

const formulaire = document.getElementById('devis');
const categorie = formulaire.elements.categorie;
const article = formulaire.elements.article;
const quantite = formulaire.elements.quantite;
const taux = BigInt(formulaire.dataset.taux);
const confirmer = document.getElementById('etablir');

function euros(centimes) {
    const entiers = (centimes / 100n).toLocaleString('fr-FR');
    const decimales = (centimes % 100n).toString().padStart(2, '0');
    return entiers + ',' + decimales + ' €';
}

function actualiserApercu() {
    const option = article.selectedOptions[0];
    const selection = option && option.value !== '';

    // textContent affiche les libellés de la base sans les interpréter comme du HTML.
    document.getElementById('selection').textContent = selection ? option.textContent : 'Aucun article sélectionné';
    document.getElementById('description').textContent = selection ? option.dataset.description : '';
    formulaire.elements.prixCentimes.value = selection ? option.dataset.prix : '';
    document.getElementById('unitaire').textContent = selection ? euros(BigInt(option.dataset.prix)) : '—';

    const quantiteValide = quantite.disabled || (/^[1-9]\d*$/.test(quantite.value) && quantite.validity.valid);
    confirmer.disabled = !selection || !quantiteValide;
    if (confirmer.disabled) {
        for (const id of ['ht', 'tva', 'ttc']) {
            document.getElementById(id).textContent = '—';
        }
        return;
    }

    // BigInt conserve des centimes entiers, même à la quantité maximale. PHP refait le calcul.
    const nombre = quantite.disabled ? 1n : BigInt(quantite.value);
    const ht = BigInt(option.dataset.prix) * nombre;
    const tva = (ht * taux + 5000n) / 10000n;
    document.getElementById('ht').textContent = euros(ht);
    document.getElementById('tva').textContent = euros(tva);
    document.getElementById('ttc').textContent = euros(ht + tva);
}

function changerCategorie() {
    // Les deux listes sont déjà dans la page. Cloner les options évite une requête réseau.
    article.replaceChildren(new Option('Choisir un article', ''));
    const modele = document.getElementById('options-' + categorie.value);
    if (modele) {
        for (const option of modele.content.querySelectorAll('option')) {
            article.add(option.cloneNode(true));
        }
    }

    // Un changement de catégorie efface la sélection et la quantité précédentes.
    article.disabled = !modele;
    quantite.value = '1';
    quantite.disabled = categorie.value !== 'produit';
    document.getElementById('champ-quantite').hidden = quantite.disabled;
    actualiserApercu();
}

categorie.addEventListener('change', changerCategorie);
article.addEventListener('change', actualiserApercu);
quantite.addEventListener('input', actualiserApercu);
formulaire.addEventListener('submit', () => { confirmer.disabled = true; });
window.addEventListener('pageshow', actualiserApercu);
changerCategorie();
