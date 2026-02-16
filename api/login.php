<?php
include 'db_connect.php';

$email = $_POST['email'] ?? '';
$password = $_POST['password'] ?? '';

if (empty($email) || empty($password)) {
    echo json_encode(["success" => false, "message" => "All fields are required"]);
    exit();
}

// Columns: user_id, full_name, email, password, phone, role
$stmt = $conn->prepare("SELECT user_id, full_name, email, phone, password FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $user = $result->fetch_assoc();
    
    // Verify password - check plain text AND hash
    // If strict equality matches, it's plain text.
    // If password_verify matches, it's hashed.
    $valid = false;
    if ($password === $user['password']) {
        $valid = true;
    } elseif (password_verify($password, $user['password'])) {
        $valid = true;
    }

    if ($valid) {
         // Map to app model expectations
         $userResponse = [
             "id" => $user['user_id'],
             "name" => $user['full_name'],
             "email" => $user['email'],
             "phone" => $user['phone'],
             "address" => "", // Address not in users table
         ];
         
         echo json_encode([
            "success" => true,
            "message" => "Login successful",
            "user_id" => $user['user_id'],
            "user" => $userResponse
        ]);
    } else {
        echo json_encode(["success" => false, "message" => "Invalid password"]);
    }
} else {
    echo json_encode(["success" => false, "message" => "User not found"]);
}

$stmt->close();
$conn->close();
?>
