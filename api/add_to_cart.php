<?php
include 'db_connect.php';

$user_id = $_POST['user_id'] ?? '';
$product_id = $_POST['product_id'] ?? '';
$quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : 0;

if (empty($user_id) || empty($product_id)) {
    echo json_encode(["success" => false, "message" => "Missing parameters"]);
    exit();
}

// Table: cart_items (cart_id, user_id, item_id, quantity)
$check = $conn->prepare("SELECT cart_id, quantity FROM cart_items WHERE user_id = ? AND item_id = ?");
$check->bind_param("ii", $user_id, $product_id);
$check->execute();
$result = $check->get_result();

if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $new_quantity = intval($row['quantity']) + $quantity;
    if ($new_quantity > 0) {
        $update = $conn->prepare("UPDATE cart_items SET quantity = ? WHERE cart_id = ?");
        $update->bind_param("ii", $new_quantity, $row['cart_id']);
        if ($update->execute()) {
            echo json_encode(["success" => true, "message" => "Cart updated"]);
        } else {
            echo json_encode(["success" => false, "message" => "Update failed"]);
        }
    } else {
        // If quantity goes to zero or below, remove the row
        $del = $conn->prepare("DELETE FROM cart_items WHERE cart_id = ?");
        $del->bind_param("i", $row['cart_id']);
        if ($del->execute()) {
            echo json_encode(["success" => true, "message" => "Item removed from cart"]);
        } else {
            echo json_encode(["success" => false, "message" => "Delete failed"]);
        }
    }
} else {
    if ($quantity > 0) {
        $insert = $conn->prepare("INSERT INTO cart_items (user_id, item_id, quantity) VALUES (?, ?, ?)");
        $insert->bind_param("iii", $user_id, $product_id, $quantity);
        if ($insert->execute()) {
            echo json_encode(["success" => true, "message" => "Item added to cart"]);
        } else {
            echo json_encode(["success" => false, "message" => "Insert failed"]);
        }
    } else {
        // nothing to do if attempting to add zero or negative when no row exists
        echo json_encode(["success" => false, "message" => "Invalid quantity"]);
    }
}

$conn->close();
?>
