<?php
/**
 * API端点
 * 处理笔记的保存和加载请求
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once 'UserManager.php';
require_once 'NoteManager.php';

// 初始化用户管理器（会自动检查封禁）
$userManager = new UserManager();
$userId = $userManager->getUserId();

// 获取请求动作
$action = $_GET['action'] ?? '';

switch ($action) {
    case 'save':
        // 保存笔记
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
            exit;
        }
        
        // 检查频率限制
        $rateCheck = $userManager->checkRateLimit();
        if (!$rateCheck['allowed']) {
            http_response_code(429);
            echo json_encode([
                'error' => $rateCheck['error'],
                'wait' => $rateCheck['wait']
            ]);
            exit;
        }
        
        // 获取POST数据
        $data = json_decode(file_get_contents('php://input'), true);
        $content = $data['content'] ?? '';
        $left = $data['left'] ?? 20;
        $top = $data['top'] ?? 20;
        $collapsed = $data['collapsed'] ?? 0;
        
        // 保存笔记
        $noteManager = new NoteManager($userId);
        $result = $noteManager->save($content, $left, $top, $collapsed);
        
        // 记录保存日志
        $interval = $rateCheck['interval'] ?? NORMAL_SAVE_INTERVAL;
        $userManager->logSave($interval);
        
        echo json_encode([
            'success' => $result,
            'warning' => $rateCheck['warning'] ?? null
        ]);
        break;
        
    case 'load':
        // 加载笔记
        $noteManager = new NoteManager($userId);
        $note = $noteManager->load();
        
        if ($note) {
            echo json_encode([
                'success' => true,
                'content' => $note['content'],
                'left' => (int)$note['widget_left'],
                'top' => (int)$note['widget_top'],
                'collapsed' => (int)$note['is_collapsed'],
                'timestamp' => (int)$note['timestamp'] // 服务器时间戳
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'No note found'
            ]);
        }
        break;
        
    case 'delete':
        // 删除笔记
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
            exit;
        }
        
        $noteManager = new NoteManager($userId);
        $result = $noteManager->delete();
        
        echo json_encode(['success' => $result]);
        break;
        
    default:
        http_response_code(400);
        echo json_encode(['error' => 'Invalid action']);
}
