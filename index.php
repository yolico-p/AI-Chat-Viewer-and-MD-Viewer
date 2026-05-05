<?php
/**
 * AI Chat Viewer - PHP 版本
 * 带服务器端自动保存功能
 */

// 引入用户管理器（会自动检查封禁）
require_once 'UserManager.php';

// 初始化用户
$userManager = new UserManager();
$userId = $userManager->getUserId();

// 加载用户笔记
require_once 'NoteManager.php';
$noteManager = new NoteManager($userId);
$note = $noteManager->load();

// 准备笔记数据供前端使用
$noteData = [
    'content' => $note['content'] ?? '',
    'left' => $note['widget_left'] ?? 20,
    'top' => $note['widget_top'] ?? 20,
    'collapsed' => $note['is_collapsed'] ?? 0
];

// 读取原始 HTML 文件
$htmlContent = file_get_contents('ai-chat-viewer.html');

// 获取当前目录的 URL 路径
$scriptName = $_SERVER['SCRIPT_NAME'];
$currentDir = dirname($scriptName);
if ($currentDir === '/' || $currentDir === '\\') {
    $currentDir = '';
}
$apiUrl = $currentDir . '/api.php';

// 在</head>前注入服务器端保存脚本
$serverSaveScript = '
<script>
// 服务器端自动保存配置
const SERVER_SAVE_CONFIG = {
    enabled: true,
    apiUrl: "' . $apiUrl . '",
    minInterval: 3000, // 3 秒
    userId: "' . htmlspecialchars($userId) . '"
};

// 服务器端笔记数据（从 PHP 加载）
const SERVER_NOTE_DATA = ' . json_encode($noteData) . ';

// 本地存储时间戳键名
const LOCAL_TIMESTAMP_KEY = "floatingNoteTimestamp";
</script>
';

// 注入脚本到</head>前
$htmlContent = str_replace('</head>', $serverSaveScript . '</head>', $htmlContent);

// 使用正则表达式替换，忽略缩进差异
// 1. 替换自动保存代码
$htmlContent = preg_replace(
    '/\/\/ 自动保存笔记内容\s+textarea\.addEventListener\([\'"]input[\'"],\s*\(\)\s*=>\s*\{\s*safeStorage\.set\([\'"]floatingNoteContent[\'"],\s*textarea\.value\);\s*\}\);/',
    '// 自动保存笔记内容到本地和服务器
        let lastServerSave = 0;
        textarea.addEventListener(\'input\', () => {
            const now = Date.now();
            safeStorage.set(\'floatingNoteContent\', textarea.value);
            safeStorage.set(LOCAL_TIMESTAMP_KEY, now.toString());
            
            // 服务器端自动保存（3 秒限制）
            if (now - lastServerSave >= SERVER_SAVE_CONFIG.minInterval) {
                lastServerSave = now;
                saveNoteToServer();
            }
        });
        
        // 保存笔记到服务器
        async function saveNoteToServer() {
            try {
                const url = SERVER_SAVE_CONFIG.apiUrl + "?action=save";
                console.log("Saving to:", url);
                
                const response = await fetch(url, {
                    method: "POST",
                    headers: { "Content-Type": "application/json" },
                    body: JSON.stringify({
                        content: textarea.value,
                        left: parseInt(widget.style.left) || 20,
                        top: parseInt(widget.style.top) || 20,
                        collapsed: widget.classList.contains(\'collapsed\') ? 1 : 0
                    })
                });
                
                // 检查 Content-Type
                const contentType = response.headers.get("content-type");
                if (!contentType || !contentType.includes("application/json")) {
                    const text = await response.text();
                    console.error("Server returned non-JSON response:", text.substring(0, 200));
                    return;
                }
                
                const result = await response.json();
                if (result.warning) {
                    console.warn("Server save warning:", result.warning);
                }
                if (result.error) {
                    console.error("Server save error:", result.error);
                }
            } catch (err) {
                console.error("Server save failed:", err);
            }
        }
        
        // 对比本地和服务器数据，使用更新的
        async function loadNoteWithSync() {
            try {
                // 获取本地数据
                const localContent = safeStorage.get(\'floatingNoteContent\') || \'\';
                const localTimestamp = parseInt(safeStorage.get(LOCAL_TIMESTAMP_KEY)) || 0;
                const localLeft = parseInt(safeStorage.get(\'noteWidgetLeft\')) || 20;
                const localTop = parseInt(safeStorage.get(\'noteWidgetTop\')) || 20;
                
                // 获取服务器数据
                const url = SERVER_SAVE_CONFIG.apiUrl + "?action=load";
                console.log("Loading from:", url);
                
                const response = await fetch(url);
                
                // 检查 Content-Type
                const contentType = response.headers.get("content-type");
                if (!contentType || !contentType.includes("application/json")) {
                    const text = await response.text();
                    console.error("Server returned non-JSON response:", text.substring(0, 200));
                    throw new Error("Non-JSON response from server");
                }
                
                const serverResult = await response.json();
                
                if (serverResult.success) {
                    const serverTimestamp = serverResult.timestamp * 1000;
                    const serverContent = serverResult.content || \'\';
                    
                    console.log(\'Sync check:\', {
                        localTimestamp: new Date(localTimestamp).toLocaleString(),
                        serverTimestamp: new Date(serverTimestamp).toLocaleString(),
                        localNewer: localTimestamp > serverTimestamp
                    });
                    
                    // 对比时间戳，使用更新的数据
                    if (localTimestamp > serverTimestamp) {
                        // 本地更新，同步到服务器
                        console.log(\'Local is newer, syncing to server\');
                        textarea.value = localContent;
                        widget.style.left = localLeft + \'px\';
                        widget.style.top = localTop + \'px\';
                        widget.style.right = \'auto\';
                        widget.style.bottom = \'auto\';
                        saveNoteToServer();
                    } else if (serverTimestamp > localTimestamp) {
                        // 服务器更新，使用服务器数据
                        console.log(\'Server is newer, using server data\');
                        textarea.value = serverContent;
                        widget.style.left = serverResult.left + \'px\';
                        widget.style.top = serverResult.top + \'px\';
                        widget.style.right = \'auto\';
                        widget.style.bottom = \'auto\';
                        
                        // 更新本地存储
                        safeStorage.set(\'floatingNoteContent\', serverContent);
                        safeStorage.set(LOCAL_TIMESTAMP_KEY, serverTimestamp.toString());
                        safeStorage.set(\'noteWidgetLeft\', serverResult.left);
                        safeStorage.set(\'noteWidgetTop\', serverResult.top);
                    } else {
                        // 时间相同，使用服务器数据（可能刚同步过）
                        textarea.value = serverContent;
                        widget.style.left = serverResult.left + \'px\';
                        widget.style.top = serverResult.top + \'px\';
                        widget.style.right = \'auto\';
                        widget.style.bottom = \'auto\';
                    }
                    
                    if (serverResult.collapsed) {
                        widget.classList.add(\'collapsed\');
                    }
                    
                    return true;
                } else {
                    // 服务器无数据，使用本地数据并同步到服务器
                    console.log(\'No server data, using local and syncing\');
                    textarea.value = localContent;
                    widget.style.left = localLeft + \'px\';
                    widget.style.top = localTop + \'px\';
                    if (localContent) {
                        saveNoteToServer();
                    }
                    return true;
                }
            } catch (err) {
                console.error(\'Sync failed:\', err);
                // 出错时使用本地数据
                const localContent = safeStorage.get(\'floatingNoteContent\');
                if (localContent) {
                    textarea.value = localContent;
                }
            }
            return false;
        }',
    $htmlContent
);

// 2. 替换加载代码
$htmlContent = preg_replace(
    '/\/\/ 从 localStorage 恢复笔记内容\s+const savedNote = safeStorage\.get\([\'"]floatingNoteContent[\'"]\);\s+if \(savedNote\) \{\s+textarea\.value = savedNote;\s+\}/',
    '// 双向同步：对比本地和服务器数据，使用更新的
        loadNoteWithSync();',
    $htmlContent
);

// 3. 替换拖拽保存代码
$htmlContent = preg_replace(
    '/\/\/ 保存位置\s+const left = parseInt\(widget\.style\.left, 10\);\s+const top = parseInt\(widget\.style\.top, 10\);\s+if \(!isNaN\(left\) && !isNaN\(top\)\) \{\s+safeStorage\.set\([\'"]noteWidgetLeft[\'"], left\);\s+safeStorage\.set\([\'"]noteWidgetTop[\'"], top\);\s+\}/',
    '// 保存位置到本地和服务器
        const left = parseInt(widget.style.left, 10);
        const top = parseInt(widget.style.top, 10);
        if (!isNaN(left) && !isNaN(top)) {
            const now = Date.now();
            safeStorage.set(\'noteWidgetLeft\', left);
            safeStorage.set(\'noteWidgetTop\', top);
            safeStorage.set(LOCAL_TIMESTAMP_KEY, now.toString());
            
            // 同步到服务器
            if (now - lastServerSave >= SERVER_SAVE_CONFIG.minInterval) {
                lastServerSave = now;
                saveNoteToServer();
            }
        }',
    $htmlContent
);

// 4. 替换清空笔记代码
$htmlContent = preg_replace(
    '/\/\/ 清空笔记\s+function clearNoteWidget\(\) \{\s+const textarea = document\.getElementById\([\'"]noteWidgetTextarea[\'"]\);\s+if \(textarea\) \{\s+textarea\.value = [\'"][\'"];\s+safeStorage\.remove\([\'"]floatingNoteContent[\'"]\);\s+\}\s+\}/',
    '// 清空笔记
        async function clearNoteWidget() {
            const textarea = document.getElementById(\'noteWidgetTextarea\');
            if (textarea) {
                const now = Date.now();
                textarea.value = \'\';
                safeStorage.remove(\'floatingNoteContent\');
                safeStorage.set(LOCAL_TIMESTAMP_KEY, now.toString());
                
                // 同步到服务器
                try {
                    await fetch(SERVER_SAVE_CONFIG.apiUrl + "?action=delete", {
                        method: "POST"
                    });
                } catch (err) {
                    console.error("Server delete failed:", err);
                }
            }
        }',
    $htmlContent
);

// 确保输出没有 BOM 或其他不可见字符
header('Content-Type: text/html; charset=utf-8');
echo $htmlContent;
