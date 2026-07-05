<?php
/**
 * database.php
 * Fournit une connexion PDO unique (singleton) a la base MySQL.
 */

require_once __DIR__ . '/config.php';

class Database
{
    private static ?PDO $instance = null;

    public static function getConnection(): PDO
    {
        if (self::$instance === null) {
            $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;

            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];

            try {
                self::$instance = new PDO($dsn, DB_USER, DB_PASS, $options);
            } catch (PDOException $e) {
                // En production, ne jamais afficher le message d'erreur brut a l'utilisateur
                if (APP_ENV === 'development') {
                    die('Erreur de connexion a la base de donnees : ' . $e->getMessage());
                }
                die('Une erreur est survenue. Veuillez reessayer plus tard.');
            }
        }

        return self::$instance;
    }
}
