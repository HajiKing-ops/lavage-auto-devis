CREATE DATABASE LavageAuto;
use LavageAuto;
CREATE TABLE prestation(
   idPrestation INT AUTO_INCREMENT,
   nomPrestation VARCHAR(50)  NOT NULL,
   caracteristique TEXT,
   img VARCHAR(250) ,
   prix DECIMAL(8,2) NOT NULL,
   description VARCHAR(250) ,
   PRIMARY KEY(idPrestation)
);

CREATE TABLE deviProfoma(
   idDeviProfoma INT AUTO_INCREMENT,
   nom VARCHAR(50) NOT NULL,
   prenom VARCHAR(50) NOT NULL,
   adresse VARCHAR(100) NOT NULL,
   telephone VARCHAR(15) NOT NULL,
   mail VARCHAR(150) NOT NULL,
   PRIMARY KEY(idDeviProfoma)
);

CREATE TABLE produit(
   idProduit INT AUTO_INCREMENT,
   nomProduit VARCHAR(50)  NOT NULL,
   caracteristique TEXT,
   prix DECIMAL(8,2) NOT NULL,
   description VARCHAR(250),
   img VARCHAR(250) ,
   PRIMARY KEY(idProduit)
);

CREATE TABLE Asso_3(
   idPrestation INT,
   idDeviProfoma INT,
   deviPrix DECIMAL(8,2) NOT null,
   PRIMARY KEY(idPrestation, idDeviProfoma),
   FOREIGN KEY(idPrestation) REFERENCES prestation(idPrestation),
   FOREIGN KEY(idDeviProfoma) REFERENCES deviProfoma(idDeviProfoma)
);

CREATE TABLE Asso_4(
   idDeviProfoma INT,
   idProduit INT,
   quantite_ INT,
   deviPrix DECIMAL(8,2) NOT null, 
   PRIMARY KEY(idDeviProfoma, idProduit),
   FOREIGN KEY(idDeviProfoma) REFERENCES deviProfoma(idDeviProfoma),
   FOREIGN KEY(idProduit) REFERENCES produit(idProduit)
);

DELIMITER ;;
CREATE TRIGGER verifier_quantite_insert
    BEFORE INSERT
        ON Asso_4
        FOR EACH ROW 
        BEGIN  
            if new.quantite_ <= 0 OR new.quantite_ IS null THEN
                SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'the number should be positive';
            END IF;
        END;;

CREATE TRIGGER verifier_quantite_update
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