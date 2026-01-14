<footer class="bg-dark text-light py-4 mt-5">
    <div class="container">
        <div class="row">
            <div class="col-md-4">
                <h5>Về chúng tôi</h5>
                <p>Cộng đồng Trà sữa Việt Nam là nơi chia sẻ và thảo luận về các quán trà sữa. Cùng nhau khám phá những địa điểm trà sữa thú vị!</p>
            </div>
            <div class="col-md-4">
                <h5>Liên kết nhanh</h5>
                <ul class="list-unstyled">
                    <li><a href="index.php" class="text-light">Trang chủ</a></li>
                    <li><a href="index.php?page=shops" class="text-light">Quán trà sữa</a></li>
                    <li><a href="index.php?page=posts" class="text-light">Bài đánh giá</a></li>
                    <?php if (!isLoggedIn()): ?>
                        <li><a href="index.php?page=register" class="text-light">Đăng ký</a></li>
                    <?php endif; ?>
                </ul>
            </div>
            <div class="col-md-4">
                <h5>Kết nối với chúng tôi</h5>
                <div class="social-links">
                    <a href="#" class="text-light me-3"><i class="fab fa-facebook-f"></i></a>
                    <a href="#" class="text-light me-3"><i class="fab fa-instagram"></i></a>
                    <a href="#" class="text-light me-3"><i class="fab fa-twitter"></i></a>
                </div>
            </div>
        </div>
        <hr class="mt-4">
        <div class="text-center">
            <p class="mb-0">&copy; <?php echo date('Y'); ?> Cộng đồng Trà sữa Việt Nam. All rights reserved.</p>
        </div>
    </div>
</footer> 