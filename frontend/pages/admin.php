<?php
if (!isAdmin()) {
    header('Location: index.php');
    exit();
}
?>

<!-- Modal Sửa người dùng -->
<div class="modal fade" id="editUserModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Sửa thông tin người dùng</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="editUserForm">
                    <input type="hidden" id="editUserId" name="user_id">
                    <div class="mb-3">
                        <label class="form-label">Username</label>
                        <input type="text" class="form-control" id="editUsername" disabled>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" class="form-control" id="editEmail" name="email" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Họ tên</label>
                        <input type="text" class="form-control" id="editFullName" name="full_name" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Vai trò</label>
                        <select class="form-select" id="editRole" name="role" required>
                            <option value="user">User</option>
                            <option value="moderator">Moderator</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
                <button type="button" class="btn btn-primary" onclick="updateUser()">Lưu thay đổi</button>
            </div>
        </div>
    </div>
</div>

<div class="container py-4">
    <h1 class="mb-4">Trang Quản trị</h1>
    
    <div class="row">
        <!-- Thống kê -->
        <div class="col-md-3 mb-4">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">Tổng số bài viết</h5>
                    <?php
                    $stmt = $conn->query("SELECT COUNT(*) as total FROM posts");
                    $result = $stmt->fetch();
                    ?>
                    <p class="card-text h2"><?php echo $result['total']; ?></p>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 mb-4">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">Tổng số người dùng</h5>
                    <?php
                    $stmt = $conn->query("SELECT COUNT(*) as total FROM users");
                    $result = $stmt->fetch();
                    ?>
                    <p class="card-text h2"><?php echo $result['total']; ?></p>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 mb-4">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">Tổng số quán</h5>
                    <?php
                    $stmt = $conn->query("SELECT COUNT(*) as total FROM shops");
                    $result = $stmt->fetch();
                    ?>
                    <p class="card-text h2"><?php echo $result['total']; ?></p>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 mb-4">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">Tổng số bình luận</h5>
                    <?php
                    $stmt = $conn->query("SELECT COUNT(*) as total FROM comments");
                    $result = $stmt->fetch();
                    ?>
                    <p class="card-text h2"><?php echo $result['total']; ?></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Quản lý người dùng -->
    <div class="card mb-4">
        <div class="card-header">
            <h3>Quản lý người dùng</h3>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Họ tên</th>
                            <th>Vai trò</th>
                            <th>Ngày tạo</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $stmt = $conn->query("SELECT * FROM users ORDER BY created_at DESC");
                        while ($user = $stmt->fetch()) {
                        ?>
                        <tr>
                            <td><?php echo $user['id']; ?></td>
                            <td><?php echo htmlspecialchars($user['username']); ?></td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                            <td><?php echo htmlspecialchars($user['role']); ?></td>
                            <td><?php echo date('d/m/Y', strtotime($user['created_at'])); ?></td>
                            <td>
                                <button class="btn btn-sm btn-warning" onclick="editUser(<?php 
                                    echo htmlspecialchars(json_encode([
                                        'id' => $user['id'],
                                        'username' => $user['username'],
                                        'email' => $user['email'],
                                        'full_name' => $user['full_name'],
                                        'role' => $user['role']
                                    ])); 
                                ?>)">Sửa</button>
                                <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                <button class="btn btn-sm btn-danger" onclick="deleteUser(<?php echo $user['id']; ?>)">Xóa</button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Quản lý bài viết -->
    <div class="card mb-4">
        <div class="card-header">
            <h3>Quản lý bài viết</h3>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Tiêu đề</th>
                            <th>Tác giả</th>
                            <th>Quán</th>
                            <th>Ngày đăng</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $stmt = $conn->query("
                            SELECT p.*, u.username, s.name as shop_name 
                            FROM posts p 
                            JOIN users u ON p.user_id = u.id 
                            JOIN shops s ON p.shop_id = s.id 
                            ORDER BY p.created_at DESC
                        ");
                        while ($post = $stmt->fetch()) {
                        ?>
                        <tr>
                            <td><?php echo $post['id']; ?></td>
                            <td><?php echo htmlspecialchars($post['title']); ?></td>
                            <td><?php echo htmlspecialchars($post['username']); ?></td>
                            <td><?php echo htmlspecialchars($post['shop_name']); ?></td>
                            <td><?php echo date('d/m/Y', strtotime($post['created_at'])); ?></td>
                            <td>
                                <a href="index.php?page=posts&action=edit&id=<?php echo $post['id']; ?>" class="btn btn-sm btn-warning">Sửa</a>
                                <button class="btn btn-sm btn-danger" onclick="deletePost(<?php echo $post['id']; ?>)">Xóa</button>
                            </td>
                        </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Quản lý bài viết giải trí -->
    <div class="card mb-4">
        <div class="card-header">
            <h3>Quản lý bài viết giải trí</h3>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Tiêu đề</th>
                            <th>Tác giả</th>
                            <th>Chuyên mục</th>
                            <th>Ngày đăng</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $catNames = [
                            'chuyen-tro-linh-tinh' => 'Chuyện trò linh tinh',
                            'diem-bao' => 'Điểm báo',
                            '4-banh' => '4 bánh',
                            '2-banh' => '2 bánh',
                            'the-duc-the-thao' => 'Thể dục thể thao',
                            'am-thuc-du-lich' => 'Ẩm thực & du lịch',
                            'phim-nhac-sach' => 'Phim/ Nhạc/ Sách',
                            'thoi-trang-lam-dep' => 'Thời trang & Làm đẹp',
                            'cac-thu-choi-khac' => 'Các thú chơi khác',
                        ];
                        $stmt = $conn->query("SELECT p.*, u.username FROM entertainment_posts p JOIN users u ON p.user_id = u.id ORDER BY p.created_at DESC");
                        while ($post = $stmt->fetch()) {
                        ?>
                        <tr>
                            <td><?php echo $post['id']; ?></td>
                            <td><?php echo htmlspecialchars($post['title']); ?></td>
                            <td><?php echo htmlspecialchars($post['username']); ?></td>
                            <td><?php echo htmlspecialchars($catNames[$post['category']] ?? $post['category']); ?></td>
                            <td><?php echo date('d/m/Y', strtotime($post['created_at'])); ?></td>
                            <td>
                                <a href="index.php?page=entertainment_post&id=<?php echo $post['id']; ?>" class="btn btn-sm btn-info">Xem</a>
                                <button class="btn btn-sm btn-danger" onclick="deleteEntertainmentPost(<?php echo $post['id']; ?>)">Xóa</button>
                            </td>
                        </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Quản lý bình luận -->
    <div class="card mb-4">
        <div class="card-header">
            <h3>Quản lý bình luận</h3>
        </div>
        <div class="card-body">
            <ul class="nav nav-tabs" id="commentTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="posts-comments-tab" data-bs-toggle="tab" data-bs-target="#posts-comments" type="button" role="tab">
                        Bình luận bài đánh giá
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="entertainment-comments-tab" data-bs-toggle="tab" data-bs-target="#entertainment-comments" type="button" role="tab">
                        Bình luận giải trí
                    </button>
                </li>
            </ul>
            
            <div class="tab-content" id="commentTabsContent">
                <!-- Bình luận bài đánh giá -->
                <div class="tab-pane fade show active" id="posts-comments" role="tabpanel">
                    <div class="table-responsive mt-3">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nội dung</th>
                                    <th>Người bình luận</th>
                                    <th>Bài viết</th>
                                    <th>Ngày bình luận</th>
                                    <th>Thao tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $stmt = $conn->query("
                                    SELECT c.*, u.username, p.title as post_title 
                                    FROM comments c 
                                    JOIN users u ON c.user_id = u.id 
                                    JOIN posts p ON c.post_id = p.id 
                                    ORDER BY c.created_at DESC
                                ");
                                while ($comment = $stmt->fetch()) {
                                ?>
                                <tr>
                                    <td><?php echo $comment['id']; ?></td>
                                    <td><?php echo htmlspecialchars(substr($comment['content'], 0, 50)) . '...'; ?></td>
                                    <td><?php echo htmlspecialchars($comment['username']); ?></td>
                                    <td><?php echo htmlspecialchars($comment['post_title']); ?></td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($comment['created_at'])); ?></td>
                                    <td>
                                        <button class="btn btn-sm btn-danger" onclick="deleteComment(<?php echo $comment['id']; ?>, 'posts')">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <!-- Bình luận giải trí -->
                <div class="tab-pane fade" id="entertainment-comments" role="tabpanel">
                    <div class="table-responsive mt-3">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nội dung</th>
                                    <th>Người bình luận</th>
                                    <th>Bài viết</th>
                                    <th>Ngày bình luận</th>
                                    <th>Thao tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $stmt = $conn->query("
                                    SELECT c.*, u.username, p.title as post_title 
                                    FROM entertainment_comments c 
                                    JOIN users u ON c.user_id = u.id 
                                    JOIN entertainment_posts p ON c.post_id = p.id 
                                    ORDER BY c.created_at DESC
                                ");
                                while ($comment = $stmt->fetch()) {
                                ?>
                                <tr>
                                    <td><?php echo $comment['id']; ?></td>
                                    <td><?php echo htmlspecialchars(substr($comment['content'], 0, 50)) . '...'; ?></td>
                                    <td><?php echo htmlspecialchars($comment['username']); ?></td>
                                    <td><?php echo htmlspecialchars($comment['post_title']); ?></td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($comment['created_at'])); ?></td>
                                    <td>
                                        <button class="btn btn-sm btn-danger" onclick="deleteComment(<?php echo $comment['id']; ?>, 'entertainment')">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quản lý quán chờ duyệt -->
    <div class="card mb-4">
        <div class="card-header">
            <h3>Quán chờ duyệt</h3>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Tên quán</th>
                            <th>Địa chỉ</th>
                            <th>Số điện thoại</th>
                            <th>Giờ mở cửa</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $stmt = $conn->query("SELECT * FROM shops WHERE status = 'pending' ORDER BY created_at DESC");
                        while ($shop = $stmt->fetch()) {
                        ?>
                        <tr>
                            <td><?php echo $shop['id']; ?></td>
                            <td><?php echo htmlspecialchars($shop['name']); ?></td>
                            <td><?php echo htmlspecialchars($shop['address']); ?></td>
                            <td><?php echo htmlspecialchars($shop['phone']); ?></td>
                            <td><?php echo htmlspecialchars($shop['opening_hours']); ?></td>
                            <td>
                                <form method="POST" action="" class="d-inline">
                                    <input type="hidden" name="shop_id" value="<?php echo $shop['id']; ?>">
                                    <button type="submit" name="approve_shop" class="btn btn-sm btn-success">Duyệt</button>
                                </form>
                                <form method="POST" action="" class="d-inline ms-1">
                                    <input type="hidden" name="shop_id" value="<?php echo $shop['id']; ?>">
                                    <button type="submit" name="reject_shop" class="btn btn-sm btn-danger">Từ chối</button>
                                </form>
                            </td>
                        </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
function editUser(user) {
    document.getElementById('editUserId').value = user.id;
    document.getElementById('editUsername').value = user.username;
    document.getElementById('editEmail').value = user.email;
    document.getElementById('editFullName').value = user.full_name;
    document.getElementById('editRole').value = user.role;
    
    new bootstrap.Modal(document.getElementById('editUserModal')).show();
}

function updateUser() {
    const form = document.getElementById('editUserForm');
    const formData = new FormData(form);
    
    fetch('backend/admin/edit_user.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Cập nhật thành công!');
            location.reload();
        } else {
            alert('Lỗi: ' + data.message);
        }
    })
    .catch(error => {
        alert('Đã xảy ra lỗi: ' + error);
    });
}

function deleteUser(userId) {
    if (!confirm('Bạn có chắc chắn muốn xóa người dùng này?')) {
        return;
    }
    
    const formData = new FormData();
    formData.append('user_id', userId);
    
    fetch('backend/admin/delete_user.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Xóa thành công!');
            location.reload();
        } else {
            alert('Lỗi: ' + data.message);
        }
    })
    .catch(error => {
        alert('Đã xảy ra lỗi: ' + error);
    });
}

function deletePost(postId) {
    if (!confirm('Bạn có chắc chắn muốn xóa bài viết này?')) {
        return;
    }
    
    const formData = new FormData();
    formData.append('post_id', postId);
    
    fetch('backend/delete_post.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Đã xóa bài viết thành công!');
            location.reload();
        } else {
            alert('Lỗi: ' + data.message);
        }
    })
    .catch(error => {
        alert('Đã xảy ra lỗi: ' + error);
    });
}

function deleteEntertainmentPost(postId) {
    if (!confirm('Bạn có chắc chắn muốn xóa bài viết giải trí này?')) return;
    const formData = new FormData();
    formData.append('ent_post_id', postId);
    fetch('backend/delete_entertainment_post.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Đã xóa bài viết giải trí thành công!');
            location.reload();
        } else {
            alert('Lỗi: ' + data.message);
        }
    })
    .catch(error => {
        alert('Đã xảy ra lỗi: ' + error);
    });
}

function deleteComment(commentId, type) {
    if (!confirm('Bạn có chắc chắn muốn xóa bình luận này?')) {
        return;
    }
    
    const formData = new FormData();
    formData.append('comment_id', commentId);
    formData.append('type', type);
    
    fetch('backend/delete_comment.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Đã xóa bình luận thành công!');
            location.reload();
        } else {
            alert('Lỗi: ' + data.message);
        }
    })
    .catch(error => {
        alert('Đã xảy ra lỗi: ' + error);
    });
}
</script>

<?php
// Xử lý duyệt hoặc từ chối quán
if (isset($_POST['approve_shop']) && isset($_POST['shop_id'])) {
    $shop_id = (int)$_POST['shop_id'];
    $stmt = $conn->prepare("UPDATE shops SET status = 'approved' WHERE id = ?");
    $stmt->execute([$shop_id]);
    echo '<div class="alert alert-success">Đã duyệt quán thành công!</div>';
}
if (isset($_POST['reject_shop']) && isset($_POST['shop_id'])) {
    $shop_id = (int)$_POST['shop_id'];
    $stmt = $conn->prepare("UPDATE shops SET status = 'rejected' WHERE id = ?");
    $stmt->execute([$shop_id]);
    echo '<div class="alert alert-warning">Đã từ chối quán!</div>';
}
?> 