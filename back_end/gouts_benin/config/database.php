<?php
/**
 * Configuration de la base de données et constantes globales
 */

// Informations de connexion à la base de données
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'gouts_benin');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Sécurité & Chemins
define('JWT_SECRET', 'changez_cette_cle_secrete');
define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('BASE_URL', 'http://localhost/gout_benin/back_end/gouts_benin');
class Database {
    private static ?PDO $instance = null;

    /**
     * Constructeur privé pour empêcher l'instanciation directe
     */
    private function __construct() {}

    /**
     * Empêcher le clonage de l'instance
     */
    private function __clone() {}

    /**
     * Empêcher la désérialisation
     */
    public function __wakeup() {
        throw new Exception("Cannot unserialize a singleton.");
    }

    /**
     * Retourne l'instance unique de connexion PDO (Singleton)
     *
     * @return PDO
     */
    public static function getInstance(): PDO {
        if (self::$instance === null) {
            try {
                $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
                $options = [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ];
                self::$instance = new PDO($dsn, DB_USER, DB_PASS, $options);
            } catch (PDOException $e) {
                // Renvoyer une erreur JSON propre si la connexion échoue
                header('Content-Type: application/json', true, 500);
                echo json_encode([
                    'success' => false,
                    'data' => null,
                    'message' => 'Erreur de connexion à la base de données : ' . $e->getMessage()
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }
        }
        return self::$instance;
    }
}
