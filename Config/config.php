<?php

// For this exercise, catalogue prices are before tax and the initial VAT rate is 20%.
// These are educational assumptions. 10,000 basis points equal 100%, so 2,000 equal 20%, or 0.20.
const TAUX_TVA_BP = 2000;

// An article ID, quotation ID or product quantity must fit in a signed INT column.
const MAX_ENTIER_DEVIS = 2147483647;

// An unused quotation form may be submitted for two hours while its PHP session still exists.
const DUREE_FORMULAIRE_DEVIS = 2 * 60 * 60;

// Increase this revision before reopening the site after a database restore or reset.
// The new cookie name stops previous sessions from granting access to reused quotation IDs.
const REVISION_SESSION_DEVIS = 2;
