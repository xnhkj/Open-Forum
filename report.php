<?php
// report.php - 提交举报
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
$content = isset($_POST['content']) ? sanitize_input($_POST['content']) : '';

// 验证数据
if ($post_id <= 0) {
    echo json_encode(['success' => false, 'message' => '请填写有效的帖子编号']);
    exit;
}

// 检查帖子是否存在
$post_file = POST_DIR . "/post_{$post_id}.txt";
if (!file_exists($post_file)) {
    echo json_encode(['success' => false, 'message' => '帖子不存在，请检查编号']);
    exit;
}

if (empty($content)) {
    echo json_encode(['success' => false, 'message' => '举报内容不能为空']);
    exit;
}

if (!validate_length($content, 500)) {
    echo json_encode(['success' => false, 'message' => '举报内容过长（最多500字）']);
    exit;
}

// 频率限制（防止刷举报）
if (!isset($_SESSION['last_report_time'])) {
    $_SESSION['last_report_time'] = 0;
}

$current_time = time();
if ($current_time - $_SESSION['last_report_time'] < 60) { // 60秒限制
    $wait = 60 - ($current_time - $_SESSION['last_report_time']);
    echo json_encode(['success' => false, 'message' => '请等待 ' . $wait . ' 秒后再提交举报']);
    exit;
}

$_SESSION['last_report_time'] = $current_time;

// 确保举报目录存在
if (!file_exists(REPORT_DIR)) {
    mkdir(REPORT_DIR, 0755, true);
}

// 生成举报ID
$report_id = getNextId(REPORT_DIR, 'report');
$filename = REPORT_DIR . "/report_{$report_id}.txt";

// 获取被举报的帖子信息
$post_content = file_get_contents($post_file);
$post_data = json_decode($post_content, true);

$data = [
    'id' => $report_id,
    'post_id' => $post_id,
    'post_title' => $post_data['title'] ?? '未知标题',
    'post_author' => $post_data['username'] ?? '未知作者',
    'content' => $content,
    'time' => date('Y-m-d H:i:s'),
    'timestamp' => $current_time,
    'status' => 'pending', // pending, processed, ignored
    'ip' => get_client_ip(),
    'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '未知'
];

// 写入文件
$temp_file = $filename . '.tmp';
$json_data = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

if (file_put_contents($temp_file, $json_data, LOCK_EX)) {
    if (rename($temp_file, $filename)) {
        echo json_encode(['success' => true, 'message' => '举报提交成功，我们会尽快处理']);
    } else {
        if (file_exists($temp_file)) {
            echo json_encode(['success' => true, 'message' => '举报提交成功（警告）']);
        } else {
            echo json_encode(['success' => false, 'message' => '保存失败：无法写入文件']);
        }
    }
} else {
    error_log('举报提交失败: ' . $filename);
    echo json_encode(['success' => false, 'message' => '保存失败，请稍后重试']);
}
?>