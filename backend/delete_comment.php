<?php
session_start();
require_once 'config/database.php';
require_once 'functions/auth.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Bạn cần đăng nhập để thực hiện thao tác này.']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $comment_id = (int)$_POST['comment_id'];
    $post_id = (int)($_POST['post_id'] ?? 0);
    $type = $_POST['type'] ?? ''; // 'posts' hoặc 'entertainment'
    
    if (!$comment_id) {
        echo json_encode(['success' => false, 'message' => 'Dữ liệu không hợp lệ.']);
        exit();
    }
    
    try {
        // Xử lý xóa bình luận từ admin panel
        if ($type === 'entertainment') {
            // Kiểm tra quyền xóa (admin hoặc chủ comment)
            $stmt = $conn->prepare("SELECT user_id FROM entertainment_comments WHERE id = ?");
            $stmt->execute([$comment_id]);
            $comment = $stmt->fetch();
            
            if (!$comment) {
                echo json_encode(['success' => false, 'message' => 'Bình luận không tồn tại.']);
                exit();
            }
            
            if (isAdmin() || $_SESSION['user_id'] === $comment['user_id']) {
                $stmt = $conn->prepare("DELETE FROM entertainment_comments WHERE id = ?");
                $stmt->execute([$comment_id]);
                
                echo json_encode(['success' => true, 'message' => 'Đã xóa bình luận thành công!']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Bạn không có quyền xóa bình luận này.']);
            }
        } else {
            // Xử lý xóa bình luận bài đánh giá
            if (!$post_id) {
                echo json_encode(['success' => false, 'message' => 'Dữ liệu không hợp lệ.']);
                exit();
            }
            
            // Kiểm tra quyền xóa (admin hoặc chủ comment)
            $stmt = $conn->prepare("SELECT user_id FROM comments WHERE id = ?");
            $stmt->execute([$comment_id]);
            $comment = $stmt->fetch();
            
            if (!$comment) {
                echo json_encode(['success' => false, 'message' => 'Bình luận không tồn tại.']);
                exit();
            }
            
            if (isAdmin() || $_SESSION['user_id'] === $comment['user_id']) {
                $stmt = $conn->prepare("DELETE FROM comments WHERE id = ?");
                $stmt->execute([$comment_id]);
                
                echo json_encode(['success' => true, 'message' => 'Đã xóa bình luận thành công!']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Bạn không có quyền xóa bình luận này.']);
            }
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Có lỗi xảy ra: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Phương thức không được hỗ trợ.']);
}
?> 