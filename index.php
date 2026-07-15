<?php

date_default_timezone_set('Asia/Shanghai');

$uploadFolder = 'upload/';

// 允许的图片和视频扩展名
$allowedImageExt = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
$allowedVideoExt = ['mp4', 'webm', 'mov', 'avi', 'mkv'];

function getBaseUrl() {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $script = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
    return $protocol . $host . $script;
}

function genFileName($ext) {
    $now = new DateTime();
    $ms = sprintf('%03d', (int)((microtime(true) - floor(microtime(true))) * 1000));
    return $now->format('Ymd_His') . '_' . $ms . '.' . $ext;
}

// ==================== POST: 处理文件上传（照片 + 视频） ====================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=UTF-8');

    // 判断是照片还是视频
    $fileKey = null;
    if (!empty($_FILES['photo'])) $fileKey = 'photo';
    elseif (!empty($_FILES['video'])) $fileKey = 'video';

    if ($fileKey === null) {
        echo json_encode(['success' => false, 'message' => '未检测到上传文件']);
        exit;
    }

    $file = $_FILES[$fileKey];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errMsgs = [
            UPLOAD_ERR_INI_SIZE   => '文件超过服务器限制',
            UPLOAD_ERR_FORM_SIZE  => '文件超过表单限制',
            UPLOAD_ERR_PARTIAL    => '文件只有部分被上传',
            UPLOAD_ERR_NO_FILE    => '没有文件被上传',
            UPLOAD_ERR_NO_TMP_DIR => '缺少临时目录',
            UPLOAD_ERR_CANT_WRITE => '无法写入磁盘',
            UPLOAD_ERR_EXTENSION  => '扩展阻止了上传',
        ];
        $msg = $errMsgs[$file['error']] ?? '未知上传错误';
        echo json_encode(['success' => false, 'message' => $msg]);
        exit;
    }

    $originalName = $file['name'] ?? ($fileKey . '.bin');
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    if ($ext === '') {
        $ext = ($fileKey === 'video') ? 'mp4' : 'jpg';
    }

    // 扩展名白名单校验
    $allAllowed = array_merge($GLOBALS['allowedImageExt'], $GLOBALS['allowedVideoExt']);
    if (!in_array($ext, $allAllowed)) {
        echo json_encode(['success' => false, 'message' => '不支持的文件类型: ' . $ext]);
        exit;
    }

    $fileName = genFileName($ext);

    $savePath = __DIR__ . DIRECTORY_SEPARATOR . $uploadFolder;
    if (!is_dir($savePath)) {
        @mkdir($savePath, 0777, true);
    }

    $fullPath = $savePath . DIRECTORY_SEPARATOR . $fileName;

    if (move_uploaded_file($file['tmp_name'], $fullPath)) {
        // 如果是 webm 视频，用 ffmpeg 转为 mp4
        $isVideo = in_array($ext, $GLOBALS['allowedVideoExt']);
        if ($isVideo && $ext === 'webm') {
            $mp4Name = genFileName('mp4');
            $mp4Path = $savePath . DIRECTORY_SEPARATOR . $mp4Name;
            $ffmpegCmd = 'ffmpeg -y -i ' . escapeshellarg($fullPath) . ' -c:v libx264 -c:a aac -movflags +faststart ' . escapeshellarg($mp4Path) . ' 2>&1';
            $output = [];
            $retCode = 0;
            @exec($ffmpegCmd, $output, $retCode);
            if ($retCode === 0 && file_exists($mp4Path)) {
                // 转码成功，删除原 webm
                @unlink($fullPath);
                echo json_encode(['success' => true, 'filename' => $mp4Name, 'type' => 'video']);
            } else {
                // 转码失败，保留原 webm
                echo json_encode(['success' => true, 'filename' => $fileName, 'type' => 'video', 'note' => 'mp4转码失败，保留webm']);
            }
        } else {
            echo json_encode(['success' => true, 'filename' => $fileName, 'type' => $isVideo ? 'video' : 'image']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => '保存文件失败']);
    }
    exit;
}

$mode = $_GET['mode'] ?? '';
$baseUrl = getBaseUrl();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
<title>手机拍照上传系统</title>
<script src="js/qrcode.min.js"></script>
<style>
:root {
	--primary: #06b6d4;
	--primary-dark: #0891b2;
	--primary-light: #67e8f9;
	--primary-glow: rgba(6,182,212,0.35);
	--bg-grad-1: #0ea5e9;
	--bg-grad-2: #06b6d4;
	--bg-grad-3: #14b8a6;
	--surface: rgba(255,255,255,0.95);
	--text-main: #0f172a;
	--text-muted: #64748b;
	--text-light: #94a3b8;
	--border: #e2e8f0;
	--shadow-lg: 0 25px 50px -12px rgba(8,145,178,0.25);
	--shadow-card: 0 10px 30px -10px rgba(8,145,178,0.2);
	--radius: 1.5rem;
	--rec-color: #ef4444;
}

* {
	box-sizing: border-box;
	margin: 0;
	padding: 0;
}

a { text-decoration: none; cursor: pointer; }

body {
	background: linear-gradient(135deg, var(--bg-grad-1) 0%, var(--bg-grad-2) 50%, var(--bg-grad-3) 100%);
	background-attachment: fixed;
	margin: 0;
	padding: 10px;
	display: flex;
	justify-content: center;
	align-items: center;
	min-height: 100vh;
	font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
}

body::before {
	content: '';
	position: fixed;
	width: 500px; height: 500px;
	border-radius: 50%;
	background: radial-gradient(circle, rgba(103,232,249,0.25) 0%, transparent 70%);
	top: -150px; right: -150px;
	pointer-events: none;
}
body::after {
	content: '';
	position: fixed;
	width: 400px; height: 400px;
	border-radius: 50%;
	background: radial-gradient(circle, rgba(20,184,166,0.2) 0%, transparent 70%);
	bottom: -100px; left: -100px;
	pointer-events: none;
}

.container {
	max-width: 500px;
	width: 100%;
	background: var(--surface);
	backdrop-filter: blur(20px);
	border-radius: var(--radius);
	box-shadow: var(--shadow-lg);
	padding: 2rem 1.8rem 1.8rem;
	position: relative;
	overflow: hidden;
}

.container::before {
	content: '';
	position: absolute;
	top: 0; left: 0; right: 0;
	height: 4px;
	background: linear-gradient(90deg, var(--bg-grad-1), var(--bg-grad-2), var(--bg-grad-3));
}

.title {
	font-size: 26px;
	font-weight: 800;
	margin: 0 0 0.5rem 0;
	background: linear-gradient(135deg, #0ea5e9, #06b6d4);
	-webkit-background-clip: text;
	-webkit-text-fill-color: transparent;
	background-clip: text;
	text-align: center;
	display: flex;
	align-items: center;
	justify-content: center;
	gap: 12px;
}

.title svg {
	color: var(--primary);
	-webkit-text-fill-color: var(--primary);
}

.subtitle {
	text-align: center;
	font-size: 13px;
	color: var(--text-muted);
	margin-bottom: 1.5rem;
	letter-spacing: 1px;
}

.qrcard {
	text-align: center;
	margin-bottom: 1.2rem;
}

.qrcode-area {
	display: flex;
	justify-content: center;
	margin: 10px 0;
}

#qrcode {
	display: inline-block;
	background: white;
	padding: 12px;
	border-radius: 1rem;
	box-shadow: 0 8px 24px -8px var(--primary-glow);
	border: 2px solid var(--primary-light);
}
#qrcode img,
#qrcode canvas {
	display: block;
	border-radius: 0.5rem;
}

.qrTip {
	font-size: 0.78rem;
	line-height: 1.75;
	color: var(--text-muted);
	background: linear-gradient(135deg, #ecfeff, #f0fdfa);
	display: inline-block;
	padding: 8px 24px;
	border-radius: 60px;
	border: 1px solid var(--primary-light);
	word-break: break-all;
}

.footer-note {
	text-align: center;
	font-size: 12px;
	color: var(--text-muted);
	margin-top: 24px;
	border-top: 1px solid var(--border);
	padding-top: 16px;
	display: flex;
	align-items: center;
	justify-content: space-between;
}

.view-link {
	border: 1px solid var(--primary);
	color: var(--primary-dark);
	padding: 6px 18px;
	border-radius: 20px;
	font-size: 14px;
	font-weight: 600;
	transition: all 0.25s;
}
.view-link:hover {
	background: var(--primary);
	color: white;
	box-shadow: 0 4px 14px var(--primary-glow);
}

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
.dev-info a:hover {
	color: var(--primary);
}

/* ==================== 相机全屏 ==================== */
.camera-fullscreen {
	position: fixed;
	top: 0; left: 0;
	width: 100%; height: 100%;
	background: #000;
	display: flex;
	flex-direction: column;
	z-index: 1000;
}

.camera-header {
	background: linear-gradient(135deg, rgba(8,145,178,0.8), rgba(14,165,233,0.8));
	color: white;
	padding: 14px 16px;
	text-align: center;
	font-weight: 600;
	backdrop-filter: blur(20px);
	font-size: 1.2rem;
	letter-spacing: 2px;
	display: flex;
	align-items: center;
	justify-content: center;
	gap: 10px;
}

/* 模式切换 */
.mode-switch {
	display: flex;
	gap: 4px;
	background: rgba(0,0,0,0.3);
	border-radius: 30px;
	padding: 3px;
}
.mode-tab {
	padding: 6px 16px;
	border-radius: 20px;
	font-size: 13px;
	font-weight: 600;
	color: rgba(255,255,255,0.6);
	cursor: pointer;
	border: none;
	background: none;
	transition: all 0.25s;
}
.mode-tab.active {
	background: linear-gradient(135deg, var(--primary), var(--primary-dark));
	color: white;
	box-shadow: 0 2px 8px var(--primary-glow);
}

.camera-video-container {
	flex: 1;
	position: relative;
	background: #111;
	overflow: hidden;
}

.camera-video {
	width: 100%;
	height: 100%;
	object-fit: cover;
}

/* 录制计时器 */
.rec-timer {
	display: none;
	position: absolute;
	top: 16px;
	left: 50%;
	transform: translateX(-50%);
	background: rgba(239,68,68,0.9);
	color: white;
	padding: 6px 16px;
	border-radius: 30px;
	font-size: 14px;
	font-weight: 700;
	font-family: monospace;
	z-index: 10;
	align-items: center;
	gap: 6px;
}
.rec-timer.show { display: flex; }
.rec-dot {
	width: 8px; height: 8px;
	border-radius: 50%;
	background: white;
	animation: blink 1s infinite;
}
@keyframes blink {
	0%, 50% { opacity: 1; }
	51%, 100% { opacity: 0.3; }
}

.camera-controls {
	padding: 24px 20px 20px;
	background: linear-gradient(180deg, rgba(15,23,42,0.95), rgba(8,145,178,0.2));
	display: grid;
	grid-template-columns: 1fr 1fr;
	justify-content: center;
	gap: 24px;
	align-items: center;
	justify-items: center;
	text-align: center;
}

.op-btn {
	background: none;
	border: none;
	width: 56px;
	height: 56px;
	border-radius: 50%;
	font-size: 1.2rem;
	font-weight: bold;
	color: white;
	cursor: pointer;
	transition: all 0.2s;
	display: flex;
	align-items: center;
	justify-content: center;
}

/* 拍照按钮 */
#captureBtn {
	background: linear-gradient(135deg, var(--primary), var(--primary-dark));
	box-shadow: 0 0 20px var(--primary-glow);
}
#captureBtn:active {
	transform: scale(0.92);
	box-shadow: 0 0 30px var(--primary-glow);
}

/* 录像按钮 */
#recordBtn {
	display: none;
	background: linear-gradient(135deg, var(--rec-color), #dc2626);
	box-shadow: 0 0 20px rgba(239,68,68,0.4);
}
#recordBtn.recording {
	background: linear-gradient(135deg, #dc2626, #991b1b);
	box-shadow: 0 0 30px rgba(239,68,68,0.6);
	animation: pulse-rec 1.5s infinite;
}
@keyframes pulse-rec {
	0%, 100% { box-shadow: 0 0 20px rgba(239,68,68,0.4); }
	50% { box-shadow: 0 0 35px rgba(239,68,68,0.7); }
}
#recordBtn:active { transform: scale(0.92); }

/* 返回按钮 */
#backBtn {
	border: 2px solid rgba(255,255,255,0.3);
}
#backBtn:active {
	transform: scale(0.92);
	border-color: var(--primary-light);
}

.camera-dev-info {
	text-align: center;
	color: rgba(103,232,249,0.4);
	font-size: 11px;
	padding: 8px;
	background: #0f172a;
	letter-spacing: 1px;
}

.toast-msg {
	position: fixed;
	bottom: 100px;
	left: 20px; right: 20px;
	background: rgba(8,145,178,0.92);
	backdrop-filter: blur(12px);
	color: white;
	text-align: center;
	padding: 10px 16px;
	border-radius: 50px;
	font-size: 0.8rem;
	pointer-events: none;
	opacity: 0;
	transition: 0.25s;
	z-index: 2000;
	box-shadow: 0 8px 24px rgba(0,0,0,0.3);
}

@media (max-width: 480px) {
	.container { padding: 1.5rem 1.2rem; }
	.title { font-size: 22px; }
}
</style>
</head>

<?php if ($mode === 'camera'): ?>
<!-- ==================== 相机模式 ==================== -->
<body>
<div class="camera-fullscreen" id="cameraApp">
	<div class="camera-header">
		<div class="mode-switch">
			<button class="mode-tab active" id="tabPhoto">📷 拍照</button>
			<button class="mode-tab" id="tabVideo">🎬 录像</button>
		</div>
	</div>
	<div class="camera-video-container">
		<div class="rec-timer" id="recTimer"><span class="rec-dot"></span><span id="recTime">00:00</span></div>
		<video id="video" class="camera-video" autoplay playsinline></video>
		<canvas id="canvas" style="display:none;"></canvas>
	</div>
	<div class="camera-controls">
		<button id="captureBtn" class="op-btn" title="拍照"><svg xmlns="http://www.w3.org/2000/svg" width="30" height="30" fill="currentColor" viewBox="0 0 24 24"><path d="M12 8c-2.17 0-4 1.83-4 4s1.83 4 4 4 4-1.83 4-4-1.83-4-4-4m0 6c-1.07 0-2-.93-2-2s.93-2 2-2 2 .93 2 2-.93 2-2 2"></path><path d="M20 5h-2.59L14.7 2.29a1 1 0 0 0-.71-.29h-4c-.27 0-.52.11-.71.29L6.57 5H3.98c-1.1 0-2 .9-2 2v11c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V7c0-1.1-.9-2-2-2Zm0 13H4V7h3c.27 0 .52-.11.71-.29L10.42 4h3.17l2.71 2.71c.19.19.44.29.71.29h3v11Z"></path></svg></button>
		<button id="recordBtn" class="op-btn" title="录像"><svg xmlns="http://www.w3.org/2000/svg" width="30" height="30" fill="currentColor" viewBox="0 0 24 24"><path d="M4 8H2v12a2 2 0 0 0 2 2h12v-2H4z"></path><path d="M17 4h-3l2-2h-7l2 2H8a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h9a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2m-4.5 9.5L11 12l-2 2 3.5-3.5L16 14V8z"></path></svg></button>
		<button id="backBtn" class="op-btn" title="关闭"><svg xmlns="http://www.w3.org/2000/svg" width="30" height="30" fill="currentColor" viewBox="0 0 24 24"><path d="M11 2h2v10h-2z"></path><path d="M15 4.53v2.16c2.36 1.13 4 3.53 4 6.32 0 3.86-3.14 7-7 7s-7-3.14-7-7c0-2.79 1.64-5.19 4-6.32V4.53C5.51 5.77 3 9.1 3 13c0 4.96 4.04 9 9 9s9-4.04 9-9c0-3.91-2.51-7.24-6-8.47"></path></svg></button>
	</div>
	<div id="toastMsg" class="toast-msg"></div>
	<div class="camera-dev-info">抖音 @NCYXF · GitHub @huwangkeji</div>
</div>

<script>
var uploadUrl = '<?php echo $baseUrl; ?>';
var video = document.getElementById('video');
var canvas = document.getElementById('canvas');
var captureBtn = document.getElementById('captureBtn');
var recordBtn = document.getElementById('recordBtn');
var backBtn = document.getElementById('backBtn');
var toastDiv = document.getElementById('toastMsg');
var tabPhoto = document.getElementById('tabPhoto');
var tabVideo = document.getElementById('tabVideo');
var recTimer = document.getElementById('recTimer');
var recTimeSpan = document.getElementById('recTime');

var currentMode = 'photo'; // 'photo' or 'video'
var mediaRecorder = null;
var recordedChunks = [];
var recStartTime = 0;
var recTimerInterval = null;
var cameraStream = null;

function showToast(msg, isError) {
	toastDiv.style.opacity = '1';
	toastDiv.textContent = msg;
	toastDiv.style.background = isError ? 'rgba(220,38,38,0.92)' : 'rgba(8,145,178,0.92)';
	setTimeout(function() { toastDiv.style.opacity = '0'; }, 2000);
}

// ==================== 模式切换 ====================
function switchMode(m) {
	currentMode = m;
	if (m === 'photo') {
		captureBtn.style.display = 'flex';
		recordBtn.style.display = 'none';
		tabPhoto.classList.add('active');
		tabVideo.classList.remove('active');
		stopRecording();
	} else {
		captureBtn.style.display = 'none';
		recordBtn.style.display = 'flex';
		tabPhoto.classList.remove('active');
		tabVideo.classList.add('active');
	}
}

tabPhoto.addEventListener('click', function() { switchMode('photo'); });
tabVideo.addEventListener('click', function() { switchMode('video'); });

// ==================== 相机初始化 ====================
function initCamera() {
	var resolutions = [
		{ width: { ideal: 3840 }, height: { ideal: 2160 } },
		{ width: { ideal: 2560 }, height: { ideal: 1440 } },
		{ width: { ideal: 1920 }, height: { ideal: 1080 } },
		{ width: { ideal: 1280 }, height: { ideal: 720 } },
		{ width: { ideal: 640 }, height: { ideal: 480 } }
	];

	function tryResolution(index) {
		if (index >= resolutions.length) {
			return navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' }, audio: true });
		}
		var constraints = {
			video: {
				facingMode: 'environment',
				width: resolutions[index].width,
				height: resolutions[index].height
			},
			audio: true
		};
		return navigator.mediaDevices.getUserMedia(constraints)
			.catch(function(err) {
				console.warn('分辨率', resolutions[index].width.ideal, 'x', resolutions[index].height.ideal, '失败:', err);
				return tryResolution(index + 1);
			});
	}

	tryResolution(0)
		.then(function(stream) {
			cameraStream = stream;
			video.srcObject = stream;
			return video.play();
		})
		.then(function() {
			showToast('📷 相机就绪 ' + video.videoWidth + 'x' + video.videoHeight, false);
		})
		.catch(function(err) {
			showToast('无法获取摄像头，请使用HTTPS或授权', true);
			alert('摄像头不可用:' + err.message);
		});
}

// ==================== 拍照上传 ====================
function takePhotoAndUpload() {
	if (!video.videoWidth || !video.videoHeight) {
		showToast('相机未就绪', true);
		return;
	}
	canvas.width = video.videoWidth;
	canvas.height = video.videoHeight;
	canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);
	canvas.toBlob(function(blob) {
		if (!blob) { showToast('拍照失败', true); return; }
		var now = new Date();
		var fn = now.getFullYear() +
			String(now.getMonth() + 1).padStart(2, '0') +
			String(now.getDate()).padStart(2, '0') + '_' +
			String(now.getHours()).padStart(2, '0') +
			String(now.getMinutes()).padStart(2, '0') +
			String(now.getSeconds()).padStart(2, '0') + '_' +
			String(now.getMilliseconds()).padStart(3, '0') + '.jpg';
		var formData = new FormData();
		formData.append('photo', blob, fn);
		showToast('⬆ 上传中...', false);
		fetch(uploadUrl, { method: 'POST', body: formData })
			.then(function(r) { return r.text(); })
			.then(function(text) {
				try {
					var json = JSON.parse(text);
					if (json.success) { showToast('✅ 已保存: ' + json.filename, false); }
					else { showToast('失败: ' + json.message, true); }
				} catch(e) {
					if (text.indexOf('success') > 0) { showToast('✅ 已保存', false); }
					else { showToast('服务器响应异常', true); }
				}
			})
			.catch(function(err) { showToast('网络错误: ' + err.message, true); });
	}, 'image/jpeg', 0.85);
}

// ==================== 录像上传 ====================
function startRecording() {
	if (!cameraStream) { showToast('相机未就绪', true); return; }

	// 检查 MediaRecorder 支持
	if (typeof MediaRecorder === 'undefined') {
		showToast('当前浏览器不支持录像', true);
		return;
	}

	// 选择最佳视频格式
	var mimeType = '';
	var candidates = [
		'video/webm;codecs=vp9,opus',
		'video/webm;codecs=vp8,opus',
		'video/webm',
		'video/mp4'
	];
	for (var i = 0; i < candidates.length; i++) {
		if (MediaRecorder.isTypeSupported(candidates[i])) {
			mimeType = candidates[i];
			break;
		}
	}
	if (!mimeType) { showToast('无可用视频编码', true); return; }

	recordedChunks = [];
	try {
		mediaRecorder = new MediaRecorder(cameraStream, { mimeType: mimeType });
	} catch(e) {
		showToast('录像初始化失败: ' + e.message, true);
		return;
	}

	mediaRecorder.ondataavailable = function(e) {
		if (e.data && e.data.size > 0) recordedChunks.push(e.data);
	};

	mediaRecorder.onstop = function() {
		var blob = new Blob(recordedChunks, { type: mimeType });
		var ext = mimeType.indexOf('mp4') >= 0 ? 'mp4' : 'webm';

		var now = new Date();
		var fn = now.getFullYear() +
			String(now.getMonth() + 1).padStart(2, '0') +
			String(now.getDate()).padStart(2, '0') + '_' +
			String(now.getHours()).padStart(2, '0') +
			String(now.getMinutes()).padStart(2, '0') +
			String(now.getSeconds()).padStart(2, '0') + '_' +
			String(now.getMilliseconds()).padStart(3, '0') + '.' + ext;

		var formData = new FormData();
		formData.append('video', blob, fn);
		showToast('⬆ 视频上传中 (' + (blob.size / 1024 / 1024).toFixed(1) + 'MB)...', false);

		fetch(uploadUrl, { method: 'POST', body: formData })
			.then(function(r) { return r.text(); })
			.then(function(text) {
				try {
					var json = JSON.parse(text);
					if (json.success) { showToast('✅ 视频已保存: ' + json.filename, false); }
					else { showToast('失败: ' + json.message, true); }
				} catch(e) {
					if (text.indexOf('success') > 0) { showToast('✅ 视频已保存', false); }
					else { showToast('服务器响应异常', true); }
				}
			})
			.catch(function(err) { showToast('网络错误: ' + err.message, true); });
	};

	mediaRecorder.start(1000); // 每秒收集一次数据
	recStartTime = Date.now();
	recordBtn.classList.add('recording');
	recTimer.classList.add('show');
	updateRecTimer();

	// 最长录制 5 分钟
	setTimeout(function() {
		if (mediaRecorder && mediaRecorder.state === 'recording') {
			stopRecording();
		}
	}, 5 * 60 * 1000);
}

function stopRecording() {
	if (mediaRecorder && mediaRecorder.state === 'recording') {
		mediaRecorder.stop();
	}
	recordBtn.classList.remove('recording');
	recTimer.classList.remove('show');
	if (recTimerInterval) {
		clearInterval(recTimerInterval);
		recTimerInterval = null;
	}
}

function updateRecTimer() {
	if (recTimerInterval) clearInterval(recTimerInterval);
	recTimerInterval = setInterval(function() {
		var elapsed = Math.floor((Date.now() - recStartTime) / 1000);
		var mm = String(Math.floor(elapsed / 60)).padStart(2, '0');
		var ss = String(elapsed % 60).padStart(2, '0');
		recTimeSpan.textContent = mm + ':' + ss;
	}, 500);
}

// 录像按钮：点击开始/停止
recordBtn.addEventListener('click', function() {
	if (mediaRecorder && mediaRecorder.state === 'recording') {
		stopRecording();
		showToast('⏳ 正在处理视频...', false);
	} else {
		startRecording();
	}
});

captureBtn.addEventListener('click', takePhotoAndUpload);

backBtn.addEventListener('click', function() {
	stopRecording();
	if (cameraStream) {
		cameraStream.getTracks().forEach(function(t) { t.stop(); });
	}
	window.close();
});

initCamera();

window.addEventListener('beforeunload', function() {
	stopRecording();
	if (cameraStream) {
		cameraStream.getTracks().forEach(function(t) { t.stop(); });
	}
});
</script>
</body>
</html>

<?php else: ?>
<!-- ==================== 二维码模式 ==================== -->
<body>
<div class="container">
	<div class="title">
		<svg xmlns="http://www.w3.org/2000/svg" width="36" height="36" fill="currentColor" viewBox="0 0 24 24"><path d="M12 8c-2.17 0-4 1.83-4 4s1.83 4 4 4 4-1.83 4-4-1.83-4-4-4m0 6c-1.07 0-2-.93-2-2s.93-2 2-2 2 .93 2 2-.93 2-2 2"></path><path d="M20 5h-2.59L14.7 2.29a1 1 0 0 0-.71-.29h-4c-.27 0-.52.11-.71.29L6.57 5H3.98c-1.1 0-2 .9-2 2v11c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V7c0-1.1-.9-2-2-2Zm0 13H4V7h3c.27 0 .52-.11.71-.29L10.42 4h3.17l2.71 2.71c.19.19.44.29.71.29h3v11Z"></path></svg>
		<span>随身拍照助手</span>
	</div>
	<div class="subtitle">扫码 · 拍照 · 录像 · 自动上传</div>
	<div class="qrcard">
		<div class="qrcode-area"><div id="qrcode"></div></div>
		<div class="qrTip" id="qrTip">二维码加载中...</div>
	</div>
	<div class="footer-note">
		<div>手机扫码进入相机 &gt; 拍照/录像 &gt; 自动上传至服务器</div>
		<a href="view.php"><div class="view-link">管理文件</div></a>
	</div>
	<div class="dev-info">
		<span>开发者：抖音 <a href="https://www.douyin.com/user/NCYXF" target="_blank">@NCYXF</a> · GitHub <a href="https://github.com/huwangkeji" target="_blank">@huwangkeji</a></span>
	</div>
</div>
<script>
var cameraUrl = '<?php echo $baseUrl; ?>?mode=camera';
var qrDiv = document.getElementById('qrcode');
new QRCode(qrDiv, {
	text: cameraUrl,
	width: 220,
	height: 220,
	colorDark: '#0f172a',
	colorLight: '#ffffff',
	correctLevel: QRCode.CorrectLevel.M
});
document.getElementById('qrTip').innerHTML = '扫码访问<br>' + cameraUrl;
</script>
</body>
</html>
<?php endif; ?>
