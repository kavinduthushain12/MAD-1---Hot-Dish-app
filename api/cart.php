<?php
include 'db_connect.php';

$user_id = $_POST['user_id'] ?? '';

if (empty($user_id)) {
    echo json_encode(["success" => false, "message" => "User ID required"]);
    exit();
}

// Join cart_items and menu_items
// cart_items: user_id, item_id, quantity
// menu_items: item_id, name, price, image
$sql = "SELECT c.cart_id as id, c.item_id as product_id, c.quantity, m.name, m.price, m.image 
        FROM cart_items c 
        JOIN menu_items m ON c.item_id = m.item_id 
        WHERE c.user_id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$cart_items = [];
while ($row = $result->fetch_assoc()) {
    $cart_items[] = $row;
}
echo json_encode(["success" => true, "cart_items" => $cart_items]);

$stmt->close();
$conn->close();
?>
