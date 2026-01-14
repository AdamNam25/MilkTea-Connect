<?php
session_start();
require_once 'backend/config/database.php';
require_once 'backend/functions/auth.php';
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cộng đồng Trà sữa Việt Nam</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="frontend/assets/css/style.css" rel="stylesheet">
    <link href="frontend/assets/css/animations.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php include 'frontend/components/header.php'; ?>

    <main class="container mt-4">
        <?php
        $page = isset($_GET['page']) ? $_GET['page'] : 'home';
        $allowed_pages = ['home', 'shops', 'posts', 'login', 'register', 'profile', 'admin', 'entertainment', 'entertainment_create', 'entertainment_post', 'entertainment_category'];
        
        if (in_array($page, $allowed_pages)) {
            include "frontend/pages/{$page}.php";
        } else {
            include "frontend/pages/404.php";
        }
        ?>
    </main>

    <?php include 'frontend/components/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="frontend/assets/js/main.js"></script>
    <script src="frontend/assets/js/animations.js"></script>
</body>
</html>
