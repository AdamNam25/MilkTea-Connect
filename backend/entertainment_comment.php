<?php
session_start();
require_once __DIR__ . '/config/database.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php?page=login');
    exit;
}
$user_id = $_SESSION['user_id'];
$post_id = intval($_POST['post_id'] ?? 0);
$content = trim($_POST['content'] ?? '');
if ($post_id > 0 && $content !== '') {
    $stmt = $conn->prepare('INSERT INTO entertainment_comments (post_id, user_id, content) VALUES (?, ?, ?)');
    $stmt->execute([$post_id, $user_id, $content]);
}
header('Location: ../index.php?page=entertainment_post&id=' . $post_id);
exit; 