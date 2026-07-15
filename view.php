<?php

session_start();
date_default_timezone_set('Asia/Shanghai');

$pwd = '888888'; // 管理密码
$uploadFolder = 'upload/';

$mode   = $_GET['mode'] ?? '';
$act    = $_GET['act'] ?? $_POST['act'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

// ==================== 登录/登出处理 ====================
if ($act === 'login') {
    if (($_POST['password'] ?? '') === $pwd) {
        $_SESSION['login'] = 1;
    } else {
        $_SESSION['login'] = 0;
    }
    header('Location: view.php');
    exit;
}

if ($act === 'logout') {
    $_SESSION['login'] = 0;
    header('Location: view.php');
    exit;
}

// ==================== API 接口（需要登录） ====================
if ($mode === 'listImages') {
    header('Content-Type: application/json; charset=UTF-8');
    $folderPath = __DIR__ . DIRECTORY_SEPARATOR . $uploadFolder;
    $files = [];

    $allowedImageExt = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    $allowedVideoExt = ['mp4', 'webm', 'mov', 'avi', 'mkv'];

    if (is_dir($folderPath)) {
        $items = scandir($folderPath);
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') continue;
            $fullPath = $folderPath . DIRECTORY_SEPARATOR . $item;
            if (!is_file($fullPath)) continue;
            $ext = strtolower(pathinfo($item, PATHINFO_EXTENSION));
            if (in_array($ext, $allowedImageExt) || in_array($ext, $allowedVideoExt)) {
                $fileType = in_array($ext, $allowedVideoExt) ? 'video' : 'image';
                $files[] = ['name' => $item, 'type' => $fileType];
            }
        }
        // 按文件名倒序（最新的在前）
        usort($files, function($a, $b) {
            return strcmp($b['name'], $a['name']);
        });
    }

    echo json_encode(['success' => true, 'files' => $files]);
    exit;
}

if ($mode === 'deleteMultiple') {
    header('Content-Type: application/json; charset=UTF-8');
    $filesParam = $_POST['files'] ?? '';

    if ($filesParam === '') {
        echo json_encode(['success' => false, 'message' => '未指定文件列表']);
        exit;
    }

    $fileArray = explode(',', $filesParam);
    $folderPath = __DIR__ . DIRECTORY_SEPARATOR . $uploadFolder;
    $count = 0;

    foreach ($fileArray as $fileItem) {
        $fileItem = trim($fileItem);
        // 安全过滤，防止路径遍历
        $fileItem = str_replace(['..', '/', '\\'], '', $fileItem);
        if ($fileItem === '') continue;

        $fullPath = $folderPath . DIRECTORY_SEPARATOR . $fileItem;
        if (file_exists($fullPath)) {
            if (@unlink($fullPath)) {
                $count++;
            }
        }
    }

    echo json_encode(['success' => true, 'deletedCount' => $count]);
    exit;
}

if ($mode === 'delete') {
    header('Content-Type: application/json; charset=UTF-8');
    $fileName = $_GET['file'] ?? '';

    if ($fileName === '') {
        echo json_encode(['success' => false, 'message' => '未指定文件名']);
        exit;
    }

    // 安全过滤
    $fileName = str_replace(['..', '/', '\\'], '', $fileName);
    $folderPath = __DIR__ . DIRECTORY_SEPARATOR . $uploadFolder;
    $fullPath = $folderPath . DIRECTORY_SEPARATOR . $fileName;

    if (file_exists($fullPath)) {
        if (@unlink($fullPath)) {
            echo json_encode(['success' => true, 'message' => '删除成功']);
        } else {
            echo json_encode(['success' => false, 'message' => '删除失败']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => '文件不存在']);
    }
    exit;
}

// ==================== 登录检查 ====================
$isLoggedIn = ($_SESSION['login'] ?? 0) === 1;
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
<title>图片管理 - 手机拍照上传系统</title>
<style>
:root {
    --primary: #06b6d4;
    --primary-dark: #0891b2;
    --primary-light: #67e8f9;
    --primary-glow: rgba(6,182,212,0.3);
    --accent: #0ea5e9;
    --bg-grad-1: #0ea5e9;
    --bg-grad-2: #06b6d4;
    --bg-grad-3: #14b8a6;
    --surface: rgba(255,255,255,0.95);
    --text-main: #0f172a;
    --text-muted: #64748b;
    --text-light: #94a3b8;
    --border: #e2e8f0;
    --border-hover: #06b6d4;
    --shadow-lg: 0 25px 50px -12px rgba(8,145,178,0.2);
    --shadow-card: 0 10px 30px -10px rgba(8,145,178,0.15);
    --radius: 1.5rem;
}

* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

body {
    background: linear-gradient(135deg, var(--bg-grad-1) 0%, var(--bg-grad-2) 50%, var(--bg-grad-3) 100%);
    background-attachment: fixed;
    padding: 20px;
    min-height: 100vh;
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
}

body::before {
    content: '';
    position: fixed;
    width: 500px; height: 500px;
    border-radius: 50%;
    background: radial-gradient(circle, rgba(103,232,249,0.2) 0%, transparent 70%);
    top: -150px; right: -150px;
    pointer-events: none;
}
body::after {
    content: '';
    position: fixed;
    width: 400px; height: 400px;
    border-radius: 50%;
    background: radial-gradient(circle, rgba(20,184,166,0.15) 0%, transparent 70%);
    bottom: -100px; left: -100px;
    pointer-events: none;
}

/* ==================== 登录表单 ==================== */
.login-form {
    background: var(--surface);
    backdrop-filter: blur(20px);
    border-radius: var(--radius);
    box-shadow: var(--shadow-lg);
    width: 320px;
    position: absolute;
    left: 50%; top: 50%;
    transform: translate(-50%, -50%);
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 15px;
    text-align: center;
    overflow: hidden;
}
.login-form .header {
    width: 100%;
    background: linear-gradient(135deg, var(--accent), var(--primary), var(--bg-grad-3));
    color: #fff;
    font-size: 26px;
    font-weight: 800;
    text-align: center;
    padding: 24px;
    display: flex;
    align-items: center;
    justify-content: center;
    letter-spacing: 5px;
}
.login-form input {
    width: 80%;
    padding: 14px;
    font-size: 16px;
    text-align: center;
    border: 2px solid var(--border);
    border-radius: 12px;
    transition: border-color 0.2s, box-shadow 0.2s;
    outline: none;
}
.login-form input:focus {
    border-color: var(--primary);
    box-shadow: 0 0 0 4px var(--primary-glow);
}
.login-form button {
    width: 56px; height: 56px;
    border-radius: 50%;
    border: none;
    background: linear-gradient(135deg, var(--primary), var(--primary-dark));
    color: white;
    margin: 10px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.25s;
    box-shadow: 0 6px 20px var(--primary-glow);
}
.login-form button:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 28px var(--primary-glow);
}
.login-form button:active {
    transform: scale(0.95);
}

/* ==================== 管理主容器 ==================== */
.container {
    max-width: 1000px;
    margin: 0 auto;
    background: var(--surface);
    backdrop-filter: blur(20px);
    border-radius: var(--radius);
    box-shadow: var(--shadow-lg);
    padding: 30px;
    position: relative;
    overflow: hidden;
}
.container::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 4px;
    background: linear-gradient(90deg, var(--accent), var(--primary), var(--bg-grad-3));
}

.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 18px;
    margin-bottom: 20px;
    border-bottom: 2px solid #ecfeff;
    padding-bottom: 20px;
}

.title {
    font-size: 24px;
    font-weight: 800;
    background: linear-gradient(135deg, var(--accent), var(--primary));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    display: flex;
    align-items: center;
    gap: 10px;
}
.title svg { -webkit-text-fill-color: var(--primary); color: var(--primary); }

.actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.btn {
    border: none;
    padding: 8px 18px;
    border-radius: 40px;
    font-weight: 600;
    color: #0f172a;
    cursor: pointer;
    transition: all 0.25s;
    font-size: 14px;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 4px;
}

.btn-index {
    background: linear-gradient(135deg, #cffafe, #a5f3fc);
    color: var(--primary-dark);
}
.btn-index:hover {
    background: linear-gradient(135deg, #a5f3fc, #67e8f9);
    box-shadow: 0 4px 12px var(--primary-glow);
}
.btn-refresh {
    background: linear-gradient(135deg, #ecfeff, #cffafe);
    color: var(--primary-dark);
}
.btn-refresh:hover {
    background: linear-gradient(135deg, #cffafe, #a5f3fc);
    box-shadow: 0 4px 12px var(--primary-glow);
}
.btn-del {
    background: linear-gradient(135deg, #fee2e2, #fecaca);
    color: #b91c1c;
}
.btn-del:hover {
    background: linear-gradient(135deg, #fecaca, #fca5a5);
    box-shadow: 0 4px 12px rgba(239,68,68,0.3);
}
.btn-camera {
    background: linear-gradient(135deg, #d1fae5, #a7f3d0);
    color: #047857;
}
.btn-camera:hover {
    background: linear-gradient(135deg, #a7f3d0, #6ee7b7);
    box-shadow: 0 4px 12px rgba(16,185,129,0.3);
}

/* ==================== 统计栏 ==================== */
.stats-bar {
    background: linear-gradient(135deg, #ecfeff, #f0fdfa);
    padding: 12px 24px;
    border-radius: 60px;
    margin-bottom: 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
    font-size: 14px;
    color: var(--primary-dark);
    font-weight: 600;
    border: 1px solid #cffafe;
}

.sum { display: flex; align-items: center; gap: 4px; }
.sum svg { color: var(--primary); }

/* ==================== 图片网格 ==================== */
.image-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
    gap: 20px;
    margin-top: 20px;
}

.image-card {
    background: white;
    border-radius: 14px;
    overflow: hidden;
    transition: all 0.25s;
    border: 2px solid var(--border);
    position: relative;
}

.image-card:hover {
    transform: translateY(-4px);
    box-shadow: var(--shadow-card);
    border-color: var(--primary-light);
}

.img-checkbox {
    position: absolute;
    top: 8px; right: 8px;
    z-index: 99;
    width: 20px; height: 20px;
    cursor: pointer;
    accent-color: var(--primary);
}

.image-card img {
    width: 100%;
    aspect-ratio: 1 / 1;
    object-fit: cover;
    display: block;
    background: #f1f5f9;
    cursor: pointer;
    transition: transform 0.3s;
}
.image-card:hover img {
    transform: scale(1.05);
}

/* 视频缩略图 */
.video-thumb {
    position: relative;
    width: 100%;
    aspect-ratio: 1 / 1;
    background: #0f172a;
    cursor: pointer;
    overflow: hidden;
}
.video-thumb video {
    width: 100%;
    height: 100%;
    object-fit: cover;
    pointer-events: none;
}
.video-play-icon {
    position: absolute;
    top: 50%; left: 50%;
    transform: translate(-50%, -50%);
    width: 48px; height: 48px;
    border-radius: 50%;
    background: rgba(6,182,212,0.85);
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    backdrop-filter: blur(4px);
    transition: all 0.25s;
}
.video-thumb:hover .video-play-icon {
    background: rgba(6,182,212,1);
    transform: translate(-50%, -50%) scale(1.15);
}
.video-badge {
    position: absolute;
    top: 8px; left: 8px;
    background: rgba(6,182,212,0.9);
    color: white;
    font-size: 10px;
    font-weight: 700;
    padding: 2px 8px;
    border-radius: 4px;
    letter-spacing: 1px;
}

.image-info {
    padding: 10px 8px;
    font-size: 0.7rem;
    color: var(--text-muted);
    text-align: center;
    background: white;
    border-top: 1px solid var(--border);
    word-break: break-all;
}

.filename {
    font-weight: 600;
    margin-bottom: 4px;
    color: var(--text-main);
    font-size: 12px;
}

.empty-state {
    text-align: center;
    padding: 60px 20px;
    color: var(--text-light);
    font-weight: 300;
}

.empty-state svg {
    margin-bottom: 15px;
    opacity: 0.4;
    color: var(--primary);
}

/* ==================== 底部栏 ==================== */
.footer-bar {
    margin-top: 28px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
    padding-top: 18px;
    border-top: 2px solid #ecfeff;
}

.select-all {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 14px;
    cursor: pointer;
    color: var(--text-muted);
}
.select-all input { accent-color: var(--primary); width: 18px; height: 18px; }

.tip { font-size: 14px; color: var(--text-light); }

.dev-info {
    text-align: center;
    font-size: 11px;
    color: var(--text-light);
    margin-top: 12px;
    padding-top: 8px;
}
.dev-info a {
    color: var(--primary-dark);
    text-decoration: none;
    transition: color 0.2s;
    font-weight: 500;
}
.dev-info a:hover { color: var(--primary); }

/* ==================== Toast & 弹窗 ==================== */
.toast-msg {
    position: fixed;
    bottom: 30px;
    left: 20px; right: 20px;
    background: linear-gradient(135deg, var(--primary-dark), var(--accent));
    backdrop-filter: blur(12px);
    color: white;
    text-align: center;
    padding: 12px 24px;
    border-radius: 60px;
    font-size: 13px;
    font-weight: 600;
    opacity: 0;
    transition: 0.25s;
    pointer-events: none;
    z-index: 1000;
    box-shadow: 0 8px 24px rgba(8,145,178,0.4);
}

.loading {
    text-align: center;
    padding: 40px;
    color: var(--text-light);
}
.loading svg { color: var(--primary); }

.preview-modal {
    display: none;
    position: fixed;
    top: 0; left: 0;
    width: 100%; height: 100%;
    background: rgba(0,0,0,0.9);
    backdrop-filter: blur(8px);
    z-index: 2000;
    justify-content: center;
    align-items: center;
    cursor: pointer;
}

.preview-modal img {
    max-width: 90%;
    max-height: 90%;
    object-fit: contain;
    border-radius: 12px;
    box-shadow: 0 0 40px var(--primary-glow);
}

.close-preview {
    position: absolute;
    top: 20px; right: 30px;
    color: white;
    font-size: 40px;
    font-weight: bold;
    cursor: pointer;
    transition: color 0.2s;
}
.close-preview:hover { color: var(--primary-light); }

/* ==================== 分页 ==================== */
.pagination {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 8px;
    margin-top: 20px;
    flex-wrap: wrap;
}

.page-btn {
    background: white;
    border: 1px solid var(--border);
    padding: 8px 14px;
    border-radius: 10px;
    cursor: pointer;
    font-size: 14px;
    font-weight: 500;
    color: var(--text-muted);
    transition: all 0.2s;
}
.page-btn:hover {
    border-color: var(--primary);
    color: var(--primary-dark);
    box-shadow: 0 2px 8px var(--primary-glow);
}
.page-btn.active {
    background: linear-gradient(135deg, var(--primary), var(--primary-dark));
    color: white;
    border-color: transparent;
    box-shadow: 0 4px 12px var(--primary-glow);
}
.page-btn.disabled { opacity: 0.4; cursor: not-allowed; }

.page-info {
    font-size: 14px;
    color: var(--text-light);
    margin: 0 10px;
}

/* ==================== 响应式 ==================== */
@media (max-width: 640px) {
    .container { padding: 1rem; border-radius: 1rem; }
    .image-grid { gap: 12px; grid-template-columns: repeat(auto-fill, minmax(120px, 1fr)); }
    .title { font-size: 18px; }
    .page-btn { padding: 6px 10px; font-size: 12px; }
    .actions { gap: 6px; }
    .btn { padding: 6px 12px; font-size: 13px; }
}
</style>
</head>
<body>

<?php if (!$isLoggedIn): ?>
<!-- ==================== 登录表单 ==================== -->
<form method="post" action="?act=login" class="login-form">
	<div class="header">通行证</div>
	<input type="password" name="password" placeholder="请输入密码">
	<button type="submit"><svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" fill="currentColor" viewBox="0 0 24 24"><path d="m9 17 6-5-6-5v4H2v2h7z"></path><path d="M13 3v2c3.86 0 7 3.14 7 7s-3.14 7-7 7v2c4.96 0 9-4.04 9-9s-4.04-9-9-9"></path></svg></button>
	<div class="actions" style="margin-bottom:20px;width:100%;justify-content:space-around;">
		<a href="index.php" class="btn btn-index">返回首页</a>
		<a href="index.php?mode=camera" class="btn btn-camera">拍照/录像</a>
	</div>
	<div class="dev-info">开发者：抖音 <a href="https://www.douyin.com/user/NCYXF" target="_blank">@NCYXF</a> · GitHub <a href="https://github.com/huwangkeji" target="_blank">@huwangkeji</a></div>
</form>

<?php else: ?>
<!-- ==================== 图片管理主界面 ==================== -->
<div class="container">
    <div class="header">
        <div class="title">
            <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" fill="currentColor" viewBox="0 0 24 24"><path d="M4 21h16c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2H4c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2M4 5h16v14H4z"></path><path d="M7.5 8a1.5 1.5 0 1 0 0 3 1.5 1.5 0 1 0 0-3m3 6L9 12l-3 4h12l-4.5-6z"></path></svg>
            图片管理
        </div>
        <div class="actions">
            <a href="index.php" class="btn btn-index">返回首页</a>
            <a href="index.php?mode=camera" class="btn btn-camera">拍照/录像</a>
            <button id="refreshBtn" class="btn btn-refresh">刷新列表</button>
            <button id="deleteSelectedBtn" class="btn btn-del">删除选中</button>
            <a href="?act=logout" class="btn btn-index">退出登录</a>
        </div>
    </div>

    <div class="stats-bar" id="statsBar">
        <span class="sum"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="currentColor" viewBox="0 0 24 24"><path d="M4 2H2v19c0 .55.45 1 1 1h19v-2H4z"></path><path d="M17 12h2v6h-2zm-5-8h2v14h-2zM7 9h2v9H7z"></path></svg>总计<span id="totalCount">0</span>个文件</span>
        <span class="sum"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="currentColor" viewBox="0 0 24 24"><path d="M10.5 15.5c-.26 0-.51-.1-.71-.29l-2.5-2.5L8.7 11.3l1.79 1.79 4.79-4.79 1.41 1.41-5.5 5.5c-.2.2-.45.29-.71.29Z"></path><path d="M19 21H5c-1.1 0-2-.9-2-2V5c0-1.1.9-2 2-2h14c1.1 0 2 .9 2 2v14c0 1.1-.9 2-2 2M5 5v14h14V5z"></path></svg>已选择<span id="selectedCount">0</span> 个</span>
    </div>

    <div id="imageListContainer" class="image-grid">
        <div class="loading">
            <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="10" stroke-dasharray="30" stroke-dashoffset="10">
                    <animate attributeName="stroke-dashoffset" from="30" to="0" dur="1s" repeatCount="indefinite"/>
                </circle>
            </svg>
            <p>加载中...</p>
        </div>
    </div>

    <!-- 分页控件 -->
    <div id="pagination" class="pagination"></div>

    <div class="footer-bar">
        <label class="select-all">
            <input type="checkbox" id="selectAllCheckbox"> 全选 / 取消
        </label>
        <span class="tip">点击图片/视频可预览</span>
    </div>
    <div class="dev-info">开发者：抖音 <a href="https://www.douyin.com/user/NCYXF" target="_blank">@NCYXF</a> · GitHub <a href="https://github.com/huwangkeji" target="_blank">@huwangkeji</a></div>
</div>

<div id="toastMsg" class="toast-msg"></div>
<div id="previewModal" class="preview-modal">
    <span class="close-preview">&times;</span>
    <img id="previewImage" src="" alt="预览">
    <video id="previewVideo" controls style="display:none;max-width:90%;max-height:90%;border-radius:12px;box-shadow:0 0 40px var(--primary-glow);"></video>
</div>

<script>
var scriptName = 'view.php';
var IMAGE_FOLDER = '<?php echo $uploadFolder; ?>';
var currentImages = [];
var currentPage = 1;
var pageSize = 8;
var totalPages = 1;

// 视频扩展名集合
var videoExts = ['mp4', 'webm', 'mov', 'avi', 'mkv'];

function getFileType(filename) {
    var ext = filename.split('.').pop().toLowerCase();
    return videoExts.indexOf(ext) >= 0 ? 'video' : 'image';
}

function showToast(msg, isError) {
    var toast = document.getElementById('toastMsg');
    toast.textContent = msg;
    toast.style.background = isError
        ? 'linear-gradient(135deg, #b91c1c, #dc2626)'
        : 'linear-gradient(135deg, #0891b2, #0ea5e9)';
    toast.style.opacity = '1';
    setTimeout(function() { toast.style.opacity = '0'; }, 2000);
}

function getCurrentPageImages() {
    var start = (currentPage - 1) * pageSize;
    var end = start + pageSize;
    return currentImages.slice(start, end);
}

function renderPagination() {
    if (totalPages <= 1) {
        document.getElementById('pagination').innerHTML = '';
        return;
    }
    var html = '';
    if (currentPage > 1) {
        html += '<button class="page-btn" onclick="goToPage(' + (currentPage - 1) + ')">上一页</button>';
    } else {
        html += '<button class="page-btn disabled" disabled>上一页</button>';
    }
    var startPage = Math.max(1, currentPage - 2);
    var endPage = Math.min(totalPages, currentPage + 2);
    if (startPage > 1) {
        html += '<button class="page-btn" onclick="goToPage(1)">1</button>';
        if (startPage > 2) html += '<span class="page-info">...</span>';
    }
    for (var i = startPage; i <= endPage; i++) {
        if (i === currentPage) {
            html += '<button class="page-btn active" disabled>' + i + '</button>';
        } else {
            html += '<button class="page-btn" onclick="goToPage(' + i + ')">' + i + '</button>';
        }
    }
    if (endPage < totalPages) {
        if (endPage < totalPages - 1) html += '<span class="page-info">...</span>';
        html += '<button class="page-btn" onclick="goToPage(' + totalPages + ')">' + totalPages + '</button>';
    }
    if (currentPage < totalPages) {
        html += '<button class="page-btn" onclick="goToPage(' + (currentPage + 1) + ')">下一页</button>';
    } else {
        html += '<button class="page-btn disabled" disabled>下一页</button>';
    }
    document.getElementById('pagination').innerHTML = html;
}

function goToPage(page) {
    if (page < 1 || page > totalPages) return;
    currentPage = page;
    renderImageList(getCurrentPageImages());
    renderPagination();
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function renderImageList(images) {
    var container = document.getElementById('imageListContainer');
    var totalSpan = document.getElementById('totalCount');

    if (!currentImages.length) {
        container.innerHTML = '\
            <div class="empty-state">\
            <svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" fill="currentColor" viewBox="0 0 24 24"><path d="M5 21h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2m0-2v-1.59l3-3 1.29 1.29c.39.39 1.02.39 1.41 0l5.29-5.29 3 3V19h-14ZM19 5v5.59L16.71 8.3a.996.996 0 0 0-1.41 0l-5.29 5.29-1.29-1.29a.996.996 0 0 0-1.41 0l-2.29 2.29V5h14Z"></path><path d="M8.5 7a1.5 1.5 0 1 0 0 3 1.5 1.5 0 1 0 0-3"></path></svg>\
            <p>暂无文件</p>\
            </div>';
        totalSpan.innerText = '0';
        document.getElementById('selectedCount').innerText = '0';
        return;
    }

    totalSpan.innerText = currentImages.length;
    totalPages = Math.ceil(currentImages.length / pageSize);

    if (!images.length) {
        container.innerHTML = '<div class="empty-state"><p>暂无文件</p></div>';
    } else {
        var html = '';
        for (var i = 0; i < images.length; i++) {
            var item = images[i];
            var fileName = item.name;
            var fileType = item.type || getFileType(fileName);
            var displayName = fileName.length > 28 ? fileName.substring(0, 25) + '...' : fileName;
            var safeName = fileName.replace(/"/g, '&quot;');
            var safeSrc = IMAGE_FOLDER + fileName.replace(/'/g, "\\'");

            html += '<div class="image-card" data-filename="' + safeName + '">' +
                '<input type="checkbox" class="img-checkbox" data-filename="' + safeName + '" id="chk_' + i + '">';

            if (fileType === 'video') {
                html += '<div class="video-thumb" onclick="previewVideo(\'' + safeSrc + '\')">' +
                    '<video src="' + IMAGE_FOLDER + fileName + '" preload="metadata" loading="lazy"></video>' +
                    '<div class="video-play-icon">▶</div>' +
                    '<div class="video-badge">VIDEO</div>' +
                    '</div>';
            } else {
                html += '<img src="' + IMAGE_FOLDER + fileName + '" alt="' + fileName + '" loading="lazy" onclick="previewImage(\'' + safeSrc + '\')">';
            }

            html += '<div class="image-info">' +
                '<div class="filename" title="' + fileName + '">' + displayName + '</div>' +
                '</div>' +
                '</div>';
        }
        container.innerHTML = html;
    }

    attachCheckboxEvents();
    updateSelectedCount();
    renderPagination();
}

function attachCheckboxEvents() {
    var checkboxes = document.querySelectorAll('.img-checkbox');
    for (var i = 0; i < checkboxes.length; i++) {
        checkboxes[i].onchange = updateSelectedCount;
    }
    var selectAllChk = document.getElementById('selectAllCheckbox');
    if (selectAllChk) {
        selectAllChk.onchange = handleSelectAll;
    }
}

function handleSelectAll(e) {
    var isChecked = e.target.checked;
    var allCheckboxes = document.querySelectorAll('.img-checkbox');
    for (var i = 0; i < allCheckboxes.length; i++) {
        allCheckboxes[i].checked = isChecked;
    }
    updateSelectedCount();
}

function updateSelectedCount() {
    var selected = document.querySelectorAll('.img-checkbox:checked').length;
    document.getElementById('selectedCount').innerText = selected;
    var selectAllChk = document.getElementById('selectAllCheckbox');
    var total = document.querySelectorAll('.img-checkbox').length;
    if (selectAllChk) {
        selectAllChk.checked = (total > 0 && selected === total);
        selectAllChk.indeterminate = (selected > 0 && selected < total);
    }
}

function fetchImageList() {
    var container = document.getElementById('imageListContainer');
    container.innerHTML = '<div class="loading"><p>加载中...</p></div>';

    var xhr = new XMLHttpRequest();
    xhr.open('GET', scriptName + '?mode=listImages', true);
    xhr.onreadystatechange = function() {
        if (xhr.readyState === 4) {
            if (xhr.status === 200) {
                try {
                    var data = JSON.parse(xhr.responseText);
                    if (data.success && Array.isArray(data.files)) {
                        currentImages = data.files;
                        currentPage = 1;
                        renderImageList(getCurrentPageImages());
                    } else {
                        container.innerHTML = '<div class="empty-state">⚠️ 获取列表失败</div>';
                    }
                } catch(e) {
                    container.innerHTML = '<div class="empty-state">❌ 解析数据失败</div>';
                    console.error('解析错误:', e);
                }
            } else {
                container.innerHTML = '<div class="empty-state">❌ HTTP错误: ' + xhr.status + '</div>';
            }
        }
    };
    xhr.send();
}

function deleteSelectedImages() {
    var selectedCheckboxes = document.querySelectorAll('.img-checkbox:checked');
    if (selectedCheckboxes.length === 0) {
        showToast('请先选择要删除的图片', true);
        return;
    }
    if (!confirm('确定要删除 ' + selectedCheckboxes.length + ' 个文件吗？\n操作不可恢复！')) return;

    var filesToDelete = [];
    for (var i = 0; i < selectedCheckboxes.length; i++) {
        filesToDelete.push(selectedCheckboxes[i].getAttribute('data-filename'));
    }
    var filesParam = filesToDelete.join(',');

    var xhr = new XMLHttpRequest();
    xhr.open('POST', scriptName + '?mode=deleteMultiple', true);
    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
    xhr.onreadystatechange = function() {
        if (xhr.readyState === 4) {
            if (xhr.status === 200) {
                try {
                    var result = JSON.parse(xhr.responseText);
                    if (result.success) {
                        showToast('✅ 成功删除 ' + result.deletedCount + ' 个文件');
                        fetchImageList();
                    } else {
                        showToast('删除失败: ' + (result.message || '未知错误'), true);
                    }
                } catch(e) {
                    showToast('删除失败: 响应解析错误', true);
                }
            } else {
                showToast('删除失败: HTTP ' + xhr.status, true);
            }
        }
    };
    xhr.send('files=' + encodeURIComponent(filesParam));
}

function previewImage(src) {
    var modal = document.getElementById('previewModal');
    var previewImg = document.getElementById('previewImage');
    var previewVid = document.getElementById('previewVideo');
    previewImg.style.display = 'block';
    previewVid.style.display = 'none';
    previewVid.pause();
    previewImg.src = src;
    modal.style.display = 'flex';
}

function previewVideo(src) {
    var modal = document.getElementById('previewModal');
    var previewImg = document.getElementById('previewImage');
    var previewVid = document.getElementById('previewVideo');
    previewImg.style.display = 'none';
    previewVid.style.display = 'block';
    previewVid.src = src;
    modal.style.display = 'flex';
}

document.querySelector('.close-preview').onclick = function() {
    var modal = document.getElementById('previewModal');
    var previewVid = document.getElementById('previewVideo');
    previewVid.pause();
    modal.style.display = 'none';
};
document.getElementById('previewModal').onclick = function(e) {
    if (e.target === this) {
        var previewVid = document.getElementById('previewVideo');
        previewVid.pause();
        this.style.display = 'none';
    }
};
document.onkeydown = function(e) {
    if (e.key === 'Escape') {
        var modal = document.getElementById('previewModal');
        var previewVid = document.getElementById('previewVideo');
        previewVid.pause();
        modal.style.display = 'none';
    }
};

document.getElementById('refreshBtn').onclick = function() {
    fetchImageList();
    showToast('刷新中...');
};

document.getElementById('deleteSelectedBtn').onclick = deleteSelectedImages;

fetchImageList();
</script>
<?php endif; ?>
</body>
</html>
