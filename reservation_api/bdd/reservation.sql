CREATE DATABASE IF NOT EXISTS reservation;
USE reservation;

CREATE TABLE IF NOT EXISTS reservations (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    equipement_id    INT NOT NULL,    -- juste un numéro : l'équipement est dans la base du catalogue
    club_id          INT NOT NULL,    -- le numéro du compte (il vient du jeton)
    club_nom         VARCHAR(100) NOT NULL,
    date_reservation DATE NOT NULL,
    heure_debut      TIME NOT NULL,
    heure_fin        TIME NOT NULL,
    created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) CHARACTER SET utf8mb4;
