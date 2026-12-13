-- Select the target database before importing this file on a new installation.
-- Apply migration_001.sql next to add the historical quotation fields.
-- Use UTF-8 for French text and InnoDB for foreign keys and transactions.
SET NAMES utf8mb4;
SET default_storage_engine = InnoDB;

-- Store each service with its catalogue text, saved image path and price.
CREATE TABLE IF NOT EXISTS prestation(
   idPrestation INT AUTO_INCREMENT,
   nomPrestation VARCHAR(50)  NOT NULL,
   caracteristique TEXT,
   img VARCHAR(250) ,
   prix DECIMAL(8,2) NOT NULL,
   description VARCHAR(250) ,
   PRIMARY KEY(idPrestation)
);

-- Give each quotation its own number and store its customer's details.
CREATE TABLE IF NOT EXISTS deviProfoma(
   idDeviProfoma INT AUTO_INCREMENT,
   nom VARCHAR(50) NOT NULL,
   prenom VARCHAR(50) NOT NULL,
   adresse VARCHAR(100) NOT NULL,
   telephone VARCHAR(15) NOT NULL,
   mail VARCHAR(150) NOT NULL,
   PRIMARY KEY(idDeviProfoma)
);

-- Store each product with its catalogue text, saved image path and price.
CREATE TABLE IF NOT EXISTS produit(
   idProduit INT AUTO_INCREMENT,
   nomProduit VARCHAR(50)  NOT NULL,
   caracteristique TEXT,
   prix DECIMAL(8,2) NOT NULL,
   description VARCHAR(250),
   img VARCHAR(250) ,
   PRIMARY KEY(idProduit)
);

-- The two foreign keys link the quotation to its service.
-- The pair identifies the line. deviPrix stores the accepted unit price.
CREATE TABLE IF NOT EXISTS Asso_3(
   idPrestation INT,
   idDeviProfoma INT,
   deviPrix DECIMAL(8,2) NOT null,
   PRIMARY KEY(idPrestation, idDeviProfoma),
   FOREIGN KEY(idPrestation) REFERENCES prestation(idPrestation),
   FOREIGN KEY(idDeviProfoma) REFERENCES deviProfoma(idDeviProfoma)
);

-- Link a quotation to a product and store its quantity and accepted unit price.
CREATE TABLE IF NOT EXISTS Asso_4(
   idDeviProfoma INT,
   idProduit INT,
   quantite_ INT,
   deviPrix DECIMAL(8,2) NOT null, 
   PRIMARY KEY(idDeviProfoma, idProduit),
   FOREIGN KEY(idDeviProfoma) REFERENCES deviProfoma(idDeviProfoma),
   FOREIGN KEY(idProduit) REFERENCES produit(idProduit)
);

-- Change the statement delimiter so the client reads each trigger as one statement.
-- Before an insert, reject a missing, zero or negative product quantity.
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

-- Apply the same rule before an existing product line is updated.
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
-- Restore the normal statement delimiter for the next script.
DELIMITER ;
