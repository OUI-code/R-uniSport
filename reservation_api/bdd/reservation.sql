CREATE DATABASE IF NOT EXISTS reservation;
USE reservation;

CREATE TABLE IF NOT EXISTS reservations (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    equipement_id    INT NOT NULL,
    club_id          INT NOT NULL,
    club_nom         VARCHAR(100) NOT NULL,
    date_reservation DATE NOT NULL,
    heure_debut      TIME NOT NULL,
    heure_fin        TIME NOT NULL,
    created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) CHARACTER SET utf8mb4;

CREATE TABLE IF NOT EXISTS historique_reservations (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    reservation_id   INT NOT NULL,
    action           ENUM('creation', 'annulation') NOT NULL,
    equipement_id    INT NOT NULL,
    club_id          INT NOT NULL,
    date_reservation DATE NOT NULL,
    heure_debut      TIME NOT NULL,
    heure_fin        TIME NOT NULL,
    date_action      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) CHARACTER SET utf8mb4;
