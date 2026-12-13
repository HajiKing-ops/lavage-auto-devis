-- On a new installation, run this file after schema.sql and before seed.sql.
-- The four checks reject negative prices in the catalogue and in quotation lines.
-- IF NOT EXISTS lets the script skip checks that have already been added.
ALTER TABLE prestation ADD CONSTRAINT IF NOT EXISTS ck_prestation_prix CHECK (prix >= 0);
ALTER TABLE produit ADD CONSTRAINT IF NOT EXISTS ck_produit_prix CHECK (prix >= 0);
ALTER TABLE Asso_3 ADD CONSTRAINT IF NOT EXISTS ck_service_devis_prix CHECK (deviPrix >= 0);
ALTER TABLE Asso_4 ADD CONSTRAINT IF NOT EXISTS ck_produit_devis_prix CHECK (deviPrix >= 0);

-- Allow longer phone numbers and store the accepted article name and description.
-- Store the VAT rate in basis points and the totals in cents.
-- NULL means an older quotation may have no value for that field.
ALTER TABLE deviProfoma
    MODIFY telephone VARCHAR(35) NOT NULL,
    ADD COLUMN IF NOT EXISTS creeLe DATETIME NULL,
    ADD COLUMN IF NOT EXISTS nomArticle VARCHAR(50) NULL,
    ADD COLUMN IF NOT EXISTS descriptionArticle TEXT NULL,
    ADD COLUMN IF NOT EXISTS tauxTvaBp SMALLINT UNSIGNED NULL,
    ADD COLUMN IF NOT EXISTS totalHtCentimes BIGINT UNSIGNED NULL,
    ADD COLUMN IF NOT EXISTS tvaCentimes BIGINT UNSIGNED NULL,
    ADD COLUMN IF NOT EXISTS totalTtcCentimes BIGINT UNSIGNED NULL;
