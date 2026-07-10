-- ============================================================
-- MISE A JOUR : permettre une lecon via lien externe (en plus
-- de l'upload de fichier). A executer sur une base existante.
-- ============================================================

USE lms_db;

ALTER TABLE lecons
    ADD COLUMN source_type ENUM('upload', 'lien') NOT NULL DEFAULT 'upload' AFTER type_contenu;

-- chemin_fichier stocke maintenant soit :
--   - le nom du fichier uploade (source_type = 'upload'), comme avant
--   - l'URL complete du lien externe (source_type = 'lien')
