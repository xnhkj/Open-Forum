<?php
// post.php - 发布新帖子
require_once 'config.php';

header('Content-Type: application/json; charset=utf-8');

// 验证请求方法
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => '只接受POST请求']);
    exit;
}

// 接收并清理数据
$username = isset($_POST['username']) ? sanitize_input($_POST['username']) : '';
$title = isset($_POST['title']) ? sanitize_input($_POST['title']) : '';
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
if (empty($username)) {
    echo json_encode(['success' => false, 'message' => '姓名不能为空']);
    exit;
}

if (empty($title)) {
    echo json_encode(['success' => false, 'message' => '标题不能为空']);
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

if (!validate_length($title, 100)) {
    echo json_encode(['success' => false, 'message' => '标题过长（最多100字）']);
    exit;
}

if (!validate_length($content, MAX_CONTENT_LENGTH)) {
    echo json_encode(['success' => false, 'message' => '内容过长（最多' . MAX_CONTENT_LENGTH . '字）']);
    exit;
}

// 频率限制
if (!isset($_SESSION['last_post_time'])) {
    $_SESSION['last_post_time'] = 0;
}

$current_time = time();
if ($current_time - $_SESSION['last_post_time'] < COMMENT_COOLDOWN) {
    $wait = COMMENT_COOLDOWN - ($current_time - $_SESSION['last_post_time']);
    echo json_encode(['success' => false, 'message' => '请等待 ' . $wait . ' 秒后再发布']);
    exit;
}

$_SESSION['last_post_time'] = $current_time;

// 生成帖子ID
$post_id = getNextId(POST_DIR, 'post');
$filename = POST_DIR . "/post_{$post_id}.txt";

$data = [
    'id' => $post_id,
    'username' => $username,
    'title' => $title,
    'content' => $content,
    'images' => $uploaded_images,
    'time' => date('Y-m-d H:i:s'),
    'timestamp' => $current_time,
    'reply_count' => 0,
    'last_reply_time' => null,
    'ip' => get_client_ip(),
    'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '未知'
];

// 写入文件
$temp_file = $filename . '.tmp';
$json_data = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

if (file_put_contents($temp_file, $json_data, LOCK_EX)) {
    if (rename($temp_file, $filename)) {
        echo json_encode(['success' => true, 'message' => '帖子发布成功', 'post_id' => $post_id, 'images' => $uploaded_images]);
    } else {
        if (file_exists($temp_file)) {
            echo json_encode(['success' => true, 'message' => '帖子发布成功', 'post_id' => $post_id]);
        } else {
            echo json_encode(['success' => false, 'message' => '保存失败：无法写入文件']);
        }
    }
} else {
    error_log('帖子发布失败: ' . $filename);
    echo json_encode(['success' => false, 'message' => '保存失败，请稍后重试']);
}
?>