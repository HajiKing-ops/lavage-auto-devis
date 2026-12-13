-- Read accented catalogue text as UTF-8.
SET NAMES utf8mb4;
-- Group all eleven inserts so they can be saved together.
START TRANSACTION;

-- Add the six products. The characteristics are for the catalogue and the description is for the quotation.
-- Each INSERT skips the article when its name already exists in the same table.
-- The image paths point to a shared product illustration.
INSERT INTO produit (nomProduit, caracteristique, prix, description, img)
SELECT 'Coffret lavage normal', 'Le coffret lavage normal, permet un lavage simple pour l’extérieur de votre véhicule.
Il est composé de :
– Bouteille de savon ultra moussant
– Éponge désincrustante
– Peau de chamois.', 12.00,
       'Sous réserve de stock disponible. Pas de livraison possible, passez en magasin.', 'images/entretien.jpg'
WHERE NOT EXISTS (SELECT 1 FROM produit WHERE nomProduit = 'Coffret lavage normal');

INSERT INTO produit (nomProduit, caracteristique, prix, description, img)
SELECT 'Coffret lavage prémium', 'Le coffret lavage prémium, permet un lavage efficace pour l’extérieur de votre véhicule.
Il est composé de :
– Bouteille de savon ultra moussant
– Éponge désincrustante
– Peau de chamois
– Pulvérisateur lustrage déperlant
– Microfibre', 21.00,
       'Sous réserve de stock disponible. Pas de livraison possible, passez en magasin.', 'images/entretien.jpg'
WHERE NOT EXISTS (SELECT 1 FROM produit WHERE nomProduit = 'Coffret lavage prémium');

INSERT INTO produit (nomProduit, caracteristique, prix, description, img)
SELECT 'Coffret lavage exclusif', 'Le coffret lavage exclusif, permet un lavage total pour l’extérieur de votre véhicule pour une durabilité maximale.
Il est composé de :
– Bouteille de savon ultra moussant
– Éponge désincrustante
– Peau de chamois
– Pulvérisateur lustrage déperlant
– Microfibre
– Cire lustrante
– Patin d’application de cire', 35.00,
       'Sous réserve de stock disponible. Pas de livraison possible, passez en magasin.', 'images/entretien.jpg'
WHERE NOT EXISTS (SELECT 1 FROM produit WHERE nomProduit = 'Coffret lavage exclusif');

INSERT INTO produit (nomProduit, caracteristique, prix, description, img)
SELECT 'Bouteille de savon ultra moussant', 'Ce savon vous permet la décontamination votre carrosserie et la désincrustation de salissures et goudron.', 6.90,
       'Sous réserve de stock disponible. Pas de livraison possible, passez en magasin.', 'images/entretien.jpg'
WHERE NOT EXISTS (SELECT 1 FROM produit WHERE nomProduit = 'Bouteille de savon ultra moussant');

INSERT INTO produit (nomProduit, caracteristique, prix, description, img)
SELECT 'Pulvérisateur lustrant déperlant', 'Grace à a ce pulvérisateur les salissures adhèrent moins à la carrosserie et évite les traces de calcaire.', 4.90,
       'Sous réserve de stock disponible. Pas de livraison possible, passez en magasin.', 'images/entretien.jpg'
WHERE NOT EXISTS (SELECT 1 FROM produit WHERE nomProduit = 'Pulvérisateur lustrant déperlant');

INSERT INTO produit (nomProduit, caracteristique, prix, description, img)
SELECT 'Cire lustrante', 'Cette cire s’applique sur une carrosserie sèche et permet une brillance extreme.', 16.90,
       'Sous réserve de stock disponible. Pas de livraison possible, passez en magasin.', 'images/entretien.jpg'
WHERE NOT EXISTS (SELECT 1 FROM produit WHERE nomProduit = 'Cire lustrante');

-- Add the five services with the same name check and a shared service illustration.
-- The quotation descriptions include the estimated times and appointment conditions.
INSERT INTO prestation (nomPrestation, caracteristique, prix, description, img)
SELECT 'Lavage extérieur', 'Le lavage extérieur est l’étape indispensable pour une brillance incomparable et un entretien total de votre véhicule.
Carrosserie, vitres et pare-brise et jantes.', 69.00,
       'Temps estimé : 2 heures. prise de rendez-vous nécessaire.', 'images/lavage.jpg'
WHERE NOT EXISTS (SELECT 1 FROM prestation WHERE nomPrestation = 'Lavage extérieur');

INSERT INTO prestation (nomPrestation, caracteristique, prix, description, img)
SELECT 'Lavage intérieur', 'Quoi de mieux que le lavage intérieur pour se sentir agréablement bien dans votre voiture ?
Aspiration, lavage des moquettes et tissus et nettoyage des plastiques.', 59.00,
       'Temps estimé : 1 heure. Prise de rendez-vous nécessaire.', 'images/lavage.jpg'
WHERE NOT EXISTS (SELECT 1 FROM prestation WHERE nomPrestation = 'Lavage intérieur');

INSERT INTO prestation (nomPrestation, caracteristique, prix, description, img)
SELECT 'Lavage extérieur et intérieur', 'Le lavage extérieur et intérieur est la formule all exclusive pour votre voiture et votre bien être de conduite.
carrosserie, vitres et pare-brise, jantes, aspiration, lavage moquettes et tissus et nettoyage des plastiques.', 109.00,
       'Temps estimé : 3 heures. Prise de rendez-vous nécessaire.', 'images/lavage.jpg'
WHERE NOT EXISTS (SELECT 1 FROM prestation WHERE nomPrestation = 'Lavage extérieur et intérieur');

INSERT INTO prestation (nomPrestation, caracteristique, prix, description, img)
SELECT 'Traitement céramique', 'Un traitement céramique est une innovation technologique utilisée pour protéger la carrosserie d''un véhicule.', 39.00,
       'Temps estimé : 1 heure. prise de rendez-vous nécessaire. NB : Nécessite un lavage extérieur au préalable.', 'images/lavage.jpg'
WHERE NOT EXISTS (SELECT 1 FROM prestation WHERE nomPrestation = 'Traitement céramique');

INSERT INTO prestation (nomPrestation, caracteristique, prix, description, img)
SELECT 'Lustrage intégral', 'Il regroupe de multiples techniques qui cherchent à nourrir le vernis ou la peinture d''une carrosserie afin de lui donner un aspect brillant, voire un effet miroir.', 49.00,
       'Temps estimé : 2 heures. prise de rendez-vous nécessaire. NB : Nécessite un lavage extérieur au préalable.', 'images/lavage.jpg'
WHERE NOT EXISTS (SELECT 1 FROM prestation WHERE nomPrestation = 'Lustrage intégral');

-- Save the new catalogue rows together after all inserts have succeeded.
COMMIT;
