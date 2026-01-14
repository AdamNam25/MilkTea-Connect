<?php
session_start();
require_once __DIR__ . '/config/database.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php?page=login');
    exit;
}
$user_id = $_SESSION['user_id'];
$post_id = intval($_POST['post_id'] ?? 0);
$type = ($_POST['type'] === 'dislike') ? 'dislike' : 'like';
if ($post_id > 0) {
    // Kiểm tra đã like/dislike chưa
    $stmt = $conn->prepare('SELECT id FROM entertainment_post_likes WHERE post_id = ? AND user_id = ?');
    $stmt->execute([$post_id, $user_id]);
    $like_id = $stmt->fetchColumn();
    if ($like_id) {
        $stmt = $conn->prepare('UPDATE entertainment_post_likes SET type = ? WHERE id = ?');
        $stmt->execute([$type, $like_id]);
    } else {
        $stmt = $conn->prepare('INSERT INTO entertainment_post_likes (post_id, user_id, type) VALUES (?, ?, ?)');
        $stmt->execute([$post_id, $user_id, $type]);
    }
}
header('Location: ../index.php?page=entertainment_post&id=' . $post_id);
exit; 