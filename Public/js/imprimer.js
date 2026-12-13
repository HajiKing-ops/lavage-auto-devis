// This script only runs on the saved quotation page.
const boutonImprimer = document.getElementById('imprimer-devis');

// Ask the browser to open its print dialog for the current page.
// The print stylesheet keeps only the shared proforma document on paper.
boutonImprimer.addEventListener('click', function () {
    window.print();
});
