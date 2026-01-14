<?php
include_once __DIR__ . '/../components/header.php';
require_once __DIR__ . '/../../backend/config/database.php';

$post_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($post_id <= 0) {
    echo '<div class="container mt-4"><div class="alert alert-danger">Bài viết không tồn tại.</div></div>';
    include_once __DIR__ . '/../components/footer.php';
    exit;
}
// Lấy bài viết
$stmt = $conn->prepare('SELECT p.*, u.username FROM entertainment_posts p JOIN users u ON p.user_id = u.id WHERE p.id = ?');
$stmt->execute([$post_id]);
$post = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$post) {
    echo '<div class="container mt-4"><div class="alert alert-danger">Bài viết không tồn tại.</div></div>';
    include_once __DIR__ . '/../components/footer.php';
    exit;
}
// Lấy tags
$stmt2 = $conn->prepare('SELECT t.name FROM entertainment_tags t JOIN entertainment_post_tags pt ON t.id = pt.tag_id WHERE pt.post_id = ?');
$stmt2->execute([$post_id]);
$tags = $stmt2->fetchAll(PDO::FETCH_COLUMN);
// Lấy media
$stmt3 = $conn->prepare('SELECT * FROM entertainment_post_media WHERE post_id = ?');
$stmt3->execute([$post_id]);
$media = $stmt3->fetchAll(PDO::FETCH_ASSOC);
// Lấy like/dislike
$stmt4 = $conn->prepare('SELECT SUM(type="like") AS likes, SUM(type="dislike") AS dislikes FROM entertainment_post_likes WHERE post_id = ?');
$stmt4->execute([$post_id]);
$likeData = $stmt4->fetch(PDO::FETCH_ASSOC);
$likes = $likeData['likes'] ?? 0;
$dislikes = $likeData['dislikes'] ?? 0;
// Lấy bình luận
$stmt5 = $conn->prepare('SELECT c.*, u.username FROM entertainment_comments c JOIN users u ON c.user_id = u.id WHERE c.post_id = ? ORDER BY c.created_at ASC');
$stmt5->execute([$post_id]);
$comments = $stmt5->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="container mt-4">
    <a href="index.php?page=entertainment" class="btn btn-secondary mb-3">&larr; Quay lại</a>
    <div class="card mb-4">
        <div class="card-body">
            <h3 class="card-title"><?php echo htmlspecialchars($post['title']); ?></h3>
            <div class="mb-2">
                <small class="text-muted">Tác giả: <?php echo htmlspecialchars($post['username']); ?> | <?php echo $post['created_at']; ?></small>
            </div>
            <?php if ($tags): ?>
                <div class="mb-2">
                    <?php foreach ($tags as $tag): ?>
                        <span class="badge bg-info text-dark"><?php echo htmlspecialchars($tag); ?></span>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <?php foreach ($media as $m): ?>
                <?php if ($m['media_type'] === 'image'): ?>
                    <img src="<?php echo htmlspecialchars($m['media_url']); ?>" class="img-fluid rounded mb-2" alt="Ảnh bài viết">
                <?php elseif ($m['media_type'] === 'video'): ?>
                    <video src="<?php echo htmlspecialchars($m['media_url']); ?>" class="img-fluid rounded mb-2" controls></video>
                <?php endif; ?>
            <?php endforeach; ?>
            <div class="mt-3 mb-3">
                <?php echo nl2br(htmlspecialchars($post['content'])); ?>
            </div>
            <div class="d-flex align-items-center gap-3">
                <form action="backend/entertainment_like.php" method="POST" class="d-inline">
                    <input type="hidden" name="post_id" value="<?php echo $post_id; ?>">
                    <input type="hidden" name="type" value="like">
                    <button type="submit" class="btn btn-outline-success btn-sm">👍 Like (<?php echo $likes; ?>)</button>
                </form>
                <form action="backend/entertainment_like.php" method="POST" class="d-inline">
                    <input type="hidden" name="post_id" value="<?php echo $post_id; ?>">
                    <input type="hidden" name="type" value="dislike">
                    <button type="submit" class="btn btn-outline-danger btn-sm">👎 Dislike (<?php echo $dislikes; ?>)</button>
                </form>
            </div>
        </div>
    </div>
    <div class="card mb-4">
        <div class="card-body">
            <h5>Bình luận</h5>
            <?php if (isset($_SESSION['user_id'])): ?>
                <form action="backend/entertainment_comment.php" method="POST" class="mb-3">
                    <input type="hidden" name="post_id" value="<?php echo $post_id; ?>">
                    <div class="mb-2">
                        <textarea name="content" class="form-control" rows="3" placeholder="Nhập bình luận..." required></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm">Gửi bình luận</button>
                </form>
            <?php else: ?>
                <div class="alert alert-info">Vui lòng <a href="index.php?page=login">đăng nhập</a> để bình luận.</div>
            <?php endif; ?>
            <?php if ($comments): ?>
                <?php foreach ($comments as $c): ?>
                    <div class="mb-2 border-bottom pb-2" data-ent-comment-id="<?php echo $c['id']; ?>">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <strong><?php echo htmlspecialchars($c['username']); ?></strong>
                                <span class="text-muted small">(<?php echo $c['created_at']; ?>)</span>
                                <div><?php echo nl2br(htmlspecialchars($c['content'])); ?></div>
                            </div>
                            <?php if (isset($_SESSION['user_id']) && ($_SESSION['role'] === 'admin' || $_SESSION['user_id'] === $c['user_id'])): ?>
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="dropdown">
                                        <i class="fas fa-ellipsis-v"></i>
                                    </button>
                                    <ul class="dropdown-menu">
                                        <li>
                                            <button class="dropdown-item text-danger" 
                                                    onclick="deleteEntertainmentComment(<?php echo $c['id']; ?>, <?php echo $post_id; ?>)">
                                                <i class="fas fa-trash me-1"></i>
                                                Xóa bình luận
                                            </button>
                                        </li>
                                    </ul>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="text-muted">Chưa có bình luận nào.</div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
// Function xóa bình luận entertainment
function deleteEntertainmentComment(commentId, postId) {
    if (!confirm('Bạn có chắc muốn xóa bình luận này?')) {
        return;
    }
    
    const formData = new FormData();
    formData.append('comment_id', commentId);
    formData.append('post_id', postId);
    
    fetch('backend/delete_entertainment_comment.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Xóa phần tử bình luận khỏi DOM
            const commentElement = document.querySelector(`[data-ent-comment-id="${commentId}"]`);
            if (commentElement) {
                commentElement.remove();
            }
            
            // Hiển thị thông báo thành công
            showToast(data.message, 'success');
        } else {
            showToast(data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('Có lỗi xảy ra khi xóa bình luận', 'error');
    });
}

// Function hiển thị toast notification
function showToast(message, type = 'success') {
    const toast = document.createElement('div');
    toast.classList.add('toast', 'show', 'position-fixed');
    toast.style.cssText = 'top: 20px; right: 20px; z-index: 9999;';
    toast.setAttribute('role', 'alert');
    toast.setAttribute('aria-live', 'assertive');
    toast.setAttribute('aria-atomic', 'true');
    
    const bgClass = type === 'success' ? 'bg-success' : 'bg-danger';
    const textClass = type === 'success' ? 'text-white' : 'text-white';
    
    toast.innerHTML = `
        <div class="toast-header ${bgClass} ${textClass}">
            <strong class="me-auto">${type === 'success' ? 'Thành công' : 'Lỗi'}</strong>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast"></button>
        </div>
        <div class="toast-body ${bgClass} ${textClass}">${message}</div>
    `;
    
    document.body.appendChild(toast);
    
    // Tự động xóa toast sau 3 giây
    setTimeout(() => {
        if (toast.parentNode) {
            toast.remove();
        }
    }, 3000);
}
</script>

<?php include_once __DIR__ . '/../components/footer.php'; ?>
