<?php
/**
 * 用户管理类
 * 处理用户标识、IP封禁、频率限制
 */

require_once 'config.php';

class UserManager {
    private $db;
    private $userId;
    private $cookieId;
    private $ipAddress;
    private $ipLocation;
    
    public function __construct() {
        $this->db = getDB();
        $this->ipAddress = getClientIP();
        $this->ipLocation = getIPLocation($this->ipAddress);
        
        // 检查IP是否被封禁
        $this->checkBanned();
        
        // 初始化用户
        $this->initUser();
    }
    
    /**
     * 检查IP是否被封禁
     */
    private function checkBanned() {
        $stmt = $this->db->prepare("SELECT * FROM banned_ips WHERE ip_address = ? AND expires_at > NOW()");
        $stmt->execute([$this->ipAddress]);
        $ban = $stmt->fetch();
        
        if ($ban) {
            $this->showBanPage($ban);
            exit;
        }
        
        // 清理过期封禁
        $this->db->prepare("DELETE FROM banned_ips WHERE expires_at <= NOW()")->execute();
    }
    
    /**
     * 显示封禁页面
     */
    private function showBanPage($ban) {
        $expires = strtotime($ban['expires_at']);
        $remaining = $expires - time();
        $hours = floor($remaining / 3600);
        $minutes = floor(($remaining % 3600) / 60);
        
        header('HTTP/1.1 403 Forbidden');
        header('Content-Type: text/html; charset=utf-8');
        echo '<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>访问被封禁</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: #ffffff;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .ban-container {
            background: #ffffff;
            max-width: 480px;
            width: 100%;
            text-align: center;
        }
        .ban-icon {
            font-size: 72px;
            margin-bottom: 24px;
        }
        .ban-title {
            font-size: 24px;
            color: #e74c3c;
            margin-bottom: 16px;
            font-weight: 600;
        }
        .ban-message {
            font-size: 15px;
            color: #666666;
            line-height: 1.6;
            margin-bottom: 24px;
        }
        .ban-reason {
            background: #f8f9fa;
            padding: 16px;
            margin: 20px 0;
            text-align: left;
            border-radius: 8px;
        }
        .ban-reason-title {
            font-weight: 600;
            color: #e74c3c;
            margin-bottom: 8px;
            font-size: 14px;
        }
        .ban-reason-text {
            color: #555;
            font-size: 14px;
            line-height: 1.5;
        }
        .ban-countdown {
            margin: 24px 0;
        }
        .ban-countdown-title {
            font-size: 13px;
            color: #999;
            margin-bottom: 8px;
        }
        .ban-countdown-time {
            font-size: 36px;
            font-weight: 700;
            color: #e74c3c;
            font-family: monospace;
            letter-spacing: 2px;
        }
        .ban-footer {
            margin-top: 32px;
            padding-top: 24px;
            border-top: 1px solid #eeeeee;
        }
        .ban-ip {
            font-size: 12px;
            color: #999;
            line-height: 1.8;
        }
    </style>
</head>
<body>
    <div class="ban-container">
        <div class="ban-icon">🚫</div>
        <h1 class="ban-title">访问被封禁</h1>
        <div class="ban-message">
            您的 IP 地址因违反使用规则而被暂时封禁
        </div>
        <div class="ban-reason">
            <div class="ban-reason-title">封禁原因</div>
            <div class="ban-reason-text">' . htmlspecialchars($ban['reason'] ?: '频繁操作，触发安全机制') . '</div>
        </div>
        <div class="ban-countdown">
            <div class="ban-countdown-title">封禁剩余时间</div>
            <div class="ban-countdown-time">' . sprintf('%02d:%02d', $hours, $minutes) . '</div>
        </div>
        <div class="ban-footer">
            <div class="ban-ip">
                IP: ' . htmlspecialchars($this->ipAddress) . '<br>
                违规次数：' . $ban['violations'] . '
            </div>
        </div>
    </div>
</body>
</html>';
        exit;
    }
    
    /**
     * 初始化用户
     */
    private function initUser() {
        // 获取或创建cookie
        $this->cookieId = $_COOKIE['ai_chat_user'] ?? null;
        
        if (!$this->cookieId) {
            $this->cookieId = generateUUID();
            setcookie('ai_chat_user', $this->cookieId, [
                'expires' => time() + 86400 * 365, // 1年
                'path' => '/',
                'secure' => true,
                'httponly' => true,
                'samesite' => 'Strict'
            ]);
        }
        
        // 查找或创建用户
        $stmt = $this->db->prepare("SELECT id FROM users WHERE cookie_id = ? OR (ip_address = ? AND ip_location = ?)");
        $stmt->execute([$this->cookieId, $this->ipAddress, $this->ipLocation]);
        $user = $stmt->fetch();
        
        if ($user) {
            $this->userId = $user['id'];
            // 更新最后活跃时间
            $this->db->prepare("UPDATE users SET last_active = NOW() WHERE id = ?")
                ->execute([$this->userId]);
        } else {
            // 创建新用户
            $this->userId = generateUUID();
            $stmt = $this->db->prepare("INSERT INTO users (id, cookie_id, ip_address, ip_location) VALUES (?, ?, ?, ?)");
            $stmt->execute([$this->userId, $this->cookieId, $this->ipAddress, $this->ipLocation]);
        }
    }
    
    /**
     * 检查保存频率限制
     */
    public function checkRateLimit() {
        // 获取最近保存记录
        $stmt = $this->db->prepare("SELECT save_time, interval_seconds FROM save_logs WHERE user_id = ? OR ip_address = ? ORDER BY save_time DESC LIMIT 1");
        $stmt->execute([$this->userId, $this->ipAddress]);
        $lastSave = $stmt->fetch();
        
        if ($lastSave) {
            $lastSaveTime = strtotime($lastSave['save_time']);
            $currentTime = time();
            $interval = $currentTime - $lastSaveTime;
            
            // 检查是否低于最小间隔（1秒）
            if ($interval < MIN_SAVE_INTERVAL) {
                // 记录违规（这会检查是否需要封禁）
                $this->recordViolation('保存间隔过短: ' . $interval . '秒');
                return [
                    'allowed' => false,
                    'error' => '保存过于频繁，请稍后再试',
                    'wait' => MIN_SAVE_INTERVAL - $interval
                ];
            }
            
            // 检查是否低于正常间隔（3秒）
            if ($interval < NORMAL_SAVE_INTERVAL) {
                return [
                    'allowed' => true,
                    'warning' => '保存间隔较短，建议等待' . NORMAL_SAVE_INTERVAL . '秒',
                    'interval' => $interval
                ];
            }
        }
        
        return ['allowed' => true];
    }
    
    /**
     * 记录保存日志
     */
    public function logSave($interval) {
        $stmt = $this->db->prepare("INSERT INTO save_logs (user_id, ip_address, interval_seconds) VALUES (?, ?, ?)");
        $stmt->execute([$this->userId, $this->ipAddress, $interval]);
    }
    
    /**
     * 记录违规行为并检查是否需要封禁
     */
    private function recordViolation($reason) {
        // 使用排他锁防止并发问题
        $this->db->beginTransaction();
        
        try {
            // 检查该 IP 是否已有违规记录
            $stmt = $this->db->prepare("SELECT * FROM banned_ips WHERE ip_address = ? FOR UPDATE");
            $stmt->execute([$this->ipAddress]);
            $existing = $stmt->fetch();
            
            if ($existing) {
                // 更新违规次数
                $violations = $existing['violations'] + 1;
                
                if ($violations >= MAX_VIOLATIONS) {
                    // 封禁 IP
                    $expires = date('Y-m-d H:i:s', time() + BAN_DURATION);
                    $stmt = $this->db->prepare("UPDATE banned_ips SET violations = ?, reason = ?, banned_at = NOW(), expires_at = ? WHERE ip_address = ?");
                    $stmt->execute([$violations, $reason, $expires, $this->ipAddress]);
                    $this->db->commit();
                    
                    // 立即显示封禁页面
                    $ban = [
                        'reason' => $reason,
                        'violations' => $violations,
                        'expires_at' => $expires
                    ];
                    $this->showBanPage($ban);
                    exit;
                } else {
                    // 仅更新违规次数
                    $stmt = $this->db->prepare("UPDATE banned_ips SET violations = ?, reason = ? WHERE ip_address = ?");
                    $stmt->execute([$violations, $reason, $this->ipAddress]);
                    $this->db->commit();
                }
            } else {
                // 首次违规
                $stmt = $this->db->prepare("INSERT INTO banned_ips (ip_address, user_id, reason, violations, banned_at, expires_at) VALUES (?, ?, ?, 1, NOW(), NOW())");
                $stmt->execute([$this->ipAddress, $this->userId, $reason]);
                $this->db->commit();
            }
        } catch (Exception $e) {
            $this->db->rollBack();
            error_log("记录违规失败: " . $e->getMessage());
        }
    }
    
    /**
     * 获取用户ID
     */
    public function getUserId() {
        return $this->userId;
    }
    
    /**
     * 获取IP地址
     */
    public function getIpAddress() {
        return $this->ipAddress;
    }
}
