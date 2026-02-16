<?php
include 'db_connect.php';

$cart_id = $_POST['cart_id'] ?? '';

if (empty($cart_id)) {
    echo json_encode(["success" => false, "message" => "Missing cart_id"]);
    exit();
}

$stmt = $conn->prepare("DELETE FROM cart_items WHERE cart_id = ?");
$stmt->bind_param("i", $cart_id);
if ($stmt->execute()) {
    echo json_encode(["success" => true, "message" => "Item removed"]);
} else {
    echo json_encode(["success" => false, "message" => "Delete failed"]);
}

$stmt->close();
$conn->close();
?>