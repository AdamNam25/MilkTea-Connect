<?php
session_start();
require_once 'config/database.php';
require_once 'functions/auth.php';

if (!isLoggedIn()) {
    header('Location: ../index.php?page=login');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $post_id = (int)$_POST['post_id'];
    
    // Kiểm tra quyền xóa (admin hoặc chủ bài viết)
    $stmt = $conn->prepare("
        SELECT user_id 
        FROM posts 
        WHERE id = ?
    ");
    $stmt->execute([$post_id]);
    $post = $stmt->fetch();
    
    if ($post && (isAdmin() || $_SESSION['user_id'] === $post['user_id'])) {
        try {
            $conn->beginTransaction();
            
            // Xóa các bình luận
            $stmt = $conn->prepare("DELETE FROM comments WHERE post_id = ?");
            $stmt->execute([$post_id]);
            
            // Xóa các tags
            $stmt = $conn->prepare("DELETE FROM post_tags WHERE post_id = ?");
            $stmt->execute([$post_id]);
            
            // Xóa các hình ảnh
            $stmt = $conn->prepare("SELECT image_url FROM post_images WHERE post_id = ?");
            $stmt->execute([$post_id]);
            $images = $stmt->fetchAll();
            
            foreach ($images as $image) {
                if (file_exists('../' . $image['image_url'])) {
                    unlink('../' . $image['image_url']);
                }
            }
            
            $stmt = $conn->prepare("DELETE FROM post_images WHERE post_id = ?");
            $stmt->execute([$post_id]);
            
            // Xóa bài viết
            $stmt = $conn->prepare("DELETE FROM posts WHERE id = ?");
            $stmt->execute([$post_id]);
            
            $conn->commit();
            echo json_encode(['success' => true, 'message' => 'Đã xóa bài viết thành công!']);
            exit();
        } catch (Exception $e) {
            $conn->rollBack();
            echo json_encode(['success' => false, 'message' => 'Lỗi khi xóa bài viết!']);
            exit();
        }
    }
    echo json_encode(['success' => false, 'message' => 'Không có quyền xóa hoặc bài viết không tồn tại!']);
    exit();
} else {
    header('Location: ../index.php');
    exit();
} 