<?php
// admin.php - 管理后台
require_once 'config.php';

// 检查登录状态
function check_login() {
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        return false;
    }
    if (isset($_SESSION['login_time']) && (time() - $_SESSION['login_time'] > 8 * 3600)) {
        session_destroy();
        return false;
    }
    return true;
}

// 登录处理
if (isset($_POST['password'])) {
    if ($_POST['password'] === ADMIN_PASSWORD) {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['login_time'] = time();
        header('Location: admin.php');
        exit;
    } else {
        $error = '密码错误';
    }
}

// 退出登录
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: admin.php');
    exit;
}

// 如果没有登录，显示登录页面
if (!check_login()) {
    ?>
    <!DOCTYPE html>
    <html lang="zh-CN">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>管理后台登录</title>
        <style>
            body {
                font-family: 'Segoe UI', sans-serif;
                background: #f5f7fa;
                min-height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
            }
            .login-box {
                background: white;
                padding: 40px;
                border-radius: 20px;
                box-shadow: 0 10px 30px rgba(0,0,0,0.05);
                width: 100%;
                max-width: 400px;
                border: 1px solid #eef2f7;
            }
            h1 { color: #2c3e50; margin-bottom: 30px; text-align: center; }
            input {
                width: 100%;
                padding: 15px;
                margin-bottom: 20px;
                border: 2px solid #e9edf3;
                border-radius: 12px;
                font-size: 16px;
            }
            input:focus {
                outline: none;
                border-color: #a0b8cc;
            }
            button {
                width: 100%;
                padding: 15px;
                background: white;
                color: #2c3e50;
                border: 2px solid #e2e8f0;
                border-radius: 12px;
                font-size: 16px;
                cursor: pointer;
                transition: all 0.3s;
            }
            button:hover {
                background: #f8fafc;
                border-color: #b3c6d9;
            }
            .error {
                color: #e53e3e;
                margin-bottom: 20px;
                text-align: center;
            }
        </style>
    </head>
    <body>
        <div class="login-box">
            <h1>管理后台</h1>
            <?php if (isset($error)): ?>
                <div class="error"><?php echo $error; ?></div>
            <?php endif; ?>
            <form method="post">
                <input type="password" name="password" placeholder="管理员密码" required>
                <button type="submit">登录</button>
            </form>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// 删除帖子
if (isset($_GET['delete_post'])) {
    $post_id = intval($_GET['delete_post']);
    $post_file = POST_DIR . "/post_{$post_id}.txt";
    if (file_exists($post_file) && unlink($post_file)) {
        $replies = glob(REPLY_DIR . '/reply_*.txt');
        foreach ($replies as $reply_file) {
            $content = file_get_contents($reply_file);
            $data = json_decode($content, true);
            if ($data && $data['post_id'] == $post_id) {
                unlink($reply_file);
            }
        }
        $success = "帖子 #{$post_id} 已删除";
    }
    header('Location: admin.php');
    exit;
}

// 删除回复
if (isset($_GET['delete_reply'])) {
    $reply_file = REPLY_DIR . '/' . basename($_GET['delete_reply']);
    if (file_exists($reply_file) && unlink($reply_file)) {
        $success = '回复已删除';
    }
    header('Location: admin.php');
    exit;
}

// 处理举报状态更新
if (isset($_GET['update_report'])) {
    $report_file = REPORT_DIR . '/' . basename($_GET['update_report']);
    $status = $_GET['status'] ?? 'pending';
    if (file_exists($report_file)) {
        $content = file_get_contents($report_file);
        $data = json_decode($content, true);
        if ($data) {
            $data['status'] = $status;
            file_put_contents($report_file, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
            $success = "举报状态已更新";
        }
    }
    header('Location: admin.php');
    exit;
}

// 删除举报
if (isset($_GET['delete_report'])) {
    $report_file = REPORT_DIR . '/' . basename($_GET['delete_report']);
    if (file_exists($report_file) && unlink($report_file)) {
        $success = '举报已删除';
    }
    header('Location: admin.php');
    exit;
}

// 获取所有帖子
$posts = [];
$post_files = glob(POST_DIR . '/post_*.txt');
foreach ($post_files as $file) {
    $content = file_get_contents($file);
    $data = json_decode($content, true);
    if ($data) {
        $data['filename'] = basename($file);
        $posts[] = $data;
    }
}
usort($posts, function($a, $b) {
    return $b['timestamp'] - $a['timestamp'];
});

// 获取所有回复
$replies = [];
$reply_files = glob(REPLY_DIR . '/reply_*.txt');
foreach ($reply_files as $file) {
    $content = file_get_contents($file);
    $data = json_decode($content, true);
    if ($data) {
        $data['filename'] = basename($file);
        $replies[] = $data;
    }
}
usort($replies, function($a, $b) {
    return $b['timestamp'] - $a['timestamp'];
});

// 获取所有举报
$reports = [];
$report_files = glob(REPORT_DIR . '/report_*.txt');
foreach ($report_files as $file) {
    $content = file_get_contents($file);
    $data = json_decode($content, true);
    if ($data) {
        $data['filename'] = basename($file);
        $reports[] = $data;
    }
}
usort($reports, function($a, $b) {
    return $b['timestamp'] - $a['timestamp'];
});

?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <title>论坛管理后台</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', sans-serif;
            background: #f5f7fa;
            padding: 20px;
        }
        .header {
            background: white;
            color: #2c3e50;
            padding: 20px 30px;
            border-radius: 16px;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border: 1px solid #eef2f7;
            box-shadow: 0 5px 15px rgba(0,0,0,0.02);
        }
        .logout-btn {
            background: #f0f4fa;
            color: #2c3e50;
            text-decoration: none;
            padding: 10px 20px;
            border-radius: 10px;
            border: 1px solid #e2e8f0;
        }
        .logout-btn:hover {
            background: #e2e8f0;
        }
        .container {
            max-width: 1400px;
            margin: 0 auto;
        }
        .stats {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 16px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.02);
            border: 1px solid #eef2f7;
            text-align: center;
        }
        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 5px;
        }
        .stat-label {
            color: #6b7b8c;
        }
        .tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }
        .tab {
            padding: 12px 24px;
            background: white;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            cursor: pointer;
            font-size: 1rem;
            transition: all 0.3s;
        }
        .tab:hover {
            background: #f8fafc;
            border-color: #b3c6d9;
        }
        .tab.active {
            background: #2c3e50;
            color: white;
            border-color: #2c3e50;
        }
        .content {
            background: white;
            border-radius: 16px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.02);
            border: 1px solid #eef2f7;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
        }
        th {
            background: #f8fafc;
            font-weight: 600;
        }
        .btn-delete {
            background: #f56565;
            color: white;
            border: none;
            padding: 6px 12px;
            border-radius: 6px;
            cursor: pointer;
            text-decoration: none;
            font-size: 0.9rem;
            display: inline-block;
        }
        .btn-view {
            background: #4299e1;
            color: white;
            border: none;
            padding: 6px 12px;
            border-radius: 6px;
            cursor: pointer;
            text-decoration: none;
            font-size: 0.9rem;
            display: inline-block;
            margin-left: 5px;
        }
        .alert {
            background: #c6f6d5;
            color: #22543d;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            border: 1px solid #9ae6b4;
        }
        .empty {
            text-align: center;
            padding: 40px;
            color: #a0aec0;
        }
        .status-badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 0.85rem;
        }
        .status-pending {
            background: #fed7d7;
            color: #c53030;
        }
        .status-processed {
            background: #c6f6d5;
            color: #22543d;
        }
        .status-ignored {
            background: #e2e8f0;
            color: #4a5568;
        }
        select {
            padding: 5px;
            border-radius: 6px;
            border: 1px solid #e2e8f0;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>论坛管理后台</h1>
            <a href="?logout=1" class="logout-btn">退出登录</a>
        </div>
        
        <?php if (isset($success)): ?>
            <div class="alert"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <div class="stats">
            <div class="stat-card">
                <div class="stat-number"><?php echo count($posts); ?></div>
                <div class="stat-label">总帖子数</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo count($replies); ?></div>
                <div class="stat-label">总回复数</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo count($posts) + count($replies); ?></div>
                <div class="stat-label">总内容数</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo count($reports); ?></div>
                <div class="stat-label">待处理举报</div>
            </div>
        </div>
        
        <div class="tabs">
            <button class="tab active" onclick="showTab('posts')">帖子管理</button>
            <button class="tab" onclick="showTab('replies')">回复管理</button>
            <button class="tab" onclick="showTab('reports')">举报管理</button>
        </div>
        
        <div class="content">
            <!-- 帖子列表 -->
            <div id="postsTab" style="display: block;">
                <h2 style="margin-bottom: 20px;">帖子列表</h2>
                <?php if (empty($posts)): ?>
                    <div class="empty">暂无帖子</div>
                <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>作者</th>
                                <th>标题</th>
                                <th>时间</th>
                                <th>回复数</th>
                                <th>操作</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($posts as $post): ?>
                                <tr>
                                    <td>#<?php echo $post['id']; ?></td>
                                    <td><?php echo htmlspecialchars($post['username']); ?></td>
                                    <td><?php echo htmlspecialchars(mb_substr($post['title'], 0, 30)); ?></td>
                                    <td><?php echo $post['time']; ?></td>
                                    <td><?php echo $post['reply_count'] ?? 0; ?></td>
                                    <td>
                                        <a href="?delete_post=<?php echo $post['id']; ?>" 
                                           class="btn-delete" 
                                           onclick="return confirm('确定删除该帖子及其所有回复吗？')">删除</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
            
            <!-- 回复列表 -->
            <div id="repliesTab" style="display: none;">
                <h2 style="margin-bottom: 20px;">回复列表</h2>
                <?php if (empty($replies)): ?>
                    <div class="empty">暂无回复</div>
                <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>帖子ID</th>
                                <th>作者</th>
                                <th>内容</th>
                                <th>时间</th>
                                <th>操作</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($replies as $reply): ?>
                                <tr>
                                    <td>#<?php echo $reply['id']; ?></td>
                                    <td>#<?php echo $reply['post_id']; ?></td>
                                    <td><?php echo htmlspecialchars($reply['username']); ?></td>
                                    <td><?php echo htmlspecialchars(mb_substr($reply['content'], 0, 30)); ?></td>
                                    <td><?php echo $reply['time']; ?></td>
                                    <td>
                                        <a href="?delete_reply=<?php echo urlencode($reply['filename']); ?>" 
                                           class="btn-delete" 
                                           onclick="return confirm('确定删除该回复吗？')">删除</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
            
            <!-- 举报列表 -->
            <div id="reportsTab" style="display: none;">
                <h2 style="margin-bottom: 20px;">举报管理</h2>
                <?php if (empty($reports)): ?>
                    <div class="empty">暂无举报</div>
                <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>帖子信息</th>
                                <th>举报内容</th>
                                <th>举报时间</th>
                                <th>状态</th>
                                <th>操作</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reports as $report): ?>
                                <tr style="<?php echo $report['status'] === 'pending' ? 'background: #fff5f5;' : ''; ?>">
                                    <td>#<?php echo $report['id']; ?></td>
                                    <td>
                                        <strong>帖子 #<?php echo $report['post_id']; ?></strong><br>
                                        <small>标题: <?php echo htmlspecialchars(mb_substr($report['post_title'], 0, 30)); ?></small><br>
                                        <small>作者: <?php echo htmlspecialchars($report['post_author']); ?></small>
                                    </td>
                                    <td>
                                        <div style="max-width: 300px;">
                                            <?php echo htmlspecialchars($report['content']); ?>
                                        </div>
                                        <small style="color: #718096;">IP: <?php echo $report['ip']; ?></small>
                                    </td>
                                    <td><?php echo $report['time']; ?></td>
                                    <td>
                                        <select onchange="updateReportStatus('<?php echo $report['filename']; ?>', this.value)" style="padding: 5px; border-radius: 5px; <?php
                                            if ($report['status'] === 'pending') echo 'border-color: #f56565;';
                                            elseif ($report['status'] === 'processed') echo 'border-color: #48bb78;';
                                        ?>">
                                            <option value="pending" <?php echo $report['status'] === 'pending' ? 'selected' : ''; ?>>待处理</option>
                                            <option value="processed" <?php echo $report['status'] === 'processed' ? 'selected' : ''; ?>>已处理</option>
                                            <option value="ignored" <?php echo $report['status'] === 'ignored' ? 'selected' : ''; ?>>忽略</option>
                                        </select>
                                    </td>
                                    <td>
                                        <a href="?delete_report=<?php echo urlencode($report['filename']); ?>" 
                                           class="btn-delete" 
                                           onclick="return confirm('确定删除该举报记录吗？')">删除</a>
                                        <?php if ($report['status'] === 'pending'): ?>
                                            <a href="?view_post=<?php echo $report['post_id']; ?>" 
                                               class="btn-view" target="_blank">查看帖子</a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script>
        function showTab(tab) {
            document.getElementById('postsTab').style.display = tab === 'posts' ? 'block' : 'none';
            document.getElementById('repliesTab').style.display = tab === 'replies' ? 'block' : 'none';
            document.getElementById('reportsTab').style.display = tab === 'reports' ? 'block' : 'none';
            
            document.querySelectorAll('.tab').forEach((btn, index) => {
                btn.className = 'tab' + ((index === 0 && tab === 'posts') || 
                                         (index === 1 && tab === 'replies') || 
                                         (index === 2 && tab === 'reports') ? ' active' : '');
            });
        }
        
        function updateReportStatus(filename, status) {
            if (confirm('确定更新举报状态吗？')) {
                window.location.href = `?update_report=${encodeURIComponent(filename)}&status=${status}`;
            }
        }
    </script>
</body>
</html>