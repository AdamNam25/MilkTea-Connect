<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/auth.php';

header('Content-Type: application/json');
session_start();

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Bạn cần đăng nhập để thực hiện thao tác này.']);
    exit();
}

$user_id = $_SESSION['user_id'];
$post_id = isset($_POST['post_id']) ? (int)$_POST['post_id'] : 0;
$type = isset($_POST['type']) && in_array($_POST['type'], ['like', 'dislike', 'fetch']) ? $_POST['type'] : '';

if (!$post_id || !$type) {
    echo json_encode(['success' => false, 'message' => 'Dữ liệu không hợp lệ.']);
    exit();
}

if ($type === 'fetch') {
    $stmt = $conn->prepare('SELECT type, COUNT(*) as count FROM post_likes WHERE post_id = ? GROUP BY type');
    $stmt->execute([$post_id]);
    $result = ['like' => 0, 'dislike' => 0];
    while ($row = $stmt->fetch()) {
        $result[$row['type']] = (int)$row['count'];
    }
    echo json_encode(['success' => true, 'likes' => $result['like'], 'dislikes' => $result['dislike']]);
    exit();
}

// Kiểm tra đã từng like/dislike chưa
$stmt = $conn->prepare('SELECT * FROM post_likes WHERE post_id = ? AND user_id = ?');
$stmt->execute([$post_id, $user_id]);
$like = $stmt->fetch();

if ($like) {
    if ($like['type'] === $type) {
        // Nếu đã like/dislike kiểu này thì xóa (bỏ like/dislike)
        $stmt = $conn->prepare('DELETE FROM post_likes WHERE id = ?');
        $stmt->execute([$like['id']]);
    } else {
        // Nếu khác kiểu thì cập nhật
        $stmt = $conn->prepare('UPDATE post_likes SET type = ? WHERE id = ?');
        $stmt->execute([$type, $like['id']]);
    }
} else {
    // Thêm mới
    $stmt = $conn->prepare('INSERT INTO post_likes (post_id, user_id, type) VALUES (?, ?, ?)');
    $stmt->execute([$post_id, $user_id, $type]);
}

// Đếm lại số like/dislike
$stmt = $conn->prepare('SELECT type, COUNT(*) as count FROM post_likes WHERE post_id = ? GROUP BY type');
$stmt->execute([$post_id]);
$result = ['like' => 0, 'dislike' => 0];
while ($row = $stmt->fetch()) {
    $result[$row['type']] = (int)$row['count'];
}

echo json_encode(['success' => true, 'likes' => $result['like'], 'dislikes' => $result['dislike']]); 