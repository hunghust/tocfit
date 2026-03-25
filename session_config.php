<?php
require_once 'config.php';
class SessionManager {
    // 1 tiếng = 3600 giây
    private $lifetime = 3600;
    
    public function __construct() {
        // Cấu hình cơ bản cho session
        ini_set('session.gc_maxlifetime', $this->lifetime);
        ini_set('session.cookie_lifetime', 0); // Đổi thành 0 để cookie session tồn tại đến khi đóng browser
        ini_set('session.gc_probability', 1);
        ini_set('session.gc_divisor', 100);
        
        // Cấu hình cookie session
        $cookieDomain = getenv('COOKIE_DOMAIN') ?: '';
        session_set_cookie_params([
            'lifetime' => 0, // Đổi thành 0 để cookie session tồn tại đến khi đóng browser
            'path' => '/',
            'domain' => $cookieDomain,
            'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on',
            'httponly' => true,
            'samesite' => 'Lax'
        ]);
        
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        $this->validateSession();
    }

    public function getLifetime() {
        return $this->lifetime;
    }
    
    private function validateSession() {
        if (isset($_SESSION['LAST_ACTIVITY'])) {
            // Kiểm tra xem đã quá thời gian timeout chưa
            if (time() - $_SESSION['LAST_ACTIVITY'] > $this->lifetime) {
                $this->destroySession();
                return false;
            }
            // Nếu chưa timeout, cập nhật thời gian hoạt động mới
            $_SESSION['LAST_ACTIVITY'] = time();
        } else {
            // Lần đầu tiên truy cập, set thời gian hoạt động
            $_SESSION['LAST_ACTIVITY'] = time();
        }
        return true;
    }
    
    public function destroySession() {
        $_SESSION = array();
        
        if (isset($_COOKIE[session_name()])) {
            setcookie(session_name(), '', time() - 3600, '/');
        }
        
        session_unset();
        session_destroy();
    }
}