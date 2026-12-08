-- MariaDB 10.4 : exécuter une fois sur le schéma initial, avant seed.sql.
-- Les contraintes refusent les données historiques invalides sans les corriger.
ALTER TABLE prestation ADD CONSTRAINT ck_prestation_prix CHECK (prix >= 0);
ALTER TABLE produit ADD CONSTRAINT ck_produit_prix CHECK (prix >= 0);
ALTER TABLE Asso_3 ADD CONSTRAINT ck_service_devis_prix CHECK (deviPrix >= 0);
ALTER TABLE Asso_4 ADD CONSTRAINT ck_produit_devis_prix CHECK (deviPrix >= 0);

-- NULL conserve le sens « inconnu » pour les devis antérieurs à la migration.
ALTER TABLE deviProfoma
    MODIFY telephone VARCHAR(35) NOT NULL,
    ADD creeLe DATETIME NULL,
    ADD nomArticle VARCHAR(50) NULL,
    ADD descriptionArticle TEXT NULL,
    ADD tauxTvaBp SMALLINT UNSIGNED NULL,
    ADD totalHtCentimes BIGINT UNSIGNED NULL,
    ADD tvaCentimes BIGINT UNSIGNED NULL,
    ADD totalTtcCentimes BIGINT UNSIGNED NULL;
