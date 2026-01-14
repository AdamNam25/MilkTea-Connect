<?php
session_start();
require_once '../config/database.php';
require_once '../functions/auth.php';

// Kiểm tra quyền admin
if (!isAdmin()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Không có quyền truy cập']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = (int)$_POST['user_id'];
    
    // Không cho phép xóa chính mình
    if ($user_id === (int)$_SESSION['user_id']) {
        echo json_encode(['success' => false, 'message' => 'Không thể xóa tài khoản của chính mình']);
        exit();
    }
    
    try {
        $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $result = $stmt->execute([$user_id]);
        
        if ($result) {
            echo json_encode(['success' => true, 'message' => 'Đã xóa người dùng thành công']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Không thể xóa người dùng']);
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Lỗi: ' . $e->getMessage()]);
    }
} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Phương thức không được hỗ trợ']);
}
?> 