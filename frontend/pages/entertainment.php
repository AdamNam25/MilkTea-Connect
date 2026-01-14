<?php
// Trang Khu vui chơi giải trí
include_once __DIR__ . '/../components/header.php';
require_once __DIR__ . '/../../backend/config/database.php';

$categories = [
    'chuyen-tro-linh-tinh' => [
        'name' => 'Chuyện trò linh tinh',
        'desc' => 'Nơi tám chuyện, giao lưu, chia sẻ mọi điều trong cuộc sống.'
    ],
    'diem-bao' => [
        'name' => 'Điểm báo',
        'desc' => 'Cập nhật tin tức, sự kiện nóng hổi mỗi ngày.'
    ],
    '4-banh' => [
        'name' => '4 bánh',
        'desc' => 'Chia sẻ, thảo luận về ô tô, xe hơi và các phương tiện 4 bánh.'
    ],
    '2-banh' => [
        'name' => '2 bánh',
        'desc' => 'Nơi dành cho các tín đồ xe máy, xe đạp và phương tiện 2 bánh.'
    ],
    'the-duc-the-thao' => [
        'name' => 'Thể dục thể thao',
        'desc' => 'Thảo luận, chia sẻ kinh nghiệm về thể thao, rèn luyện sức khỏe.'
    ],
    'am-thuc-du-lich' => [
        'name' => 'Ẩm thực & du lịch',
        'desc' => 'Khám phá ẩm thực, địa điểm du lịch hấp dẫn trong và ngoài nước.'
    ],
    'phim-nhac-sach' => [
        'name' => 'Phim/ Nhạc/ Sách',
        'desc' => 'Bình luận, review phim, nhạc, sách hay và hấp dẫn.'
    ],
    'thoi-trang-lam-dep' => [
        'name' => 'Thời trang & Làm đẹp',
        'desc' => 'Chia sẻ bí quyết làm đẹp, xu hướng thời trang mới nhất.'
    ],
    'cac-thu-choi-khac' => [
        'name' => 'Các thú chơi khác',
        'desc' => 'Nơi hội tụ các sở thích, thú vui độc đáo khác.'
    ],
];
?>
<div class="container mt-4">
    <h2 class="mb-4">Khu vui chơi giải trí</h2>
    <div class="row row-cols-1 row-cols-md-3 g-4 mb-4">
        <?php foreach ($categories as $cat_slug => $cat): ?>
            <div class="col">
                <a href="index.php?page=entertainment_category&cat=<?php echo $cat_slug; ?>" class="text-decoration-none">
                    <div class="card h-100">
                        <div class="card-body">
                            <h5 class="card-title"><?php echo htmlspecialchars($cat['name']); ?></h5>
                            <p class="card-text"><?php echo htmlspecialchars($cat['desc']); ?></p>
                        </div>
                    </div>
                </a>
            </div>
        <?php endforeach; ?>
    </div>
</div>