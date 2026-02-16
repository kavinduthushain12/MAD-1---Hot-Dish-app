<?php
include 'db_connect.php';

$cart_id = $_POST['cart_id'] ?? '';
$quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : null;

if (empty($cart_id) || $quantity === null) {
    echo json_encode(["success" => false, "message" => "Missing parameters"]);
    exit();
}

if ($quantity > 0) {
    $stmt = $conn->prepare("UPDATE cart_items SET quantity = ? WHERE cart_id = ?");
    $stmt->bind_param("ii", $quantity, $cart_id);
    if ($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "Cart updated"]);
    } else {
        echo json_encode(["success" => false, "message" => "Update failed"]);
    }
    $stmt->close();
} else {
    // If quantity <= 0, delete the item
    $stmt = $conn->prepare("DELETE FROM cart_items WHERE cart_id = ?");
    $stmt->bind_param("i", $cart_id);
    if ($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "Item removed"]);
    } else {
        echo json_encode(["success" => false, "message" => "Delete failed"]);
    }
    $stmt->close();
}

$conn->close();
?>