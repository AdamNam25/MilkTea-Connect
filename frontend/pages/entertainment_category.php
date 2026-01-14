<?php
include_once __DIR__ . '/../components/header.php';
require_once __DIR__ . '/../../backend/config/database.php';

$categories = [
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
$cat = $_GET['cat'] ?? '';
if (!isset($categories[$cat])) {
    echo '<div class="container mt-4"><div class="alert alert-danger">Chuyên mục không tồn tại.</div></div>';
    include_once __DIR__ . '/../components/footer.php';
    exit;
}
// Lấy bài viết theo category
$stmt = $conn->prepare('SELECT p.*, u.username FROM entertainment_posts p JOIN users u ON p.user_id = u.id WHERE p.category = ? ORDER BY p.created_at DESC');
$stmt->execute([$cat]);
$posts = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="mb-0"><?php echo htmlspecialchars($categories[$cat]); ?></h2>
        <a href="index.php?page=entertainment_create&cat=<?php echo $cat; ?>" class="btn btn-primary">Tạo bài viết mới</a>
    </div>
    <?php if ($posts): ?>
        <div class="row g-3">
            <?php foreach ($posts as $post): ?>
                <div class="col-12 col-md-6 col-lg-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <h5 class="card-title"><?php echo htmlspecialchars($post['title']); ?></h5>
                            <p class="card-text text-truncate" style="max-height: 3.6em; overflow: hidden;">
                                <?php echo nl2br(htmlspecialchars($post['content'])); ?>
                            </p>
                            <div class="mb-2">
                                <small class="text-muted">Tác giả: <?php echo htmlspecialchars($post['username']); ?> | <?php echo $post['created_at']; ?></small>
                            </div>
                            <?php
                            // Lấy tags
                            $stmt2 = $conn->prepare('SELECT t.name FROM entertainment_tags t JOIN entertainment_post_tags pt ON t.id = pt.tag_id WHERE pt.post_id = ?');
                            $stmt2->execute([$post['id']]);
                            $tags = $stmt2->fetchAll(PDO::FETCH_COLUMN);
                            if ($tags): ?>
                                <div class="mb-2">
                                    <?php foreach ($tags as $tag): ?>
                                        <span class="badge bg-info text-dark"><?php echo htmlspecialchars($tag); ?></span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                            <?php
                            // Lấy media
                            $stmt3 = $conn->prepare('SELECT * FROM entertainment_post_media WHERE post_id = ? LIMIT 1');
                            $stmt3->execute([$post['id']]);
                            $media = $stmt3->fetch(PDO::FETCH_ASSOC);
                            if ($media):
                                if ($media['media_type'] === 'image'): ?>
                                    <img src="<?php echo htmlspecialchars($media['media_url']); ?>" class="img-fluid rounded mb-2" alt="Ảnh bài viết">
                                <?php elseif ($media['media_type'] === 'video'): ?>
                                    <video src="<?php echo htmlspecialchars($media['media_url']); ?>" class="img-fluid rounded mb-2" controls></video>
                                <?php endif;
                            endif; ?>
                            <a href="index.php?page=entertainment_post&id=<?php echo $post['id']; ?>" class="btn btn-outline-primary btn-sm mt-2">Xem chi tiết</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="alert alert-info">Chưa có bài viết nào trong chuyên mục này.</div>
    <?php endif; ?>
</div>
