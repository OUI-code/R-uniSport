CREATE DATABASE IF NOT EXISTS catalogue;
USE catalogue;

CREATE TABLE equipements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(255) NOT NULL,
    type VARCHAR(100) NOT NULL,
    lieu VARCHAR(255),
    capacite INT,
    actif BOOLEAN NOT NULL DEFAULT TRUE
) CHARACTER SET utf8mb4;

-- Équipements de test (chargés une seule fois, au premier démarrage)
INSERT INTO equipements (nom, type, lieu, capacite) VALUES
    ('Salle Hoarau',           'Gymnase',      'Saint-Pierre', 300),
    ('Terrain Bellepierre',    'Terrain',      'Saint-Denis',  22),
    ('Minibus 9 places',       'Minibus',      'Saint-Denis',  9),
    ('Sonorisation portable',  'Sonorisation', 'Saint-Paul',   1),
    ('Lot de 10 chronomètres', 'Chronomètres', 'Le Tampon',    10);
