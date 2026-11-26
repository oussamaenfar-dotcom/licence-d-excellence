-- Base de données : Licence d'Excellence – Droit privé et transformation digitale
-- À importer dans phpMyAdmin (http://localhost/phpmyadmin) > Importer

CREATE DATABASE IF NOT EXISTS licence_excellence
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE licence_excellence;

CREATE TABLE IF NOT EXISTS questions (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nom          VARCHAR(120)  NOT NULL,
  email        VARCHAR(190)  NOT NULL,
  sujet        VARCHAR(80)   NOT NULL,
  message      TEXT          NOT NULL,
  statut       ENUM('nouvelle','traitee') NOT NULL DEFAULT 'nouvelle',
  note_interne TEXT          NULL,
  ip           VARCHAR(45)   NULL,
  created_at   TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  traitee_le   DATETIME      NULL,
  PRIMARY KEY (id),
  KEY idx_statut (statut),
  KEY idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Exemple (tu peux le supprimer)
INSERT INTO questions (nom, email, sujet, message)
VALUES ('Exemple Étudiant', 'exemple@mail.com', 'Modalités d’accès',
        'Bonjour, quelle est la date limite de dépôt des candidatures ?');
