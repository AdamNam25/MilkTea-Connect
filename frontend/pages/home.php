<?php
// Lấy các bài đánh giá nổi bật
$stmt = $conn->query("
    SELECT p.*, u.username, s.name as shop_name, 
           COUNT(DISTINCT c.id) as comment_count,
           GROUP_CONCAT(DISTINCT t.name) as tags
    FROM posts p
    JOIN users u ON p.user_id = u.id
    JOIN shops s ON p.shop_id = s.id
    LEFT JOIN comments c ON p.id = c.post_id
    LEFT JOIN post_tags pt ON p.id = pt.post_id
    LEFT JOIN tags t ON pt.tag_id = t.id
    GROUP BY p.id
    ORDER BY p.created_at DESC
    LIMIT 6
");
$featured_posts = $stmt->fetchAll();

// Lấy các quán trà sữa được đánh giá cao
$stmt = $conn->query("
    SELECT s.*, AVG(p.rating) as avg_rating, COUNT(p.id) as review_count
    FROM shops s
    LEFT JOIN posts p ON s.id = p.shop_id
    GROUP BY s.id
    HAVING avg_rating >= 4
    ORDER BY avg_rating DESC
    LIMIT 3
");
$top_shops = $stmt->fetchAll();

// Xử lý tìm kiếm ở PHP:
$keyword = $_GET['keyword'] ?? '';
$gia = $_GET['gia'] ?? '';
$loai_do_uong = $_GET['loai_do_uong'] ?? '';
$shop_query = "
    SELECT s.*, COUNT(p.id) as review_count
    FROM shops s
    LEFT JOIN posts p ON s.id = p.shop_id
    WHERE 1
";
$params = [];
if ($keyword) {
    $shop_query .= " AND (s.name LIKE ? OR s.address LIKE ? OR p.loai_do_uong LIKE ? OR p.content LIKE ? OR p.title LIKE ?)";
    foreach (range(1, 5) as $i) $params[] = "%$keyword%";
}
if ($gia !== '' && is_numeric($gia)) {
    $shop_query .= " AND (p.gia <= ? OR s.name LIKE ? OR s.address LIKE ?)";
    $params[] = $gia;
    $params[] = "%$gia%";
    $params[] = "%$gia%";
}
if ($loai_do_uong) {
    $shop_query .= " AND p.loai_do_uong LIKE ?";
    $params[] = "%$loai_do_uong%";
}
$shop_query .= " GROUP BY s.id ORDER BY review_count DESC";
$stmt = $conn->prepare($shop_query);
$stmt->execute($params);
$search_shops = $stmt->fetchAll();

$has_search = !empty($_GET['keyword']) || !empty($_GET['gia']) || !empty($_GET['loai_do_uong']);
?>

<!-- Hero Section với Slider -->
<div class="hero-section position-relative">
    <div id="heroCarousel" class="carousel slide" data-bs-ride="carousel" data-bs-interval="4000">
        <div class="carousel-inner">
            <div class="carousel-item active">
                <img src="frontend/assets/images/hero/slide1.jpg" class="d-block w-100" alt="Trà sữa 1" style="height: 500px; object-fit: cover;">
                <div class="carousel-caption d-flex flex-column justify-content-center align-items-center h-100">
                    <div class="bg-dark bg-opacity-50 p-4 rounded">
                        <h1 class="display-4">Cộng đồng Trà sữa Việt Nam</h1>
                        <p class="lead">Khám phá, chia sẻ và thảo luận về những quán trà sữa tuyệt vời!</p>
                        <?php if (!isLoggedIn()): ?>
                            <a href="index.php?page=register" class="btn btn-light btn-lg">Tham gia ngay</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="carousel-item">
                <img src="frontend/assets/images/hero/slide2.jpg" class="d-block w-100" alt="Trà sữa 2" style="height: 500px; object-fit: cover;">
                <div class="carousel-caption d-flex flex-column justify-content-center align-items-center h-100">
                    <div class="bg-dark bg-opacity-50 p-4 rounded">
                        <h1 class="display-4">Cộng đồng Trà sữa Việt Nam</h1>
                        <p class="lead">Khám phá, chia sẻ và thảo luận về những quán trà sữa tuyệt vời!</p>
                        <?php if (!isLoggedIn()): ?>
                            <a href="index.php?page=register" class="btn btn-light btn-lg">Tham gia ngay</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="carousel-item">
                <img src="frontend/assets/images/hero/slide3.jpg" class="d-block w-100" alt="Trà sữa 3" style="height: 500px; object-fit: cover;">
                <div class="carousel-caption d-flex flex-column justify-content-center align-items-center h-100">
                    <div class="bg-dark bg-opacity-50 p-4 rounded">
                        <h1 class="display-4">Cộng đồng Trà sữa Việt Nam</h1>
                        <p class="lead">Khám phá, chia sẻ và thảo luận về những quán trà sữa tuyệt vời!</p>
                        <?php if (!isLoggedIn()): ?>
                            <a href="index.php?page=register" class="btn btn-light btn-lg">Tham gia ngay</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <button class="carousel-control-prev" type="button" data-bs-target="#heroCarousel" data-bs-slide="prev">
            <span class="carousel-control-prev-icon"></span>
        </button>
        <button class="carousel-control-next" type="button" data-bs-target="#heroCarousel" data-bs-slide="next">
            <span class="carousel-control-next-icon"></span>
        </button>
    </div>
</div>

<div class="container mt-4 mb-4 position-relative">
    <form class="row g-3" method="GET" action="index.php" autocomplete="off">
        <input type="hidden" name="page" value="home">
        <div class="col-md-4 position-relative">
            <input type="text" class="form-control" id="search-keyword" name="keyword" placeholder="Tìm tên quán, đồ uống, địa điểm, giá..." value="<?php echo htmlspecialchars($_GET['keyword'] ?? ''); ?>">
            <div id="shop-suggestions" class="list-group position-absolute w-100" style="z-index: 1000; display: none;"></div>
        </div>
        <div class="col-md-2">
            <input type="number" class="form-control" name="gia" placeholder="Giá tối đa (VNĐ)" value="<?php echo htmlspecialchars($_GET['gia'] ?? ''); ?>">
        </div>
        <div class="col-md-3">
            <select class="form-select" name="loai_do_uong">
                <option value="">-- Loại đồ uống --</option>
                <option value="Trà sữa truyền thống">Trà sữa truyền thống</option>
                <option value="Trà sữa matcha">Trà sữa matcha</option>
                <option value="Trà đào">Trà đào</option>
                <option value="Trà sữa kem cheese">Trà sữa kem cheese</option>
                <option value="Trà sữa trái cây">Trà sữa trái cây</option>
                <option value="Trà sữa socola">Trà sữa socola</option>
                <option value="Khác">Khác</option>
            </select>
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-primary w-100"><i class="fas fa-search"></i> Tìm kiếm</button>
        </div>
    </form>
</div>

<div class="container mt-5">
    <!-- Hiển thị kết quả tìm kiếm nếu có: -->
    <?php if ($has_search && isset($search_shops)): ?>
        <section class="mb-5">
            <h2 class="mb-4">Kết quả tìm kiếm quán phù hợp</h2>
            <div class="row">
                <?php foreach ($search_shops as $shop): ?>
                    <div class="col-md-4 mb-4">
                        <div class="card h-100 shadow-sm">
                            <?php
                            $image_path = "frontend/assets/images/shops/" . $shop['id'] . ".jpg";
                            $default_image = "frontend/assets/images/default-shop.jpg";
                            $display_image = file_exists($image_path) ? $image_path : $default_image;
                            ?>
                            <img src="<?php echo $display_image; ?>" class="card-img-top" alt="<?php echo htmlspecialchars($shop['name']); ?>" style="height: 200px; object-fit: cover;">
                            <div class="card-body">
                                <h5 class="card-title"><?php echo htmlspecialchars($shop['name']); ?></h5>
                                <div class="mb-2">
                                    <span class="ms-1"><?php echo $shop['review_count']; ?> đánh giá</span>
                                </div>
                                <p class="card-text">
                                    <i class="fas fa-map-marker-alt me-1"></i>
                                    <?php echo htmlspecialchars($shop['address']); ?>
                                </p>
                                <a href="index.php?page=shops&id=<?php echo $shop['id']; ?>" class="btn btn-primary w-100">Xem chi tiết</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
    <!-- Quán nổi bật -->
    <section class="mb-5">
        <h2 class="mb-4">Quán trà sữa nổi bật</h2>
        <div class="row">
            <?php foreach ($top_shops as $shop): ?>
                <div class="col-md-4 mb-4">
                    <div class="card h-100 shadow-sm">
                        <?php
                        $image_path = "frontend/assets/images/shops/" . $shop['id'] . ".jpg";
                        $default_image = "frontend/assets/images/default-shop.jpg";
                        $display_image = file_exists($image_path) ? $image_path : $default_image;
                        ?>
                        <img src="<?php echo $display_image; ?>" 
                             class="card-img-top" 
                             alt="<?php echo htmlspecialchars($shop['name']); ?>"
                             style="height: 200px; object-fit: cover;">
                        <div class="card-body">
                            <h5 class="card-title"><?php echo htmlspecialchars($shop['name']); ?></h5>
                            <div class="mb-2">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star <?php echo $i <= $shop['avg_rating'] ? 'text-warning' : 'text-muted'; ?>"></i>
                                <?php endfor; ?>
                                <span class="ms-1"><?php echo $shop['review_count']; ?> đánh giá</span>
                            </div>
                            <p class="card-text">
                                <i class="fas fa-map-marker-alt me-1"></i>
                                <?php echo htmlspecialchars($shop['address']); ?>
                            </p>
                            <a href="index.php?page=shops&id=<?php echo $shop['id']; ?>" 
                               class="btn btn-primary w-100">Xem chi tiết</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Bài đánh giá mới -->
    <section>
        <h2 class="mb-4">Bài đánh giá mới nhất</h2>
        <div class="row">
            <?php foreach ($featured_posts as $post): ?>
                <div class="col-md-6 mb-4">
                    <div class="card shadow-sm">
                        <div class="card-body">
                            <h5 class="card-title">
                                <a href="index.php?page=posts&id=<?php echo $post['id']; ?>" 
                                   class="text-decoration-none text-dark">
                                    <?php echo htmlspecialchars($post['title']); ?>
                                </a>
                            </h5>
                            <h6 class="card-subtitle mb-2 text-muted">
                                <i class="fas fa-store me-1"></i>
                                <?php echo htmlspecialchars($post['shop_name']); ?>
                            </h6>
                            <p class="card-text">
                                <?php echo substr(htmlspecialchars($post['content']), 0, 150) . '...'; ?>
                            </p>
                            <div class="mb-2">
                                <?php
                                $tags = explode(',', $post['tags']);
                                foreach ($tags as $tag):
                                    if ($tag):
                                ?>
                                    <span class="badge bg-secondary me-1"><?php echo htmlspecialchars($tag); ?></span>
                                <?php 
                                    endif;
                                endforeach;
                                ?>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <small class="text-muted">
                                    <i class="fas fa-user me-1"></i>
                                    <?php echo htmlspecialchars($post['username']); ?>
                                    &bull;
                                    <i class="fas fa-comments me-1"></i>
                                    <?php echo $post['comment_count']; ?> bình luận
                                </small>
                                <a href="index.php?page=posts&id=<?php echo $post['id']; ?>" 
                                   class="btn btn-sm btn-primary">Đọc thêm</a>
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
                </div>
            <?php endforeach; ?>
        </div>
    </section>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const input = document.getElementById('search-keyword');
    const suggestionBox = document.getElementById('shop-suggestions');
    let loaded = false;
    let shops = [];

    function renderSuggestions() {
        if (!shops.length) {
            suggestionBox.style.display = 'none';
            return;
        }
        suggestionBox.innerHTML = shops.map(shop =>
            `<button type="button" class="list-group-item list-group-item-action" data-name="${shop.name.replace(/"/g, '&quot;')}">
                <strong>${shop.name}</strong><br><small>${shop.address}</small>
            </button>`
        ).join('');
        suggestionBox.style.display = 'block';
    }

    input.addEventListener('focus', function() {
        if (!loaded) {
            fetch('backend/get_top_shops.php')
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        shops = data.shops;
                        renderSuggestions();
                        loaded = true;
                    }
                });
        } else {
            renderSuggestions();
        }
    });
    input.addEventListener('input', function() {
        suggestionBox.style.display = 'none';
    });
    document.addEventListener('click', function(e) {
        if (!suggestionBox.contains(e.target) && e.target !== input) {
            suggestionBox.style.display = 'none';
        }
    });
    suggestionBox.addEventListener('click', function(e) {
        const btn = e.target.closest('button[data-name]');
        if (btn) {
            input.value = btn.getAttribute('data-name');
            suggestionBox.style.display = 'none';
        }
    });
});
</script> 