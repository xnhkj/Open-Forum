<?php
// list.php - 获取帖子列表
require_once 'config.php';

header('Content-Type: application/json; charset=utf-8');

// 获取单个帖子详情
if (isset($_GET['post_id'])) {
    $post_id = intval($_GET['post_id']);
    $post_file = POST_DIR . "/post_{$post_id}.txt";
    
    if (!file_exists($post_file)) {
        echo json_encode(['success' => false, 'message' => '帖子不存在']);
        exit;
    }
    
    $post_content = file_get_contents($post_file);
    $post_data = json_decode($post_content, true);
    
    if (!$post_data) {
        echo json_encode(['success' => false, 'message' => '帖子数据损坏']);
        exit;
    }
    
    // 获取该帖子的所有回复
    $replies = [];
    $reply_files = glob(REPLY_DIR . '/reply_*.txt');
    
    foreach ($reply_files as $file) {
        $content = file_get_contents($file);
        $reply_data = json_decode($content, true);
        if ($reply_data && isset($reply_data['post_id']) && $reply_data['post_id'] == $post_id) {
            $reply_data['filename'] = basename($file);
            $replies[] = $reply_data;
        }
    }
    
    // 按时间排序
    usort($replies, function($a, $b) {
        return $a['timestamp'] - $b['timestamp'];
    });
    
    echo json_encode([
        'success' => true,
        'post' => $post_data,
        'replies' => $replies,
        'reply_count' => count($replies)
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// 获取统计信息
if (isset($_GET['action']) && $_GET['action'] === 'stats') {
    $post_files = glob(POST_DIR . '/post_*.txt');
    $reply_files = glob(REPLY_DIR . '/reply_*.txt');
    $total_posts = count($post_files);
    $total_replies = count($reply_files);
    
    // 获取最后更新时间
    $last_updated = null;
    $all_files = array_merge($post_files, $reply_files);
    if (!empty($all_files)) {
        $latest_file = max(array_map('filemtime', $all_files));
        $last_updated = date('Y-m-d H:i:s', $latest_file);
    }
    
    echo json_encode([
        'total_posts' => $total_posts,
        'total_replies' => $total_replies,
        'last_updated' => $last_updated
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// 获取帖子列表
$posts = [];

if (file_exists(POST_DIR)) {
    $files = glob(POST_DIR . '/post_*.txt');
    
    if (!empty($files)) {
        // 按修改时间倒序排序
        usort($files, function($a, $b) {
            return filemtime($b) - filemtime($a);
        });
        
        foreach ($files as $file) {
            $content = @file_get_contents($file);
            if ($content) {
                $data = json_decode($content, true);
                if ($data && is_array($data)) {
                    $posts[] = [
                        'id' => $data['id'] ?? 0,
                        'username' => $data['username'] ?? '匿名',
                        'title' => $data['title'] ?? '无标题',
                        'content' => $data['content'] ?? '',
                        'time' => $data['time'] ?? '未知时间',
                        'reply_count' => $data['reply_count'] ?? 0,
                        'last_reply_time' => $data['last_reply_time'] ?? null,
                        'filename' => basename($file)
                    ];
                }
            }
        }
    }
}

echo json_encode($posts, JSON_UNESCAPED_UNICODE);
?>