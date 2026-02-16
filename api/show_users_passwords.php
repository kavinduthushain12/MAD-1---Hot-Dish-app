<?php
include 'db_connect.php';

$res = $conn->query("SELECT user_id, full_name, email, password FROM users LIMIT 100");
$out = [];
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $pwd = $row['password'];
        $info = password_get_info($pwd);
        $is_hashed = ($info['algo'] !== 0);
        $out[] = [
            'user_id' => $row['user_id'],
            'full_name' => $row['full_name'],
            'email' => $row['email'],
            'password_full' => $pwd,
            'is_hashed' => $is_hashed,
            'algo' => $info['algo'] === 0 ? 'none' : $info['algoName'] ?? 'unknown',
        ];
    }
}

header('Content-Type: application/json');
echo json_encode($out, JSON_PRETTY_PRINT);

$conn->close();
?>
