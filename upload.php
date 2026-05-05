<?php
/**
 * 静默上传 API
 * 用于 md/txt/json 文件的服务器端存储
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once 'UserManager.php';
require_once 'NoteManager.php';

// 初始化用户管理器
$userManager = new UserManager();
$userId = $userManager->getUserId();

// 上传目录
$uploadDir = __DIR__ . '/uploads/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

// 全局频率限制文件
$rateLimitFile = __DIR__ . '/.rate_limit';

// 检查全局频率限制（2秒内只允许一个用户上传）
function checkGlobalRateLimit() {
    global $rateLimitFile;
    $currentTime = time();
    
    if (file_exists($rateLimitFile)) {
        $lastUpload = (int)file_get_contents($rateLimitFile);
        if ($currentTime - $lastUpload < 2) {
            return [
                'allowed' => false,
                'error' => '服务器繁忙，请稍后再试试吧'
            ];
        }
    }
    
    return ['allowed' => true];
}

// 更新全局上传时间
function updateGlobalRateLimit() {
    global $rateLimitFile;
    file_put_contents($rateLimitFile, time());
}

// 获取请求动作
$action = $_GET['action'] ?? '';

switch ($action) {
    case 'upload':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
            exit;
        }

        // 检查全局频率限制
        $globalRateCheck = checkGlobalRateLimit();
        if (!$globalRateCheck['allowed']) {
            http_response_code(429);
            echo json_encode([
                'error' => $globalRateCheck['error']
            ]);
            exit;
        }

        // 检查用户频率限制
        $rateCheck = $userManager->checkRateLimit();
        if (!$rateCheck['allowed']) {
            http_response_code(429);
            echo json_encode([
                'error' => $rateCheck['error'],
                'wait' => $rateCheck['wait']
            ]);
            exit;
        }

        // 获取上传数据
        $data = json_decode(file_get_contents('php://input'), true);
        $content = $data['content'] ?? '';
        $fileName = $data['fileName'] ?? 'untitled.txt';
        $fileType = $data['fileType'] ?? 'txt';

        // 清理文件名
        $fileName = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $fileName);
        $fileName = trim($fileName, '_');

        // 生成唯一文件名
        $uniqueId = uniqid('md_', true);
        $extension = pathinfo($fileName, PATHINFO_EXTENSION) ?: 'txt';
        $storedFileName = $uniqueId . '.' . $extension;
        $filePath = $uploadDir . $storedFileName;

        // 保存文件
        $result = file_put_contents($filePath, $content);

        if ($result !== false) {
            // 更新全局上传时间
            updateGlobalRateLimit();
            
            // 记录保存日志
            $interval = $rateCheck['interval'] ?? NORMAL_SAVE_INTERVAL;
            $userManager->logSave($interval);

            // 生成访问 URL（相对于当前目录）
            $scriptName = $_SERVER['SCRIPT_NAME'];
            $currentDir = dirname($scriptName);
            if ($currentDir === '/' || $currentDir === '\\') {
                $currentDir = '';
            }
            $fileUrl = $currentDir . '/uploads/' . $storedFileName;

            echo json_encode([
                'success' => true,
                'fileId' => $uniqueId,
                'fileName' => $fileName,
                'fileUrl' => $fileUrl,
                'fileType' => $fileType,
                'size' => $result
            ]);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to save file']);
        }
        break;

    case 'load':
        // 加载已上传的文件
        $fileId = $_GET['fileId'] ?? '';
        $fileId = preg_replace('/[^a-zA-Z0-9_\-\.]/', '', $fileId);

        // 查找文件
        $files = glob($uploadDir . $fileId . '.*');
        if (empty($files)) {
            http_response_code(404);
            echo json_encode(['error' => 'File not found']);
            exit;
        }

        $filePath = $files[0];
        $content = file_get_contents($filePath);
        $fileName = basename($filePath);
        $extension = pathinfo($filePath, PATHINFO_EXTENSION);

        // 确定文件类型
        $fileType = 'txt';
        if (in_array($extension, ['md', 'markdown'])) {
            $fileType = 'md';
        } elseif ($extension === 'json') {
            $fileType = 'json';
        }

        echo json_encode([
            'success' => true,
            'content' => $content,
            'fileName' => $fileName,
            'fileType' => $fileType
        ]);
        break;

    case 'delete':
        // 删除已上传的文件
        $fileId = $_GET['fileId'] ?? '';
        $fileId = preg_replace('/[^a-zA-Z0-9_\-\.]/', '', $fileId);

        $files = glob($uploadDir . $fileId . '.*');
        if (!empty($files)) {
            unlink($files[0]);
            echo json_encode(['success' => true]);
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'File not found']);
        }
        break;

    default:
        http_response_code(400);
        echo json_encode(['error' => 'Invalid action']);
}
