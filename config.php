<?php
// config.php - 网站配置
session_start();

// 错误报告（开发时开启，生产时关闭）
error_reporting(E_ALL);
ini_set('display_errors', 1);

// 网站配置
define('SITE_NAME', '开源论坛');
define('SITE_URL', 'http://' . $_SERVER['HTTP_HOST']);

// 评论系统配置
define('COMMENT_DIR', __DIR__ . '/data/comments');
define('POST_DIR', __DIR__ . '/data/posts');
define('REPLY_DIR', __DIR__ . '/data/replies');
define('REPORT_DIR', __DIR__ . '/data/reports');
define('IMAGE_DIR', __DIR__ . '/data/images');
define('MAX_USERNAME_LENGTH', 50);
define('MAX_CONTENT_LENGTH', 10000);
define('COMMENT_COOLDOWN', 10);
define('MAX_IMAGE_SIZE',20 * 1024 * 1024);
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/gif', 'image/webp']);

// 管理员配置
define('ADMIN_PASSWORD', '123456');

// 确保数据目录存在
$dirs = [COMMENT_DIR, POST_DIR, REPLY_DIR, REPORT_DIR, IMAGE_DIR];
foreach ($dirs as $dir) {
    if (!file_exists($dir)) {
        if (!mkdir($dir, 0755, true)) {
            die('无法创建数据目录，请检查服务器权限');
        }
    }
}

// 安全函数
function sanitize_input($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

function validate_length($text, $max_length) {
    return mb_strlen($text) <= $max_length;
}

function get_client_ip() {
    $ip_keys = ['HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'];
    foreach ($ip_keys as $key) {
        if (isset($_SERVER[$key])) {
            return $_SERVER[$key];
        }
    }
    return '未知IP';
}

function getNextId($directory, $prefix) {
    $files = glob($directory . '/' . $prefix . '_*.txt');
    if (empty($files)) {
        return 1;
    }
    
    $max_id = 0;
    foreach ($files as $file) {
        if (preg_match('/' . $prefix . '_(\d+)\.txt$/', $file, $matches)) {
            $id = (int)$matches[1];
            if ($id > $max_id) $max_id = $id;
        }
    }
    
    return $max_id + 1;
}

// 上传图片函数
function upload_image($file) {
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => '图片上传失败'];
    }
    
    if ($file['size'] > MAX_IMAGE_SIZE) {
        return ['success' => false, 'message' => '图片大小不能超过5MB'];
    }
    
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime_type = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!in_array($mime_type, ALLOWED_IMAGE_TYPES)) {
        return ['success' => false, 'message' => '只支持JPEG、PNG、GIF、WebP格式图片'];
    }
    
    // 获取文件扩展名
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if ($ext === 'jpg') $ext = 'jpeg';
    
    $filename = uniqid() . '_' . time() . '.' . $ext;
    $destination = IMAGE_DIR . '/' . $filename;
    
    if (move_uploaded_file($file['tmp_name'], $destination)) {
        return ['success' => true, 'filename' => $filename];
    }
    
    return ['success' => false, 'message' => '保存图片失败'];
}
?>