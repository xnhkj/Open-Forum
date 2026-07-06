<?php
// reply.php - 回复帖子
require_once 'config.php';

header('Content-Type: application/json; charset=utf-8');

// 验证请求方法
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => '只接受POST请求']);
    exit;
}

// 接收并清理数据
$post_id = isset($_POST['post_id']) ? intval($_POST['post_id']) : 0;
$username = isset($_POST['username']) ? sanitize_input($_POST['username']) : '';
$content = isset($_POST['content']) ? sanitize_input($_POST['content']) : '';

// 处理图片上传
$uploaded_images = [];
if (isset($_FILES['images']) && !empty($_FILES['images']['name'][0])) {
    $files = $_FILES['images'];
    for ($i = 0; $i < count($files['name']); $i++) {
        if ($files['error'][$i] === UPLOAD_ERR_OK && !empty($files['name'][$i])) {
            $temp_file = [
                'name' => $files['name'][$i],
                'type' => $files['type'][$i],
                'tmp_name' => $files['tmp_name'][$i],
                'error' => $files['error'][$i],
                'size' => $files['size'][$i]
            ];
            $result = upload_image($temp_file);
            if ($result['success']) {
                $uploaded_images[] = $result['filename'];
            } else {
                echo json_encode(['success' => false, 'message' => $result['message']]);
                exit;
            }
        }
    }
}

// 验证数据
if ($post_id <= 0) {
    echo json_encode(['success' => false, 'message' => '帖子ID无效']);
    exit;
}

if (empty($username)) {
    echo json_encode(['success' => false, 'message' => '姓名不能为空']);
    exit;
}

if (empty($content) && empty($uploaded_images)) {
    echo json_encode(['success' => false, 'message' => '内容或图片至少填一项']);
    exit;
}

if (!validate_length($username, MAX_USERNAME_LENGTH)) {
    echo json_encode(['success' => false, 'message' => '姓名过长（最多' . MAX_USERNAME_LENGTH . '字）']);
    exit;
}

if (!validate_length($content, MAX_CONTENT_LENGTH)) {
    echo json_encode(['success' => false, 'message' => '内容过长（最多' . MAX_CONTENT_LENGTH . '字）']);
    exit;
}

// 检查帖子是否存在
$post_file = POST_DIR . "/post_{$post_id}.txt";
if (!file_exists($post_file)) {
    echo json_encode(['success' => false, 'message' => '帖子不存在']);
    exit;
}

// 频率限制
if (!isset($_SESSION['last_reply_time'])) {
    $_SESSION['last_reply_time'] = 0;
}

$current_time = time();
if ($current_time - $_SESSION['last_reply_time'] < COMMENT_COOLDOWN) {
    $wait = COMMENT_COOLDOWN - ($current_time - $_SESSION['last_reply_time']);
    echo json_encode(['success' => false, 'message' => '请等待 ' . $wait . ' 秒后再回复']);
    exit;
}

$_SESSION['last_reply_time'] = $current_time;

// 生成回复ID
$reply_id = getNextId(REPLY_DIR, 'reply');
$filename = REPLY_DIR . "/reply_{$reply_id}.txt";

$data = [
    'id' => $reply_id,
    'post_id' => $post_id,
    'username' => $username,
    'content' => $content,
    'images' => $uploaded_images,
    'time' => date('Y-m-d H:i:s'),
    'timestamp' => $current_time,
    'ip' => get_client_ip(),
    'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '未知'
];

// 写入回复文件
$temp_file = $filename . '.tmp';
$json_data = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

if (file_put_contents($temp_file, $json_data, LOCK_EX)) {
    if (rename($temp_file, $filename)) {
        // 更新帖子的回复计数
        $post_content = file_get_contents($post_file);
        $post_data = json_decode($post_content, true);
        if ($post_data) {
            $post_data['reply_count'] = ($post_data['reply_count'] ?? 0) + 1;
            $post_data['last_reply_time'] = $data['time'];
            file_put_contents($post_file, json_encode($post_data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        }
        
        echo json_encode(['success' => true, 'message' => '回复成功', 'reply_id' => $reply_id, 'images' => $uploaded_images]);
    } else {
        if (file_exists($temp_file)) {
            echo json_encode(['success' => true, 'message' => '回复成功', 'reply_id' => $reply_id]);
        } else {
            echo json_encode(['success' => false, 'message' => '保存失败：无法写入文件']);
        }
    }
} else {
    error_log('回复失败: ' . $filename);
    echo json_encode(['success' => false, 'message' => '保存失败，请稍后重试']);
}
?>