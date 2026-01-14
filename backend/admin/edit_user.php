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
    $role = $_POST['role'];
    $email = $_POST['email'];
    $full_name = $_POST['full_name'];
    
    // Validate role
    if (!in_array($role, ['user', 'moderator', 'admin'])) {
        echo json_encode(['success' => false, 'message' => 'Vai trò không hợp lệ']);
        exit();
    }
    
    try {
        $stmt = $conn->prepare("UPDATE users SET role = ?, email = ?, full_name = ? WHERE id = ?");
        $result = $stmt->execute([$role, $email, $full_name, $user_id]);
        
        if ($result) {
            echo json_encode(['success' => true, 'message' => 'Đã cập nhật thông tin người dùng']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Không thể cập nhật thông tin']);
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Lỗi: ' . $e->getMessage()]);
    }
} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Phương thức không được hỗ trợ']);
}
?> 