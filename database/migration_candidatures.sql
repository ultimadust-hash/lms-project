-- ============================================================
-- MISE A JOUR : ajout de la table des candidatures enseignants
-- A executer sur une base lms_db existante (sans tout reinitialiser)
-- ============================================================

USE lms_db;

CREATE TABLE IF NOT EXISTS candidatures_enseignants (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id             INT UNSIGNED NOT NULL UNIQUE,
    domaine_expertise   VARCHAR(150) NOT NULL,
    motivation          TEXT NOT NULL,
    cv_fichier          VARCHAR(255) DEFAULT NULL,
    date_candidature    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_candidature_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;
