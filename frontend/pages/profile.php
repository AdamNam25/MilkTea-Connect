<?php
requireLogin();

$user_id = $_SESSION['user_id'];

// Lấy thông tin người dùng
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Lấy các bài đánh giá của người dùng
$stmt = $conn->prepare("
    SELECT p.*, s.name as shop_name,
           COUNT(DISTINCT c.id) as comment_count,
           GROUP_CONCAT(DISTINCT t.name) as tags
    FROM posts p
    JOIN shops s ON p.shop_id = s.id
    LEFT JOIN comments c ON p.id = c.post_id
    LEFT JOIN post_tags pt ON p.id = pt.post_id
    LEFT JOIN tags t ON pt.tag_id = t.id
    WHERE p.user_id = ?
    GROUP BY p.id
    ORDER BY p.created_at DESC
");
$stmt->execute([$user_id]);
$posts = $stmt->fetchAll();

// Xử lý cập nhật thông tin
$success = $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    if (empty($full_name) || empty($email)) {
        $error = 'Vui lòng điền đầy đủ thông tin.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Email không hợp lệ.';
    } elseif ($email !== $user['email']) {
        // Kiểm tra email mới có bị trùng không
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $stmt->execute([$email, $user_id]);
        if ($stmt->fetch()) {
            $error = 'Email này đã được sử dụng.';
        }
    }
    
    // Nếu người dùng muốn đổi mật khẩu
    if (!empty($current_password)) {
        if (!password_verify($current_password, $user['password'])) {
            $error = 'Mật khẩu hiện tại không đúng.';
        } elseif (empty($new_password) || empty($confirm_password)) {
            $error = 'Vui lòng nhập đầy đủ mật khẩu mới và xác nhận mật khẩu.';
        } elseif ($new_password !== $confirm_password) {
            $error = 'Mật khẩu xác nhận không khớp.';
        } elseif (strlen($new_password) < 6) {
            $error = 'Mật khẩu mới phải có ít nhất 6 ký tự.';
        }
    }
    
    if (empty($error)) {
        try {
            $conn->beginTransaction();
            
            // Cập nhật thông tin cơ bản
            $stmt = $conn->prepare("UPDATE users SET full_name = ?, email = ? WHERE id = ?");
            $stmt->execute([$full_name, $email, $user_id]);
            
            // Cập nhật mật khẩu nếu có
            if (!empty($new_password)) {
                $hashedPassword = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmt->execute([$hashedPassword, $user_id]);
            }
            
            $conn->commit();
            $success = 'Cập nhật thông tin thành công.';
            
            // Cập nhật lại thông tin người dùng
            $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch();
        } catch (Exception $e) {
            $conn->rollBack();
            $error = 'Có lỗi xảy ra, vui lòng thử lại.';
        }
    }
}
?>

<div class="container">
    <div class="row">
        <div class="col-md-4">
            <div class="card mb-4">
                <div class="card-body">
                    <h5 class="card-title">Thông tin cá nhân</h5>
                    
                    <?php if ($success): ?>
                        <div class="alert alert-success"><?php echo $success; ?></div>
                    <?php endif; ?>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>
                    
                    <form method="POST" action="">
                        <div class="mb-3">
                            <label for="username" class="form-label">Tên đăng nhập</label>
                            <input type="text" class="form-control" id="username" 
                                   value="<?php echo htmlspecialchars($user['username']); ?>" readonly>
                        </div>
                        
                        <div class="mb-3">
                            <label for="full_name" class="form-label">Họ và tên</label>
                            <input type="text" class="form-control" id="full_name" name="full_name"
                                   value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="email" name="email"
                                   value="<?php echo htmlspecialchars($user['email']); ?>" required>
                        </div>
                        
                        <hr>
                        
                        <h6>Đổi mật khẩu</h6>
                        
                        <div class="mb-3">
                            <label for="current_password" class="form-label">Mật khẩu hiện tại</label>
                            <input type="password" class="form-control" id="current_password" name="current_password">
                        </div>
                        
                        <div class="mb-3">
                            <label for="new_password" class="form-label">Mật khẩu mới</label>
                            <input type="password" class="form-control" id="new_password" name="new_password">
                            <div class="form-text">Để trống nếu không muốn đổi mật khẩu.</div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="confirm_password" class="form-label">Xác nhận mật khẩu mới</label>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password">
                        </div>
                        
                        <button type="submit" class="btn btn-primary">Cập nhật</button>
                    </form>
                </div>
            </div>
        </div>
        
        <div class="col-md-8">
            <h2 class="mb-4">Bài đánh giá của tôi</h2>
            
            <?php if (empty($posts)): ?>
                <div class="alert alert-info">
                    Bạn chưa có bài đánh giá nào.
                    <a href="index.php?page=posts&action=create">Viết đánh giá ngay!</a>
                </div>
            <?php else: ?>
                <?php foreach ($posts as $post): ?>
                    <div class="card mb-3">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <h5 class="card-title mb-1">
                                        <a href="index.php?page=posts&id=<?php echo $post['id']; ?>" 
                                           class="text-decoration-none">
                                            <?php echo htmlspecialchars($post['title']); ?>
                                        </a>
                                    </h5>
                                    <h6 class="card-subtitle mb-2 text-muted">
                                        <i class="fas fa-store me-1"></i>
                                        <?php echo htmlspecialchars($post['shop_name']); ?>
                                    </h6>
                                </div>
                                <div class="dropdown">
                                    <button class="btn btn-link text-dark" type="button" data-bs-toggle="dropdown">
                                        <i class="fas fa-ellipsis-v"></i>
                                    </button>
                                    <ul class="dropdown-menu">
                                        <li>
                                            <a class="dropdown-item" href="index.php?page=posts&action=edit&id=<?php echo $post['id']; ?>">
                                                <i class="fas fa-edit me-1"></i>
                                                Chỉnh sửa
                                            </a>
                                        </li>
                                        <li>
                                            <form method="POST" action="backend/delete_post.php" class="d-inline">
                                                <input type="hidden" name="post_id" value="<?php echo $post['id']; ?>">
                                                <button type="submit" class="dropdown-item text-danger"
                                                        onclick="return confirm('Bạn có chắc muốn xóa bài đánh giá này?')">
                                                    <i class="fas fa-trash me-1"></i>
                                                    Xóa
                                                </button>
                                            </form>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                            
                            <div class="mb-2">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star <?php echo $i <= $post['rating'] ? 'text-warning' : 'text-muted'; ?>"></i>
                                <?php endfor; ?>
                            </div>
                            
                            <p class="card-text">
                                <?php echo substr(htmlspecialchars($post['content']), 0, 150) . '...'; ?>
                            </p>
                            
                            <?php if ($post['tags']): ?>
                                <div class="mb-2">
                                    <?php foreach (explode(',', $post['tags']) as $tag): ?>
                                        <span class="badge bg-secondary me-1"><?php echo htmlspecialchars($tag); ?></span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                            
                            <div class="d-flex justify-content-between align-items-center">
                                <small class="text-muted">
                                    <?php echo date('d/m/Y', strtotime($post['created_at'])); ?>
                                    &bull;
                                    <i class="fas fa-comments me-1"></i>
                                    <?php echo $post['comment_count']; ?> bình luận
                                </small>
                                <a href="index.php?page=posts&id=<?php echo $post['id']; ?>" 
                                   class="btn btn-sm btn-primary">
                                    Xem chi tiết
                                </a>
                            </div>
                            <div class="mb-2" id="like-dislike-section-<?php echo $post['id']; ?>">
                                <button class="btn btn-outline-success btn-sm me-2 like-btn" data-id="<?php echo $post['id']; ?>" data-type="like">
                                    <i class="fas fa-thumbs-up"></i> <span class="like-count">0</span>
                                </button>
                                <button class="btn btn-outline-danger btn-sm dislike-btn" data-id="<?php echo $post['id']; ?>" data-type="dislike">
                                    <i class="fas fa-thumbs-down"></i> <span class="dislike-count">0</span>
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function() {
    function updateLikeDislike(postId) {
        fetch('backend/functions/post_like.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'post_id=' + postId + '&type=fetch'
        })
        .then(res => res.json())
        .then(data => {
            if (data.success !== false) {
                document.querySelector(`#like-dislike-section-${postId} .like-count`).textContent = data.likes;
                document.querySelector(`#like-dislike-section-${postId} .dislike-count`).textContent = data.dislikes;
            }
        });
    }
    document.querySelectorAll('.like-btn, .dislike-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const postId = this.getAttribute('data-id');
            const type = this.getAttribute('data-type');
            fetch('backend/functions/post_like.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'post_id=' + postId + '&type=' + type
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    document.querySelector(`#like-dislike-section-${postId} .like-count`).textContent = data.likes;
                    document.querySelector(`#like-dislike-section-${postId} .dislike-count`).textContent = data.dislikes;
                } else {
                    alert(data.message);
                }
            });
        });
    });
    document.querySelectorAll('.like-btn').forEach(btn => {
        updateLikeDislike(btn.getAttribute('data-id'));
    });
});
</script> 