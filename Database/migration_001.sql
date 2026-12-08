-- MariaDB 10.4 : exécuter après schema.sql, avant seed.sql. Reprise possible.
-- Les contraintes refusent les données historiques invalides sans les corriger.
ALTER TABLE prestation ADD CONSTRAINT IF NOT EXISTS ck_prestation_prix CHECK (prix >= 0);
ALTER TABLE produit ADD CONSTRAINT IF NOT EXISTS ck_produit_prix CHECK (prix >= 0);
ALTER TABLE Asso_3 ADD CONSTRAINT IF NOT EXISTS ck_service_devis_prix CHECK (deviPrix >= 0);
ALTER TABLE Asso_4 ADD CONSTRAINT IF NOT EXISTS ck_produit_devis_prix CHECK (deviPrix >= 0);

-- NULL conserve le sens « inconnu » pour les devis antérieurs à la migration.
ALTER TABLE deviProfoma
    MODIFY telephone VARCHAR(35) NOT NULL,
    ADD COLUMN IF NOT EXISTS creeLe DATETIME NULL,
    ADD COLUMN IF NOT EXISTS nomArticle VARCHAR(50) NULL,
    ADD COLUMN IF NOT EXISTS descriptionArticle TEXT NULL,
    ADD COLUMN IF NOT EXISTS tauxTvaBp SMALLINT UNSIGNED NULL,
    ADD COLUMN IF NOT EXISTS totalHtCentimes BIGINT UNSIGNED NULL,
    ADD COLUMN IF NOT EXISTS tvaCentimes BIGINT UNSIGNED NULL,
    ADD COLUMN IF NOT EXISTS totalTtcCentimes BIGINT UNSIGNED NULL;
