<?php
if (isset($_GET['id'])) {
    // Chi tiết quán trà sữa
    $shop_id = (int)$_GET['id'];
    
    // Lấy thông tin quán
    $stmt = $conn->prepare("
        SELECT s.*, 
               AVG(p.rating) as avg_rating,
               COUNT(DISTINCT p.id) as review_count
        FROM shops s
        LEFT JOIN posts p ON s.id = p.shop_id
        WHERE s.id = ?
        GROUP BY s.id
    ");
    $stmt->execute([$shop_id]);
    $shop = $stmt->fetch();
    
    if (!$shop) {
        header('Location: index.php?page=shops');
        exit();
    }
    
    // Lấy các bài đánh giá của quán
    $stmt = $conn->prepare("
        SELECT p.*, u.username,
               COUNT(DISTINCT c.id) as comment_count,
               GROUP_CONCAT(DISTINCT t.name) as tags
        FROM posts p
        JOIN users u ON p.user_id = u.id
        LEFT JOIN comments c ON p.id = c.post_id
        LEFT JOIN post_tags pt ON p.id = pt.post_id
        LEFT JOIN tags t ON pt.tag_id = t.id
        WHERE p.shop_id = ?
        GROUP BY p.id
        ORDER BY p.created_at DESC
    ");
    $stmt->execute([$shop_id]);
    $reviews = $stmt->fetchAll();
    ?>
    
    <div class="container">
        <div class="row mb-4">
            <div class="col-md-4">
                <?php
                $image_path = "frontend/assets/images/shops/" . $shop['id'] . ".jpg";
                $default_image = "frontend/assets/images/default-shop.jpg";
                $display_image = file_exists($image_path) ? $image_path : $default_image;
                ?>
                <img src="<?php echo $display_image; ?>" 
                     alt="<?php echo htmlspecialchars($shop['name']); ?>"
                     class="img-fluid rounded">
            </div>
            <div class="col-md-8">
                <h1><?php echo htmlspecialchars($shop['name']); ?></h1>
                <p class="lead"><?php echo htmlspecialchars($shop['description']); ?></p>
                
                <div class="mb-3">
                    <i class="fas fa-star text-warning"></i>
                    <strong><?php echo number_format($shop['avg_rating'], 1); ?>/5</strong>
                    (<?php echo $shop['review_count']; ?> đánh giá)
                </div>
                
                <div class="mb-3">
                    <i class="fas fa-map-marker-alt me-2"></i>
                    <?php echo htmlspecialchars($shop['address']); ?>
                </div>
                
                <div class="mb-3">
                    <i class="fas fa-phone me-2"></i>
                    <?php echo htmlspecialchars($shop['phone']); ?>
                </div>
                
                <div class="mb-3">
                    <i class="fas fa-clock me-2"></i>
                    <?php echo htmlspecialchars($shop['opening_hours']); ?>
                </div>
                
                <?php if (isLoggedIn()): ?>
                    <a href="index.php?page=posts&action=create&shop_id=<?php echo $shop['id']; ?>" 
                       class="btn btn-primary">
                        <i class="fas fa-edit me-1"></i>
                        Viết đánh giá
                    </a>
                <?php endif; ?>
            </div>
        </div>
        
        <h2 class="mb-4">Đánh giá từ cộng đồng</h2>
        <?php if (empty($reviews)): ?>
            <div class="alert alert-info">
                Chưa có đánh giá nào cho quán này. Hãy là người đầu tiên đánh giá!
            </div>
        <?php else: ?>
            <?php foreach ($reviews as $review): ?>
                <div class="card mb-3">
                    <div class="card-body">
                        <h5 class="card-title"><?php echo htmlspecialchars($review['title']); ?></h5>
                        <div class="mb-2">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <i class="fas fa-star <?php echo $i <= $review['rating'] ? 'text-warning' : 'text-muted'; ?>"></i>
                            <?php endfor; ?>
                        </div>
                        <p class="card-text"><?php echo nl2br(htmlspecialchars($review['content'])); ?></p>
                        
                        <?php if ($review['tags']): ?>
                            <div class="mb-2">
                                <?php foreach (explode(',', $review['tags']) as $tag): ?>
                                    <span class="badge bg-secondary me-1"><?php echo htmlspecialchars($tag); ?></span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        
                        <div class="d-flex justify-content-between align-items-center">
                            <small class="text-muted">
                                <i class="fas fa-user me-1"></i>
                                <?php echo htmlspecialchars($review['username']); ?>
                                &bull;
                                <?php echo date('d/m/Y', strtotime($review['created_at'])); ?>
                                &bull;
                                <i class="fas fa-comments me-1"></i>
                                <?php echo $review['comment_count']; ?> bình luận
                            </small>
                            <a href="index.php?page=posts&id=<?php echo $review['id']; ?>" class="btn btn-sm btn-primary">
                                Xem chi tiết
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    
<?php } else {
    // Danh sách quán trà sữa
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

    // Tự động cập nhật 10 quán mẫu thành 'approved' nếu đang là 'pending' (chỉ chạy 1 lần)
    if (!isset($_SESSION['seed_shops_approved'])) {
        $stmt = $conn->prepare("UPDATE shops SET status = 'approved' WHERE id <= 10 AND status = 'pending'");
        $stmt->execute();
        $_SESSION['seed_shops_approved'] = true;
    }
    ?>
    
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1>Quán trà sữa</h1>
            <div>
                <div class="container mb-4">
                    <form class="row g-3" method="GET" action="index.php">
                        <input type="hidden" name="page" value="shops">
                        <div class="col-md-4">
                            <input type="text" class="form-control" name="keyword" placeholder="Tìm tên quán, đồ uống, địa điểm, giá..." value="<?php echo htmlspecialchars($_GET['keyword'] ?? ''); ?>">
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
                <?php if (isLoggedIn()): ?>
                    <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#suggestShopModal">
                        Đề xuất quán mới
                    </button>
                <?php endif; ?>
            </div>
        </div>
        
        <?php if (empty($search_shops)): ?>
            <div class="alert alert-info">Không tìm thấy quán trà sữa nào.</div>
        <?php else: ?>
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
        <?php endif; ?>

        <!-- Modal Đề xuất quán mới -->
        <div class="modal fade" id="suggestShopModal" tabindex="-1" aria-labelledby="suggestShopModalLabel" aria-hidden="true">
          <div class="modal-dialog">
            <div class="modal-content">
              <form method="POST" action="" enctype="multipart/form-data">
                <div class="modal-header">
                  <h5 class="modal-title" id="suggestShopModalLabel">Đề xuất quán trà sữa mới</h5>
                  <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                  <div class="mb-3">
                    <label for="shop_name" class="form-label">Tên quán</label>
                    <input type="text" class="form-control" id="shop_name" name="shop_name" required>
                  </div>
                  <div class="mb-3">
                    <label for="shop_description" class="form-label">Mô tả</label>
                    <textarea class="form-control" id="shop_description" name="shop_description" rows="2"></textarea>
                  </div>
                  <div class="mb-3">
                    <label for="shop_address" class="form-label">Địa chỉ</label>
                    <input type="text" class="form-control" id="shop_address" name="shop_address" required>
                  </div>
                  <div class="mb-3">
                    <label for="shop_phone" class="form-label">Số điện thoại</label>
                    <input type="text" class="form-control" id="shop_phone" name="shop_phone">
                  </div>
                  <div class="mb-3">
                    <label for="shop_opening_hours" class="form-label">Giờ mở cửa</label>
                    <input type="text" class="form-control" id="shop_opening_hours" name="shop_opening_hours">
                  </div>
                </div>
                <div class="modal-footer">
                  <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                  <button type="submit" class="btn btn-success" name="suggest_shop">Gửi đề xuất</button>
                </div>
              </form>
            </div>
          </div>
        </div>

        <?php
        // Xử lý đề xuất quán mới
        if (isset($_POST['suggest_shop'])) {
            $name = trim($_POST['shop_name']);
            $desc = trim($_POST['shop_description']);
            $address = trim($_POST['shop_address']);
            $phone = trim($_POST['shop_phone']);
            $hours = trim($_POST['shop_opening_hours']);
            if ($name && $address) {
                $stmt = $conn->prepare("INSERT INTO shops (name, description, address, phone, opening_hours, status) VALUES (?, ?, ?, ?, ?, 'pending')");
                $stmt->execute([$name, $desc, $address, $phone, $hours]);
                echo '<div class="alert alert-success mt-3">Đề xuất của bạn đã được gửi, vui lòng chờ admin duyệt!</div>';
            } else {
                echo '<div class="alert alert-danger mt-3">Vui lòng nhập đầy đủ tên và địa chỉ quán!</div>';
            }
        }
        ?>
    </div>
<?php } ?> 