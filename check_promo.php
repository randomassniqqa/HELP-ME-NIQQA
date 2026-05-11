<?php
require 'db.php';
header('Content-Type: application/json');
$code = strtoupper(trim($_GET['code'] ?? ''));
if (empty($code)) { echo json_encode(['valid'=>false]); exit; }
$stmt = $conn->prepare("SELECT discount_amount FROM PROMOTION WHERE code_name = ? LIMIT 1");
$stmt->bind_param("s", $code);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();
if ($row) {
    echo json_encode(['valid'=>true, 'discount'=>$row['discount_amount']]);
} else {
    echo json_encode(['valid'=>false]);
}
