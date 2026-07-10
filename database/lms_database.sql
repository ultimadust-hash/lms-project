-- ============================================================
-- BASE DE DONNEES DU LMS (Learning Management System)
-- Technologies cibles : MySQL 5.7+ / 8.0
-- ============================================================

CREATE DATABASE IF NOT EXISTS lms_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE lms_db;

-- ============================================================
-- 1. UTILISATEURS
-- ============================================================
-- Une seule table pour les 3 profils (etudiant, enseignant, admin)
-- distingues par la colonne "role".
-- Un enseignant doit etre valide par un admin avant de publier.
-- ============================================================
CREATE TABLE users (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom             VARCHAR(100) NOT NULL,
    prenom          VARCHAR(100) NOT NULL,
    email           VARCHAR(150) NOT NULL UNIQUE,
    mot_de_passe    VARCHAR(255) NOT NULL,          -- password_hash() en PHP
    role            ENUM('etudiant','enseignant','admin') NOT NULL,
    statut          ENUM('en_attente','valide','rejete') NOT NULL DEFAULT 'en_attente',
    photo_profil    VARCHAR(255) DEFAULT NULL,
    date_creation   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_maj        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Les etudiants et admins sont consideres "valides" des l'inscription.
-- Seuls les enseignants passent par une validation manuelle de l'admin.
-- (a gerer cote application : lors de l'inscription, si role='etudiant'
--  ou 'admin', statut = 'valide' automatiquement)

-- ============================================================
-- 1bis. CANDIDATURES ENSEIGNANTS
-- ============================================================
-- Un enseignant ne "s'inscrit" pas simplement : il postule avec
-- son domaine d'expertise, une motivation, et un CV optionnel.
-- L'admin examine cette candidature avant de valider le compte.
-- ============================================================
CREATE TABLE candidatures_enseignants (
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

-- ============================================================
-- 2. MODULES (crees par l'admin)
-- ============================================================
CREATE TABLE modules (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    titre           VARCHAR(150) NOT NULL,
    description     TEXT,
    admin_id        INT UNSIGNED NOT NULL,
    statut          ENUM('actif','inactif') NOT NULL DEFAULT 'actif',
    date_creation   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_modules_admin
        FOREIGN KEY (admin_id) REFERENCES users(id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- 3. COURS (crees par l'enseignant, rattaches a un module)
-- ============================================================
CREATE TABLE cours (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    titre           VARCHAR(150) NOT NULL,
    description     TEXT,
    module_id       INT UNSIGNED NOT NULL,
    enseignant_id   INT UNSIGNED NOT NULL,
    statut          ENUM('brouillon','publie','archive') NOT NULL DEFAULT 'brouillon',
    ordre           INT UNSIGNED NOT NULL DEFAULT 0,
    date_creation   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_cours_module
        FOREIGN KEY (module_id) REFERENCES modules(id)
        ON DELETE CASCADE ON UPDATE CASCADE,

    CONSTRAINT fk_cours_enseignant
        FOREIGN KEY (enseignant_id) REFERENCES users(id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- 4. LECONS (rattachees a un cours) - PDF ou VIDEO
-- ============================================================
CREATE TABLE lecons (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    cours_id        INT UNSIGNED NOT NULL,
    titre           VARCHAR(150) NOT NULL,
    description     TEXT,
    type_contenu    ENUM('pdf','video') NOT NULL,
    source_type     ENUM('upload','lien') NOT NULL DEFAULT 'upload',
    chemin_fichier  VARCHAR(500) NOT NULL,      -- nom du fichier uploade, OU url complete si source_type = 'lien'
    duree_video     INT UNSIGNED DEFAULT NULL,  -- en secondes, si type = video
    ordre           INT UNSIGNED NOT NULL DEFAULT 0,  -- position dans le cours
    date_creation   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_lecons_cours
        FOREIGN KEY (cours_id) REFERENCES cours(id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- 5. EVALUATIONS (une evaluation optionnelle par lecon)
-- ============================================================
CREATE TABLE evaluations (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    lecon_id            INT UNSIGNED NOT NULL UNIQUE, -- 1 evaluation max par lecon
    titre               VARCHAR(150) NOT NULL,
    note_min_reussite   DECIMAL(5,2) NOT NULL DEFAULT 50.00, -- seuil de reussite en %
    tentatives_max      INT UNSIGNED DEFAULT NULL,  -- NULL = illimite
    date_creation       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_evaluations_lecon
        FOREIGN KEY (lecon_id) REFERENCES lecons(id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- 6. QUESTIONS de l'evaluation
-- ============================================================
CREATE TABLE questions (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    evaluation_id   INT UNSIGNED NOT NULL,
    enonce          TEXT NOT NULL,
    type            ENUM('choix_unique','choix_multiple') NOT NULL DEFAULT 'choix_unique',
    points          DECIMAL(5,2) NOT NULL DEFAULT 1.00,
    ordre           INT UNSIGNED NOT NULL DEFAULT 0,

    CONSTRAINT fk_questions_evaluation
        FOREIGN KEY (evaluation_id) REFERENCES evaluations(id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- 7. REPONSES possibles a une question
-- ============================================================
CREATE TABLE reponses (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    question_id     INT UNSIGNED NOT NULL,
    texte           VARCHAR(500) NOT NULL,
    est_correcte    TINYINT(1) NOT NULL DEFAULT 0,
    ordre           INT UNSIGNED NOT NULL DEFAULT 0,

    CONSTRAINT fk_reponses_question
        FOREIGN KEY (question_id) REFERENCES questions(id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- 8. INSCRIPTIONS des etudiants aux modules
-- ============================================================
CREATE TABLE inscriptions (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    etudiant_id         INT UNSIGNED NOT NULL,
    module_id           INT UNSIGNED NOT NULL,
    date_inscription    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    UNIQUE KEY uq_inscription (etudiant_id, module_id),

    CONSTRAINT fk_inscriptions_etudiant
        FOREIGN KEY (etudiant_id) REFERENCES users(id)
        ON DELETE CASCADE ON UPDATE CASCADE,

    CONSTRAINT fk_inscriptions_module
        FOREIGN KEY (module_id) REFERENCES modules(id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- 9. SUIVI DE LECTURE (une lecon est "terminee" quand
--    l'etudiant a lu le PDF / termine la video)
-- ============================================================
CREATE TABLE suivi_lecons (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    etudiant_id     INT UNSIGNED NOT NULL,
    lecon_id        INT UNSIGNED NOT NULL,
    statut          ENUM('non_commence','en_cours','termine') NOT NULL DEFAULT 'non_commence',
    date_debut      DATETIME DEFAULT NULL,
    date_fin        DATETIME DEFAULT NULL,

    UNIQUE KEY uq_suivi (etudiant_id, lecon_id),

    CONSTRAINT fk_suivi_etudiant
        FOREIGN KEY (etudiant_id) REFERENCES users(id)
        ON DELETE CASCADE ON UPDATE CASCADE,

    CONSTRAINT fk_suivi_lecon
        FOREIGN KEY (lecon_id) REFERENCES lecons(id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- 10. RESULTATS aux evaluations (historique des tentatives)
-- ============================================================
CREATE TABLE resultats (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    etudiant_id     INT UNSIGNED NOT NULL,
    evaluation_id   INT UNSIGNED NOT NULL,
    note            DECIMAL(5,2) NOT NULL,       -- note obtenue en %
    reussi          TINYINT(1) NOT NULL DEFAULT 0,
    date_passage    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_resultats_etudiant
        FOREIGN KEY (etudiant_id) REFERENCES users(id)
        ON DELETE CASCADE ON UPDATE CASCADE,

    CONSTRAINT fk_resultats_evaluation
        FOREIGN KEY (evaluation_id) REFERENCES evaluations(id)
        ON DELETE CASCADE ON UPDATE CASCADE,

    INDEX idx_resultats_etudiant_eval (etudiant_id, evaluation_id)
) ENGINE=InnoDB;

-- Reponses donnees par l'etudiant a chaque tentative (optionnel,
-- utile pour corriger / afficher le detail apres coup)
CREATE TABLE resultats_details (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    resultat_id     INT UNSIGNED NOT NULL,
    question_id     INT UNSIGNED NOT NULL,
    reponse_id      INT UNSIGNED NOT NULL,

    CONSTRAINT fk_details_resultat
        FOREIGN KEY (resultat_id) REFERENCES resultats(id)
        ON DELETE CASCADE ON UPDATE CASCADE,

    CONSTRAINT fk_details_question
        FOREIGN KEY (question_id) REFERENCES questions(id)
        ON DELETE CASCADE ON UPDATE CASCADE,

    CONSTRAINT fk_details_reponse
        FOREIGN KEY (reponse_id) REFERENCES reponses(id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- 11. CERTIFICATS (attribues quand un module est valide a 100%)
-- ============================================================
CREATE TABLE certificats (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    etudiant_id     INT UNSIGNED NOT NULL,
    module_id       INT UNSIGNED NOT NULL,
    code_verif      VARCHAR(50) NOT NULL UNIQUE,  -- code unique pour verifier l'authenticite
    chemin_pdf      VARCHAR(255) DEFAULT NULL,
    date_obtention  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    UNIQUE KEY uq_certificat (etudiant_id, module_id),

    CONSTRAINT fk_certificats_etudiant
        FOREIGN KEY (etudiant_id) REFERENCES users(id)
        ON DELETE CASCADE ON UPDATE CASCADE,

    CONSTRAINT fk_certificats_module
        FOREIGN KEY (module_id) REFERENCES modules(id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- VUES UTILES POUR LE CALCUL DE LA PROGRESSION
-- ============================================================

-- Progression d'un etudiant sur un cours donne :
-- (nb lecons "reussies" / nb lecons total du cours) * 100
-- Une lecon est consideree "reussie" si :
--   - elle n'a pas d'evaluation -> il suffit qu'elle soit "terminee"
--   - elle a une evaluation -> il faut un resultat "reussi = 1"
CREATE VIEW vue_progression_cours AS
SELECT
    u.id AS etudiant_id,
    c.id AS cours_id,
    c.titre AS cours_titre,
    COUNT(DISTINCT l.id) AS total_lecons,
    COUNT(DISTINCT CASE
        WHEN e.id IS NULL AND sl.statut = 'termine' THEN l.id
        WHEN e.id IS NOT NULL AND r.id IS NOT NULL THEN l.id
        ELSE NULL
    END) AS lecons_validees,
    ROUND(
        100 * COUNT(DISTINCT CASE
            WHEN e.id IS NULL AND sl.statut = 'termine' THEN l.id
            WHEN e.id IS NOT NULL AND r.id IS NOT NULL THEN l.id
            ELSE NULL
        END) / NULLIF(COUNT(DISTINCT l.id), 0)
    , 2) AS pourcentage_progression
FROM users u
JOIN inscriptions i ON i.etudiant_id = u.id
JOIN cours c ON c.module_id = i.module_id AND c.statut = 'publie'
JOIN lecons l ON l.cours_id = c.id
LEFT JOIN evaluations e ON e.lecon_id = l.id
LEFT JOIN suivi_lecons sl ON sl.lecon_id = l.id AND sl.etudiant_id = u.id
LEFT JOIN resultats r ON r.evaluation_id = e.id AND r.etudiant_id = u.id AND r.reussi = 1
WHERE u.role = 'etudiant'
GROUP BY u.id, c.id, c.titre;

-- Progression d'un etudiant sur un module entier (moyenne des cours)
CREATE VIEW vue_progression_module AS
SELECT
    etudiant_id,
    m.id AS module_id,
    m.titre AS module_titre,
    ROUND(AVG(vpc.pourcentage_progression), 2) AS pourcentage_progression
FROM vue_progression_cours vpc
JOIN cours c ON c.id = vpc.cours_id
JOIN modules m ON m.id = c.module_id
GROUP BY etudiant_id, m.id, m.titre;

-- ============================================================
-- DONNEES DE TEST (facultatif - a retirer en production)
-- ============================================================
INSERT INTO users (nom, prenom, email, mot_de_passe, role, statut) VALUES
('Admin', 'Principal', 'admin@lms.local', '$2y$10$exempleHashAAdmin000000000000000000000000000000', 'admin', 'valide'),
('Fotso', 'Jean', 'jean.fotso@lms.local', '$2y$10$exempleHashEnseignant0000000000000000000000000000', 'enseignant', 'valide'),
('Mballa', 'Sarah', 'sarah.mballa@lms.local', '$2y$10$exempleHashEtudiant0000000000000000000000000000000', 'etudiant', 'valide');
