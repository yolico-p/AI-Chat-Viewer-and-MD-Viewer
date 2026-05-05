<?php
/**
 * 检查 index.php 输出
 */
require_once 'UserManager.php';
require_once 'NoteManager.php';

$userManager = new UserManager();
$userId = $userManager->getUserId();

$noteManager = new NoteManager($userId);
$note = $noteManager->load();

$noteData = [
    'content' => $note['content'] ?? '',
    'left' => $note['widget_left'] ?? 20,
    'top' => $note['widget_top'] ?? 20,
    'collapsed' => $note['is_collapsed'] ?? 0
];

$scriptName = $_SERVER['SCRIPT_NAME'];
$currentDir = dirname($scriptName);
if ($currentDir === '/' || $currentDir === '\\') {
    $currentDir = '';
}
$apiUrl = $currentDir . '/api.php';

$htmlContent = file_get_contents('ai-chat-viewer.html');

// 检查原始字符串是否存在
$originalInit = '// 自动保存笔记内容
            textarea.addEventListener(\'input\', () => {
                safeStorage.set(\'floatingNoteContent\', textarea.value);
            });';

$originalLoad = '// 从localStorage恢复笔记内容
            const savedNote = safeStorage.get(\'floatingNoteContent\');
            if (savedNote) {
                textarea.value = savedNote;
            }';

echo json_encode([
    'apiUrl' => $apiUrl,
    'originalInit_exists' => strpos($htmlContent, $originalInit) !== false,
    'originalLoad_exists' => strpos($htmlContent, $originalLoad) !== false,
    'server_save_config_exists' => strpos($htmlContent, 'SERVER_SAVE_CONFIG') !== false,
    'loadNoteWithSync_exists' => strpos($htmlContent, 'loadNoteWithSync') !== false
], JSON_PRETTY_PRINT);
