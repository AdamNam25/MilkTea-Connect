<?php
session_start();
require_once __DIR__ . '/config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php?page=login');
    exit;
}

$title = trim($_POST['title'] ?? '');
$tags = trim($_POST['tags'] ?? '');
$content = trim($_POST['content'] ?? '');
$user_id = $_SESSION['user_id'];
$category = $_POST['category'] ?? '';

if ($title === '' || $content === '') {
    header('Location: ../index.php?page=entertainment_create&error=empty');
    exit;
}

if (!in_array($category, ['chuyen-tro-linh-tinh','diem-bao','4-banh','2-banh','the-duc-the-thao','am-thuc-du-lich','phim-nhac-sach','thoi-trang-lam-dep','cac-thu-choi-khac'])) {
    header('Location: ../index.php?page=entertainment_create&error=category');
    exit;
}

// 1. Lưu bài viết
$stmt = $conn->prepare("INSERT INTO entertainment_posts (user_id, title, content, category) VALUES (?, ?, ?, ?)");
$stmt->execute([$user_id, $title, $content, $category]);
$post_id = $conn->lastInsertId();

// 2. Xử lý tags
if ($tags !== '') {
    $tagArr = array_map('trim', explode(',', $tags));
    foreach ($tagArr as $tag) {
        if ($tag === '') continue;
        // Thêm tag nếu chưa có
        $stmt = $conn->prepare("SELECT id FROM entertainment_tags WHERE name = ?");
        $stmt->execute([$tag]);
        $tag_id = $stmt->fetchColumn();
        if (!$tag_id) {
            $stmt = $conn->prepare("INSERT INTO entertainment_tags (name) VALUES (?)");
            $stmt->execute([$tag]);
            $tag_id = $conn->lastInsertId();
        }
        // Gán tag cho bài viết
        $stmt = $conn->prepare("INSERT IGNORE INTO entertainment_post_tags (post_id, tag_id) VALUES (?, ?)");
        $stmt->execute([$post_id, $tag_id]);
    }
}

// 3. Xử lý upload media
if (isset($_FILES['media']) && $_FILES['media']['error'] === UPLOAD_ERR_OK) {
    $fileTmp = $_FILES['media']['tmp_name'];
    $fileName = basename($_FILES['media']['name']);
    $fileType = mime_content_type($fileTmp);
    $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    $mediaType = (strpos($fileType, 'image') !== false) ? 'image' : ((strpos($fileType, 'video') !== false) ? 'video' : null);
    if ($mediaType) {
        $uploadDir = '../uploads/entertainment_media/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
        $newName = uniqid('media_') . '.' . $ext;
        $dest = $uploadDir . $newName;
        if (move_uploaded_file($fileTmp, $dest)) {
            $stmt = $conn->prepare("INSERT INTO entertainment_post_media (post_id, media_url, media_type) VALUES (?, ?, ?)");
            $stmt->execute([$post_id, 'uploads/entertainment_media/' . $newName, $mediaType]);
        }
    }
}

header('Location: ../index.php?page=entertainment_category&cat=' . $category);
exit; 