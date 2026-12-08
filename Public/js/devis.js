'use strict';

const form = document.getElementById('devis');
const category = form.elements.categorie;
const item = form.elements.article;
const quantity = form.elements.quantite;
const rate = BigInt(form.dataset.taux);
const submit = document.getElementById('etablir');

function euros(cents) {
    return (cents / 100n).toLocaleString('fr-FR') + ',' + (cents % 100n).toString().padStart(2, '0') + ' €';
}

function preview() {
    const option = item.selectedOptions[0];
    const selected = Boolean(option && option.value);
    const valid = selected && (quantity.disabled || (/^[1-9]\d*$/.test(quantity.value) && quantity.validity.valid));
    form.elements.prixCentimes.value = selected ? option.dataset.prix : '';
    document.getElementById('selection').textContent = selected ? option.textContent : 'Aucun article sélectionné';
    document.getElementById('description').textContent = selected ? option.dataset.description : '';
    const price = selected ? BigInt(option.dataset.prix) : 0n;
    document.getElementById('unitaire').textContent = selected ? euros(price) : '—';
    const ht = valid ? price * (quantity.disabled ? 1n : BigInt(quantity.value)) : 0n;
    const tva = (ht * rate + 5000n) / 10000n;
    for (const [id, amount] of Object.entries({ht, tva, ttc: ht + tva})) {
        document.getElementById(id).textContent = valid ? euros(amount) : '—';
    }
    submit.disabled = !valid;
}

function changeCategory() {
    item.replaceChildren(new Option('Choisir un article', ''));
    const template = document.getElementById('options-' + category.value);
    if (template) {
        for (const option of template.content.querySelectorAll('option')) {
            item.add(option.cloneNode(true));
        }
    }
    item.disabled = !template;
    quantity.value = '1';
    quantity.disabled = category.value !== 'produit';
    document.getElementById('champ-quantite').hidden = quantity.disabled;
    preview();
}

category.addEventListener('change', changeCategory);
item.addEventListener('change', preview);
quantity.addEventListener('input', preview);
form.addEventListener('submit', () => { submit.disabled = true; });
window.addEventListener('pageshow', preview);
changeCategory();
