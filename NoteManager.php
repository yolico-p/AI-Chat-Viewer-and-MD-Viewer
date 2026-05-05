<?php
/**
 * 笔记管理类
 * 处理笔记的保存和加载
 */

require_once 'config.php';

class NoteManager {
    private $db;
    private $userId;
    
    public function __construct($userId) {
        $this->db = getDB();
        $this->userId = $userId;
    }
    
    /**
     * 保存笔记
     */
    public function save($content, $left = 20, $top = 20, $collapsed = 0) {
        // 检查是否已有笔记
        $stmt = $this->db->prepare("SELECT id FROM notes WHERE user_id = ?");
        $stmt->execute([$this->userId]);
        $existing = $stmt->fetch();
        
        if ($existing) {
            // 更新
            $stmt = $this->db->prepare("UPDATE notes SET content = ?, widget_left = ?, widget_top = ?, is_collapsed = ?, updated_at = NOW() WHERE user_id = ?");
            return $stmt->execute([$content, $left, $top, $collapsed, $this->userId]);
        } else {
            // 插入
            $stmt = $this->db->prepare("INSERT INTO notes (user_id, content, widget_left, widget_top, is_collapsed, updated_at) VALUES (?, ?, ?, ?, ?, NOW())");
            return $stmt->execute([$this->userId, $content, $left, $top, $collapsed]);
        }
    }
    
    /**
     * 加载笔记（带时间戳）
     */
    public function load() {
        $stmt = $this->db->prepare("SELECT content, widget_left, widget_top, is_collapsed, UNIX_TIMESTAMP(updated_at) as timestamp FROM notes WHERE user_id = ?");
        $stmt->execute([$this->userId]);
        return $stmt->fetch();
    }
    
    /**
     * 删除笔记
     */
    public function delete() {
        $stmt = $this->db->prepare("DELETE FROM notes WHERE user_id = ?");
        return $stmt->execute([$this->userId]);
    }
}
