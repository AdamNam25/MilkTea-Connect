<?php
require_once __DIR__ . '/config/database.php';
header('Content-Type: application/json');

$stmt = $conn->query('
    SELECT s.id, s.name, s.address, COUNT(p.id) as review_count
    FROM shops s
    LEFT JOIN posts p ON s.id = p.shop_id
    GROUP BY s.id
    ORDER BY review_count DESC, s.name ASC
    LIMIT 5
');
$shops = $stmt->fetchAll();
echo json_encode(['success' => true, 'shops' => $shops]); 