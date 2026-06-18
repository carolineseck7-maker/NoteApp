<?php
require_once 'config.php';

class Database {
    private static $instance = null;
    private $connection;

    private function __construct() {
        // Connexion sans sélectionner la base d'abord
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS);
        if ($conn->connect_error) {
            die(json_encode(['error' => 'Connexion MySQL impossible : ' . $conn->connect_error]));
        }
        // Créer la base si elle n'existe pas
        $conn->query("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $conn->select_db(DB_NAME);
        $conn->set_charset('utf8mb4');
        $this->connection = $conn;
        $this->createTables();
    }

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function getConnection() {
        return $this->connection;
    }

    private function createTables() {
        $queries = [
            "CREATE TABLE IF NOT EXISTS modules (
                id INT AUTO_INCREMENT PRIMARY KEY,
                nom VARCHAR(255) NOT NULL,
                description TEXT,
                date_creation DATETIME DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE IF NOT EXISTS notes_cours (
                id INT AUTO_INCREMENT PRIMARY KEY,
                module_id INT NOT NULL,
                titre VARCHAR(255),
                contenu LONGTEXT NOT NULL,
                date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
                date_modification DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (module_id) REFERENCES modules(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE IF NOT EXISTS documents_importes (
                id INT AUTO_INCREMENT PRIMARY KEY,
                module_id INT NOT NULL,
                nom_fichier VARCHAR(255) NOT NULL,
                contenu_texte LONGTEXT,
                type_document VARCHAR(50),
                chemin_fichier VARCHAR(500),
                date_import DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (module_id) REFERENCES modules(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE IF NOT EXISTS exercices (
                id INT AUTO_INCREMENT PRIMARY KEY,
                module_id INT NOT NULL,
                titre VARCHAR(255),
                enonce LONGTEXT NOT NULL,
                correction LONGTEXT,
                date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (module_id) REFERENCES modules(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE IF NOT EXISTS devoirs (
                id INT AUTO_INCREMENT PRIMARY KEY,
                module_id INT NOT NULL,
                titre VARCHAR(255),
                sujet LONGTEXT NOT NULL,
                note_obtenue DECIMAL(5,2),
                correction LONGTEXT,
                date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (module_id) REFERENCES modules(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE IF NOT EXISTS examens (
                id INT AUTO_INCREMENT PRIMARY KEY,
                module_id INT NOT NULL,
                titre VARCHAR(255),
                sujet LONGTEXT NOT NULL,
                note_obtenue DECIMAL(5,2),
                correction LONGTEXT,
                date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (module_id) REFERENCES modules(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        ];

        foreach ($queries as $query) {
            $this->connection->query($query);
        }
    }
}

// Singleton accessible partout
$db = Database::getInstance()->getConnection();
?>
