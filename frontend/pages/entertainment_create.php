<?php
include_once __DIR__ . '/../components/header.php';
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
?>
<div class="container mt-4">
    <h2 class="mb-4">Tạo bài viết mới - Khu vui chơi giải trí</h2>
    <form action="backend/entertainment_create.php" method="POST" enctype="multipart/form-data">
        <?php if ($cat && isset($categories[$cat])): ?>
            <input type="hidden" name="category" value="<?php echo htmlspecialchars($cat); ?>">
            <div class="mb-3">
                <label class="form-label">Chuyên mục</label>
                <input type="text" class="form-control" value="<?php echo htmlspecialchars($categories[$cat]); ?>" disabled>
            </div>
        <?php else: ?>
            <div class="mb-3">
                <label for="category" class="form-label">Chuyên mục</label>
                <select class="form-select" id="category" name="category" required>
                    <option value="">-- Chọn chuyên mục --</option>
                    <?php foreach ($categories as $slug => $name): ?>
                        <option value="<?php echo htmlspecialchars($slug); ?>"><?php echo htmlspecialchars($name); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php endif; ?>
        <div class="mb-3">
            <label for="title" class="form-label">Tiêu đề</label>
            <input type="text" class="form-control" id="title" name="title" required>
        </div>
        <div class="mb-3">
            <label for="tags" class="form-label">Topic tags (phân cách bằng dấu phẩy)</label>
            <input type="text" class="form-control" id="tags" name="tags" placeholder="ví dụ: phim, nhạc, thể thao" required>
        </div>
        <div class="mb-3">
            <label for="content" class="form-label">Nội dung</label>
            <textarea class="form-control" id="content" name="content" rows="6" required></textarea>
        </div>
        <div class="mb-3">
            <label for="media" class="form-label">Upload ảnh hoặc video</label>
            <input class="form-control" type="file" id="media" name="media" accept="image/*,video/*">
        </div>
        <button type="submit" class="btn btn-success">Đăng bài</button>
        <a href="index.php?page=entertainment" class="btn btn-secondary ms-2">Hủy</a>
    </form>
</div>
