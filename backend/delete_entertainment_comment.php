<?php
session_start();
require_once __DIR__ . '/config/database.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Bạn cần đăng nhập để thực hiện thao tác này.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $comment_id = intval($_POST['comment_id'] ?? 0);
    $post_id = intval($_POST['post_id'] ?? 0);
    
    if (!$comment_id || !$post_id) {
        echo json_encode(['success' => false, 'message' => 'Dữ liệu không hợp lệ.']);
        exit;
    }
    
    try {
        // Kiểm tra quyền xóa (admin hoặc chủ comment)
        $stmt = $conn->prepare('SELECT user_id FROM entertainment_comments WHERE id = ?');
        $stmt->execute([$comment_id]);
        $comment = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$comment) {
            echo json_encode(['success' => false, 'message' => 'Bình luận không tồn tại.']);
            exit;
        }
        
        // Chỉ admin hoặc chủ comment mới được xóa
        if ($_SESSION['role'] === 'admin' || $_SESSION['user_id'] === $comment['user_id']) {
            $stmt = $conn->prepare('DELETE FROM entertainment_comments WHERE id = ?');
            $stmt->execute([$comment_id]);
            
            echo json_encode(['success' => true, 'message' => 'Đã xóa bình luận thành công!']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Bạn không có quyền xóa bình luận này.']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Có lỗi xảy ra: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Phương thức không được hỗ trợ.']);
}
?> 