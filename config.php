<?php
/**
 * 数据库配置文件
 */

// 数据库配置
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('DB_NAME') ?: 'ai_chat_viewer');
define('DB_USER', getenv('DB_USER') ?: 'ai_chat_viewer');
define('DB_PASS', getenv('DB_PASS') ?: 'your_secure_password_here');

// 封禁配置
define('BAN_DURATION', 86400); // 1天（秒）
define('MIN_SAVE_INTERVAL', 1); // 最小保存间隔（秒）
define('NORMAL_SAVE_INTERVAL', 3); // 正常保存间隔（秒）
define('MAX_VIOLATIONS', 3); // 最大违规次数后封禁

// 创建数据库连接（带性能优化）
function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                    PDO::ATTR_PERSISTENT => true,  // 启用持久连接
                    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4",
                ]
            );
        } catch (PDOException $e) {
            error_log("Database connection failed: " . $e->getMessage());
            http_response_code(500);
            die(json_encode(['error' => 'Database connection failed']));
        }
    }
    return $pdo;
}

// 初始化数据库表
function initDatabase() {
    $db = getDB();
    
    // 用户表
    $db->exec("CREATE TABLE IF NOT EXISTS users (
        id VARCHAR(64) PRIMARY KEY,
        cookie_id VARCHAR(64) NOT NULL,
        ip_address VARCHAR(45) NOT NULL,
        ip_location VARCHAR(255),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        last_active TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_cookie (cookie_id),
        INDEX idx_ip (ip_address)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    
    // 笔记表
    $db->exec("CREATE TABLE IF NOT EXISTS notes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id VARCHAR(64) NOT NULL,
        content TEXT,
        widget_left INT DEFAULT 20,
        widget_top INT DEFAULT 20,
        is_collapsed TINYINT DEFAULT 0,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        INDEX idx_user (user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    
    // 保存日志表（用于频率限制）
    $db->exec("CREATE TABLE IF NOT EXISTS save_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id VARCHAR(64) NOT NULL,
        ip_address VARCHAR(45) NOT NULL,
        save_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        interval_seconds DECIMAL(10,3),
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        INDEX idx_user_time (user_id, save_time),
        INDEX idx_ip_time (ip_address, save_time)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    
    // IP封禁表
    $db->exec("CREATE TABLE IF NOT EXISTS banned_ips (
        id INT AUTO_INCREMENT PRIMARY KEY,
        ip_address VARCHAR(45) NOT NULL,
        user_id VARCHAR(64),
        reason VARCHAR(255),
        violations INT DEFAULT 1,
        banned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        expires_at TIMESTAMP NOT NULL,
        UNIQUE KEY unique_ip (ip_address),
        INDEX idx_expires (expires_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

// 获取客户端IP
function getClientIP() {
    $ipKeys = ['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'];
    foreach ($ipKeys as $key) {
        if (!empty($_SERVER[$key])) {
            $ips = explode(',', $_SERVER[$key]);
            $ip = trim($ips[0]);
            if (filter_var($ip, FILTER_VALIDATE_IP)) {
                return $ip;
            }
        }
    }
    return '0.0.0.0';
}

// 获取IP地理位置（简化版，实际可使用IP数据库）
function getIPLocation($ip) {
    // 这里可以使用第三方IP定位服务
    // 简化返回IP段作为地理位置标识
    $parts = explode('.', $ip);
    if (count($parts) >= 2) {
        return $parts[0] . '.' . $parts[1] . '.0.0/16';
    }
    return $ip;
}

// 生成唯一ID
function generateUUID() {
    return bin2hex(random_bytes(32));
}
