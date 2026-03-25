<?php
class Database {
    // Đọc thông tin database từ environment variables
    private static function getConfig() {
        return [
            'host'     => getenv('DB_HOST') ?: 'localhost',
            'port'     => getenv('DB_PORT') ?: '3306',
            'username' => getenv('DB_USER') ?: 'root',
            'password' => getenv('DB_PASSWORD') ?: '',
            'dbname'   => getenv('DB_NAME') ?: 'tocfit',
        ];
    }

    // Kết nối MySQLi
    public static function getConnection() {
        $config = self::getConfig();
        
        $conn = new mysqli(
            $config['host'], 
            $config['username'], 
            $config['password'], 
            $config['dbname'],
            (int)$config['port']
        );
        
        // Thiết lập charset
        $conn->set_charset("utf8mb4");
        $conn->query("SET NAMES utf8mb4 COLLATE utf8mb4_general_ci");
        
        if ($conn->connect_error) {
            die("Kết nối thất bại: " . $conn->connect_error);
        }
        
        // Hỗ trợ SSL cho TiDB Cloud
        $ssl_ca = getenv('DB_SSL_CA');
        if ($ssl_ca) {
            $conn->ssl_set(NULL, NULL, $ssl_ca, NULL, NULL);
        }
        
        return $conn;
    }

    // Kết nối PDO
    public static function getPDO() {
        $config = self::getConfig();
        
        $dsn = "mysql:host=" . $config['host'] . 
               ";port=" . $config['port'] . 
               ";dbname=" . $config['dbname'] . 
               ";charset=utf8mb4";
        
        $options = array(
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_general_ci",
            PDO::ATTR_EMULATE_PREPARES => false
        );
        
        // Hỗ trợ SSL cho TiDB Cloud
        $ssl_ca = getenv('DB_SSL_CA');
        if ($ssl_ca) {
            $options[PDO::MYSQL_ATTR_SSL_CA] = $ssl_ca;
            $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
        }
        
        try {
            return new PDO(
                $dsn,
                $config['username'],
                $config['password'],
                $options
            );
        } catch(PDOException $e) {
            die("Kết nối thất bại: " . $e->getMessage());
        }
    }

    // Lấy SMTP config từ environment variables
    public static function getSMTPConfig() {
        return [
            'username' => getenv('SMTP_USER') ?: 'tocfitvnketnoisalon@gmail.com',
            'password' => getenv('SMTP_PASS') ?: '',
        ];
    }

    // Xử lý JSON response
    public static function sendJSON($data) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, 
            JSON_UNESCAPED_UNICODE | 
            JSON_UNESCAPED_SLASHES | 
            JSON_PRETTY_PRINT
        );
    }
}
?>