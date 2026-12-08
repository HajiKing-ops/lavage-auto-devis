-- Sélectionner la base cible avant l'import. Compléter avec migration_001.sql.
SET NAMES utf8mb4;
SET default_storage_engine = InnoDB;
CREATE TABLE IF NOT EXISTS prestation(
   idPrestation INT AUTO_INCREMENT,
   nomPrestation VARCHAR(50)  NOT NULL,
   caracteristique TEXT,
   img VARCHAR(250) ,
   prix DECIMAL(8,2) NOT NULL,
   description VARCHAR(250) ,
   PRIMARY KEY(idPrestation)
);

CREATE TABLE IF NOT EXISTS deviProfoma(
   idDeviProfoma INT AUTO_INCREMENT,
   nom VARCHAR(50) NOT NULL,
   prenom VARCHAR(50) NOT NULL,
   adresse VARCHAR(100) NOT NULL,
   telephone VARCHAR(15) NOT NULL,
   mail VARCHAR(150) NOT NULL,
   PRIMARY KEY(idDeviProfoma)
);

CREATE TABLE IF NOT EXISTS produit(
   idProduit INT AUTO_INCREMENT,
   nomProduit VARCHAR(50)  NOT NULL,
   caracteristique TEXT,
   prix DECIMAL(8,2) NOT NULL,
   description VARCHAR(250),
   img VARCHAR(250) ,
   PRIMARY KEY(idProduit)
);

-- Ces associations relient les clés étrangères de l’article et du devis.
-- La clé primaire composée identifie la ligne. deviPrix conserve le tarif accepté.
CREATE TABLE IF NOT EXISTS Asso_3(
   idPrestation INT,
   idDeviProfoma INT,
   deviPrix DECIMAL(8,2) NOT null,
   PRIMARY KEY(idPrestation, idDeviProfoma),
   FOREIGN KEY(idPrestation) REFERENCES prestation(idPrestation),
   FOREIGN KEY(idDeviProfoma) REFERENCES deviProfoma(idDeviProfoma)
);

CREATE TABLE IF NOT EXISTS Asso_4(
   idDeviProfoma INT,
   idProduit INT,
   quantite_ INT,
   deviPrix DECIMAL(8,2) NOT null, 
   PRIMARY KEY(idDeviProfoma, idProduit),
   FOREIGN KEY(idDeviProfoma) REFERENCES deviProfoma(idDeviProfoma),
   FOREIGN KEY(idProduit) REFERENCES produit(idProduit)
);

-- Les deux triggers protègent la quantité, y compris lors d’une écriture SQL directe.
DELIMITER ;;
CREATE TRIGGER IF NOT EXISTS verifier_quantite_insert
    BEFORE INSERT
        ON Asso_4
        FOR EACH ROW 
        BEGIN  
            if new.quantite_ <= 0 OR new.quantite_ IS null THEN
                SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'the number should be positive';
            END IF;
        END;;

CREATE TRIGGER IF NOT EXISTS verifier_quantite_update
    BEFORE UPDATE
        ON Asso_4
        FOR EACH ROW 
        BEGIN  
            if new.quantite_ <= 0 OR new.quantite_ IS null THEN
                SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'the number should be positive';
            END IF;
        END;;
DELIMITER ;
