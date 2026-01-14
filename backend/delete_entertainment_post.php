<?php
session_start();
require_once __DIR__ . '/config/database.php';
header('Content-Type: application/json');
if (!isset($_SESSION['user_id']) || !isset($_POST['ent_post_id'])) {
    echo json_encode(['success' => false, 'message' => 'Thiếu thông tin xác thực']);
    exit;
}
$post_id = intval($_POST['ent_post_id']);
// Chỉ admin mới được xóa
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Không có quyền']);
    exit;
}
try {
    // Xóa các dữ liệu liên quan
    $conn->beginTransaction();
    $conn->prepare('DELETE FROM entertainment_post_likes WHERE post_id = ?')->execute([$post_id]);
    $conn->prepare('DELETE FROM entertainment_comments WHERE post_id = ?')->execute([$post_id]);
    $conn->prepare('DELETE FROM entertainment_post_tags WHERE post_id = ?')->execute([$post_id]);
    $conn->prepare('DELETE FROM entertainment_post_media WHERE post_id = ?')->execute([$post_id]);
    $conn->prepare('DELETE FROM entertainment_posts WHERE id = ?')->execute([$post_id]);
    $conn->commit();
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    $conn->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
} 