<?php
include 'db_connect.php';

$user_id = $_POST['user_id'] ?? '';

if (empty($user_id)) {
    echo json_encode(["success" => false, "message" => "User ID required"]);
    exit();
}

$stmt = $conn->prepare("DELETE FROM cart_items WHERE user_id = ?");
$stmt->bind_param("i", $user_id);

if ($stmt->execute()) {
    echo json_encode(["success" => true, "message" => "Payment successful"]);
} else {
    echo json_encode(["success" => false, "message" => "Payment failed"]);
}

$stmt->close();
$conn->close();
?>
