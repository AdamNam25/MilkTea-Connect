<?php
if (isset($_GET['id'])) {
    // Chi tiết bài đánh giá
    $post_id = (int)$_GET['id'];
    
    // Lấy thông tin bài đánh giá
    $stmt = $conn->prepare("
        SELECT p.*, u.username, s.name as shop_name,
               GROUP_CONCAT(DISTINCT t.name) as tags
        FROM posts p
        JOIN users u ON p.user_id = u.id
        JOIN shops s ON p.shop_id = s.id
        LEFT JOIN post_tags pt ON p.id = pt.post_id
        LEFT JOIN tags t ON pt.tag_id = t.id
        WHERE p.id = ?
        GROUP BY p.id
    ");
    $stmt->execute([$post_id]);
    $post = $stmt->fetch();
    
    if (!$post) {
        header('Location: index.php?page=posts');
        exit();
    }
    
    // Lấy các hình ảnh của bài đánh giá
    $stmt = $conn->prepare("SELECT * FROM post_images WHERE post_id = ?");
    $stmt->execute([$post_id]);
    $images = $stmt->fetchAll();
    
    // Lấy các bình luận
    $stmt = $conn->prepare("
        SELECT c.*, u.username
        FROM comments c
        JOIN users u ON c.user_id = u.id
        WHERE c.post_id = ?
        ORDER BY c.created_at DESC
    ");
    $stmt->execute([$post_id]);
    $comments = $stmt->fetchAll();
    
    // Xử lý thêm bình luận mới
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isLoggedIn()) {
        $content = trim($_POST['content'] ?? '');
        if (!empty($content)) {
            $stmt = $conn->prepare("
                INSERT INTO comments (post_id, user_id, content)
                VALUES (?, ?, ?)
            ");
            $stmt->execute([$post_id, $_SESSION['user_id'], $content]);
            header("Location: index.php?page=posts&id=$post_id#comments");
            exit();
        }
    }
    ?>
    
    <div class="container">
        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php?page=posts">Bài đánh giá</a></li>
                <li class="breadcrumb-item active"><?php echo htmlspecialchars($post['title']); ?></li>
            </ol>
        </nav>
        
        <article class="mb-5">
            <header class="mb-4">
                <h1><?php echo htmlspecialchars($post['title']); ?></h1>
                <div class="d-flex align-items-center text-muted mb-2">
                    <span class="me-3">
                        <i class="fas fa-user me-1"></i>
                        <?php echo htmlspecialchars($post['username']); ?>
                    </span>
                    <span class="me-3">
                        <i class="fas fa-store me-1"></i>
                        <a href="index.php?page=shops&id=<?php echo $post['shop_id']; ?>">
                            <?php echo htmlspecialchars($post['shop_name']); ?>
                        </a>
                    </span>
                    <span>
                        <i class="fas fa-calendar me-1"></i>
                        <?php echo date('d/m/Y H:i', strtotime($post['created_at'])); ?>
                    </span>
                </div>
                
                <div class="mb-3">
                    <?php for ($i = 1; $i <= 5; $i++): ?>
                        <i class="fas fa-star <?php echo $i <= $post['rating'] ? 'text-warning' : 'text-muted'; ?>"></i>
                    <?php endfor; ?>
                </div>
                
                <div class="mb-3" id="like-dislike-section-<?php echo $post['id']; ?>">
                    <button class="btn btn-outline-success btn-sm me-2 like-btn" data-id="<?php echo $post['id']; ?>" data-type="like">
                        <i class="fas fa-thumbs-up"></i> <span class="like-count">0</span>
                    </button>
                    <button class="btn btn-outline-danger btn-sm dislike-btn" data-id="<?php echo $post['id']; ?>" data-type="dislike">
                        <i class="fas fa-thumbs-down"></i> <span class="dislike-count">0</span>
                    </button>
                </div>
                
                <?php if ($post['tags']): ?>
                    <div class="mb-3">
                        <?php foreach (explode(',', $post['tags']) as $tag): ?>
                            <span class="badge bg-secondary me-1"><?php echo htmlspecialchars($tag); ?></span>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </header>
            
            <?php if (!empty($images)): ?>
                <div class="mb-4">
                    <div id="postImages" class="carousel slide" data-bs-ride="carousel">
                        <div class="carousel-inner">
                            <?php foreach ($images as $index => $image): ?>
                                <div class="carousel-item <?php echo $index === 0 ? 'active' : ''; ?>">
                                    <img src="<?php echo htmlspecialchars($image['image_url']); ?>" 
                                         class="d-block w-100" alt="Hình ảnh đánh giá">
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <?php if (count($images) > 1): ?>
                            <button class="carousel-control-prev" type="button" data-bs-target="#postImages" data-bs-slide="prev">
                                <span class="carousel-control-prev-icon"></span>
                            </button>
                            <button class="carousel-control-next" type="button" data-bs-target="#postImages" data-bs-slide="next">
                                <span class="carousel-control-next-icon"></span>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
            
            <div class="content mb-4">
                <?php echo nl2br(htmlspecialchars($post['content'])); ?>
            </div>
        </article>
        
        <section id="comments">
            <h3 class="mb-4">Bình luận (<?php echo count($comments); ?>)</h3>
            
            <?php if (isLoggedIn()): ?>
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="POST" action="">
                            <div class="mb-3">
                                <label for="content" class="form-label">Viết bình luận của bạn</label>
                                <textarea class="form-control" id="content" name="content" rows="3" required></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary">Gửi bình luận</button>
                        </form>
                    </div>
                </div>
            <?php endif; ?>
            
            <?php if (empty($comments)): ?>
                <div class="alert alert-info">Chưa có bình luận nào. Hãy là người đầu tiên bình luận!</div>
            <?php else: ?>
                <?php foreach ($comments as $comment): ?>
                    <div class="card mb-3" data-comment-id="<?php echo $comment['id']; ?>">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <div>
                                    <strong><?php echo htmlspecialchars($comment['username']); ?></strong>
                                    <small class="text-muted ms-2">
                                        <?php echo date('d/m/Y H:i', strtotime($comment['created_at'])); ?>
                                    </small>
                                </div>
                                <?php if (isLoggedIn() && (isAdmin() || $_SESSION['user_id'] === $comment['user_id'])): ?>
                                    <div class="dropdown">
                                        <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="dropdown">
                                            <i class="fas fa-ellipsis-v"></i>
                                        </button>
                                        <ul class="dropdown-menu">
                                            <li>
                                                <button class="dropdown-item text-danger" 
                                                        onclick="deleteComment(<?php echo $comment['id']; ?>, <?php echo $post_id; ?>)">
                                                    <i class="fas fa-trash me-1"></i>
                                                    Xóa bình luận
                                                </button>
                                            </li>
                                        </ul>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <p class="card-text"><?php echo nl2br(htmlspecialchars($comment['content'])); ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>
    </div>
    
<?php } elseif (isset($_GET['action']) && $_GET['action'] === 'create') {
    // Trang tạo bài đánh giá mới
    requireLogin();
    
    $shop_id = (int)($_GET['shop_id'] ?? 0);
    
    // Lấy thông tin quán trà sữa
    if ($shop_id) {
        $stmt = $conn->prepare("SELECT * FROM shops WHERE id = ?");
        $stmt->execute([$shop_id]);
        $shop = $stmt->fetch();
        if (!$shop) {
            header('Location: index.php?page=shops');
            exit();
        }
    }
    
    // Lấy danh sách quán trà sữa (nếu không có shop_id)
    if (!$shop_id) {
        $stmt = $conn->query("SELECT id, name FROM shops ORDER BY name");
        $shops = $stmt->fetchAll();
    }
    
    // Lấy danh sách tags
    $stmt = $conn->query("SELECT * FROM tags ORDER BY name");
    $tags = $stmt->fetchAll();
    
    // Xử lý đăng bài
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $title = trim($_POST['title'] ?? '');
        $content = trim($_POST['content'] ?? '');
        $rating = (int)($_POST['rating'] ?? 0);
        $selected_shop_id = (int)($_POST['shop_id'] ?? $shop_id);
        $selected_tags = $_POST['tags'] ?? [];
        $gia = (int)($_POST['gia'] ?? 0);
        $loai_do_uong = isset($_POST['loai_do_uong']) ? implode(', ', $_POST['loai_do_uong']) : '';
        
        $errors = [];
        if (empty($title)) $errors[] = 'Vui lòng nhập tiêu đề.';
        if (empty($content)) $errors[] = 'Vui lòng nhập nội dung đánh giá.';
        if ($rating < 1 || $rating > 5) $errors[] = 'Vui lòng chọn số sao đánh giá.';
        if (!$selected_shop_id) $errors[] = 'Vui lòng chọn quán trà sữa.';
        
        if (empty($errors)) {
            try {
                $conn->beginTransaction();
                
                // Thêm bài đánh giá
                $stmt = $conn->prepare("
                    INSERT INTO posts (user_id, shop_id, title, content, rating, gia, loai_do_uong)
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$_SESSION['user_id'], $selected_shop_id, $title, $content, $rating, $gia, $loai_do_uong]);
                $post_id = $conn->lastInsertId();
                
                // Thêm tags
                if (!empty($selected_tags)) {
                    $stmt = $conn->prepare("INSERT INTO post_tags (post_id, tag_id) VALUES (?, ?)");
                    foreach ($selected_tags as $tag_id) {
                        $stmt->execute([$post_id, $tag_id]);
                    }
                }
                
                // Upload hình ảnh
                if (!empty($_FILES['images']['name'][0])) {
                    $upload_dir = 'frontend/assets/images/posts/';
                    if (!is_dir($upload_dir)) {
                        mkdir($upload_dir, 0777, true);
                    }
                    
                    $stmt = $conn->prepare("INSERT INTO post_images (post_id, image_url) VALUES (?, ?)");
                    
                    foreach ($_FILES['images']['tmp_name'] as $key => $tmp_name) {
                        $file_name = $_FILES['images']['name'][$key];
                        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                        
                        if (in_array($file_ext, ['jpg', 'jpeg', 'png', 'gif'])) {
                            $new_name = uniqid() . '.' . $file_ext;
                            $destination = $upload_dir . $new_name;
                            
                            if (move_uploaded_file($tmp_name, $destination)) {
                                $image_url = $destination;
                                $stmt->execute([$post_id, $image_url]);
                            }
                        }
                    }
                }
                
                $conn->commit();
                header("Location: index.php?page=posts&id=$post_id");
                exit();
            } catch (Exception $e) {
                $conn->rollBack();
                $errors[] = 'Có lỗi xảy ra, vui lòng thử lại.';
            }
        }
    }
    ?>
    
    <div class="container">
        <h1 class="mb-4">Viết đánh giá mới</h1>
        
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <ul class="mb-0">
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="" enctype="multipart/form-data">
            <?php if (!$shop_id): ?>
                <div class="mb-3">
                    <label for="shop_id" class="form-label">Chọn quán trà sữa</label>
                    <select class="form-select" id="shop_id" name="shop_id" required>
                        <option value="">-- Chọn quán --</option>
                        <?php foreach ($shops as $s): ?>
                            <option value="<?php echo $s['id']; ?>">
                                <?php echo htmlspecialchars($s['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php else: ?>
                <div class="mb-3">
                    <label class="form-label">Quán trà sữa</label>
                    <p class="form-control-plaintext">
                        <?php echo htmlspecialchars($shop['name']); ?>
                    </p>
                </div>
            <?php endif; ?>
            
            <div class="mb-3">
                <label for="title" class="form-label">Tiêu đề</label>
                <input type="text" class="form-control" id="title" name="title" required
                       value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>">
            </div>
            
            <div class="mb-3">
                <label class="form-label">Đánh giá</label>
                <div>
                    <?php for ($i = 1; $i <= 5; $i++): ?>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="rating" 
                                   id="rating<?php echo $i; ?>" value="<?php echo $i; ?>" required
                                   <?php echo (($_POST['rating'] ?? 0) == $i) ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="rating<?php echo $i; ?>">
                                <?php echo $i; ?> sao
                            </label>
                        </div>
                    <?php endfor; ?>
                </div>
            </div>
            
            <div class="mb-3">
                <label for="content" class="form-label">Nội dung đánh giá</label>
                <textarea class="form-control" id="content" name="content" rows="5" required><?php 
                    echo htmlspecialchars($_POST['content'] ?? ''); 
                ?></textarea>
            </div>
            
            <div class="mb-3">
                <label class="form-label">Tags</label>
                <div>
                    <?php foreach ($tags as $tag): ?>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="checkbox" name="tags[]" 
                                   id="tag<?php echo $tag['id']; ?>" value="<?php echo $tag['id']; ?>"
                                   <?php echo in_array($tag['id'], $_POST['tags'] ?? []) ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="tag<?php echo $tag['id']; ?>">
                                <?php echo htmlspecialchars($tag['name']); ?>
                            </label>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <div class="mb-3">
                <label for="gia" class="form-label">Giá (VNĐ)</label>
                <input type="number" class="form-control" id="gia" name="gia" min="0" step="1000" value="<?php echo htmlspecialchars($_POST['gia'] ?? ''); ?>">
            </div>
            
            <div class="mb-3">
                <label class="form-label">Loại đồ uống</label>
                <div>
                    <?php
                    $drink_types = [
                        'Trà sữa truyền thống',
                        'Trà sữa matcha',
                        'Trà đào',
                        'Trà sữa kem cheese',
                        'Trà sữa trái cây',
                        'Trà sữa socola',
                        'Khác'
                    ];
                    $selected_drinks = $_POST['loai_do_uong'] ?? [];
                    foreach ($drink_types as $type): ?>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="checkbox" name="loai_do_uong[]" id="drink_<?php echo md5($type); ?>" value="<?php echo $type; ?>" <?php echo in_array($type, $selected_drinks) ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="drink_<?php echo md5($type); ?>"><?php echo $type; ?></label>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <div class="mb-3">
                <label for="images" class="form-label">Hình ảnh (tối đa 5 ảnh)</label>
                <input type="file" class="form-control" id="images" name="images[]" 
                       accept="image/*" multiple>
                <div class="form-text">Chấp nhận các file ảnh: JPG, JPEG, PNG, GIF</div>
            </div>
            
            <button type="submit" class="btn btn-primary">Đăng bài</button>
            <a href="<?php echo $shop_id ? "index.php?page=shops&id=$shop_id" : 'index.php?page=posts'; ?>" 
               class="btn btn-link">Hủy</a>
        </form>
    </div>
    
<?php } else {
    // Danh sách bài đánh giá
    $search = $_GET['search'] ?? '';
    $tag = $_GET['tag'] ?? '';
    
    $query = "
        SELECT p.*, u.username, s.name as shop_name,
               COUNT(DISTINCT c.id) as comment_count,
               GROUP_CONCAT(DISTINCT t.name) as tags
        FROM posts p
        JOIN users u ON p.user_id = u.id
        JOIN shops s ON p.shop_id = s.id
        LEFT JOIN comments c ON p.id = c.post_id
        LEFT JOIN post_tags pt ON p.id = pt.post_id
        LEFT JOIN tags t ON pt.tag_id = t.id
    ";
    
    $params = [];
    $where = [];
    
    if ($search) {
        $where[] = "(p.title LIKE ? OR p.content LIKE ? OR s.name LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }
    
    if ($tag) {
        $where[] = "t.name = ?";
        $params[] = $tag;
    }
    
    if (!empty($where)) {
        $query .= " WHERE " . implode(" AND ", $where);
    }
    
    $query .= " GROUP BY p.id ORDER BY p.created_at DESC";
    
    $stmt = $conn->prepare($query);
    $stmt->execute($params);
    $posts = $stmt->fetchAll();
    
    // Lấy danh sách tags phổ biến
    $stmt = $conn->query("
        SELECT t.name, COUNT(DISTINCT pt.post_id) as post_count
        FROM tags t
        JOIN post_tags pt ON t.id = pt.tag_id
        GROUP BY t.id
        ORDER BY post_count DESC
        LIMIT 10
    ");
    $popular_tags = $stmt->fetchAll();
    ?>
    
    <div class="container">
        <div class="row">
            <div class="col-md-9">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h1>Bài đánh giá</h1>
                    <?php if (isLoggedIn()): ?>
                        <a href="index.php?page=posts&action=create" class="btn btn-primary">
                            <i class="fas fa-plus me-1"></i>
                            Viết đánh giá
                        </a>
                    <?php endif; ?>
                </div>
                
                <form class="mb-4" method="GET" action="">
                    <input type="hidden" name="page" value="posts">
                    <?php if ($tag): ?>
                        <input type="hidden" name="tag" value="<?php echo htmlspecialchars($tag); ?>">
                    <?php endif; ?>
                    <div class="input-group">
                        <input type="search" name="search" class="form-control" 
                               placeholder="Tìm kiếm bài đánh giá..."
                               value="<?php echo htmlspecialchars($search); ?>">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>
                </form>
                
                <?php if ($tag): ?>
                    <div class="mb-4">
                        <h5 class="d-inline-block me-2">Tag:</h5>
                        <span class="badge bg-primary"><?php echo htmlspecialchars($tag); ?></span>
                        <a href="index.php?page=posts<?php echo $search ? '&search=' . urlencode($search) : ''; ?>" 
                           class="btn btn-sm btn-link">
                            <i class="fas fa-times"></i>
                        </a>
                    </div>
                <?php endif; ?>
                
                <?php if (empty($posts)): ?>
                    <div class="alert alert-info">Không tìm thấy bài đánh giá nào.</div>
                <?php else: ?>
                    <?php foreach ($posts as $post): ?>
                        <div class="card mb-4">
                            <div class="card-body">
                                <h5 class="card-title">
                                    <a href="index.php?page=posts&id=<?php echo $post['id']; ?>" class="text-decoration-none">
                                        <?php echo htmlspecialchars($post['title']); ?>
                                    </a>
                                </h5>
                                
                                <h6 class="card-subtitle mb-2 text-muted">
                                    <i class="fas fa-store me-1"></i>
                                    <a href="index.php?page=shops&id=<?php echo $post['shop_id']; ?>" class="text-muted">
                                        <?php echo htmlspecialchars($post['shop_name']); ?>
                                    </a>
                                </h6>
                                
                                <div class="mb-2">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <i class="fas fa-star <?php echo $i <= $post['rating'] ? 'text-warning' : 'text-muted'; ?>"></i>
                                    <?php endfor; ?>
                                </div>
                                
                                <div class="mb-3" id="like-dislike-section-<?php echo $post['id']; ?>">
                                    <button class="btn btn-outline-success btn-sm me-2 like-btn" data-id="<?php echo $post['id']; ?>" data-type="like">
                                        <i class="fas fa-thumbs-up"></i> <span class="like-count">0</span>
                                    </button>
                                    <button class="btn btn-outline-danger btn-sm dislike-btn" data-id="<?php echo $post['id']; ?>" data-type="dislike">
                                        <i class="fas fa-thumbs-down"></i> <span class="dislike-count">0</span>
                                    </button>
                                </div>
                                
                                <p class="card-text">
                                    <?php echo substr(htmlspecialchars($post['content']), 0, 200) . '...'; ?>
                                </p>
                                
                                <?php if ($post['tags']): ?>
                                    <div class="mb-2">
                                        <?php foreach (explode(',', $post['tags']) as $t): ?>
                                            <a href="index.php?page=posts&tag=<?php echo urlencode($t); ?>" 
                                               class="badge bg-secondary text-decoration-none me-1">
                                                <?php echo htmlspecialchars($t); ?>
                                            </a>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="d-flex justify-content-between align-items-center">
                                    <small class="text-muted">
                                        <i class="fas fa-user me-1"></i>
                                        <?php echo htmlspecialchars($post['username']); ?>
                                        &bull;
                                        <?php echo date('d/m/Y', strtotime($post['created_at'])); ?>
                                        &bull;
                                        <i class="fas fa-comments me-1"></i>
                                        <?php echo $post['comment_count']; ?> bình luận
                                    </small>
                                    <a href="index.php?page=posts&id=<?php echo $post['id']; ?>" 
                                       class="btn btn-sm btn-primary">
                                        Đọc thêm
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            
            <div class="col-md-3">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Tags phổ biến</h5>
                        <div class="d-flex flex-wrap gap-2">
                            <?php foreach ($popular_tags as $t): ?>
                                <a href="index.php?page=posts&tag=<?php echo urlencode($t['name']); ?>" 
                                   class="badge bg-secondary text-decoration-none">
                                    <?php echo htmlspecialchars($t['name']); ?>
                                    <span class="badge bg-light text-dark ms-1">
                                        <?php echo $t['post_count']; ?>
                                    </span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php } ?>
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
    // Khởi tạo số like/dislike cho tất cả bài viết trên trang
    document.querySelectorAll('.like-btn').forEach(btn => {
        updateLikeDislike(btn.getAttribute('data-id'));
    });
});

// Function xóa bình luận
function deleteComment(commentId, postId) {
    if (!confirm('Bạn có chắc muốn xóa bình luận này?')) {
        return;
    }
    
    const formData = new FormData();
    formData.append('comment_id', commentId);
    formData.append('post_id', postId);
    
    fetch('backend/delete_comment.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Xóa phần tử bình luận khỏi DOM
            const commentElement = document.querySelector(`[data-comment-id="${commentId}"]`);
            if (commentElement) {
                commentElement.remove();
            }
            
            // Cập nhật số lượng bình luận
            const commentCount = document.querySelector('#comments h3');
            if (commentCount) {
                const currentCount = parseInt(commentCount.textContent.match(/\d+/)[0]);
                commentCount.textContent = `Bình luận (${currentCount - 1})`;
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