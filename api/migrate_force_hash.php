<?php
/**
 * Force-hash any passwords that are not already stored with common PHP password hashing patterns.
 * Use with ?apply=1 to perform updates.
 */
include 'db_connect.php';

$apply = isset($_GET['apply']) && $_GET['apply'] == '1';
if (PHP_SAPI === 'cli') {
    global $argv;
    if (in_array('--apply', $argv)) $apply = true;
}

$res = $conn->query("SELECT user_id, password FROM users");
$report = ['checked'=>0,'to_update'=>[], 'updated'=>[]];
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $report['checked']++;
        $uid = $row['user_id'];
        $pwd = $row['password'];
        // detect common PHP hash formats (bcrypt/argon)
        if (preg_match('/^\$2[aby]\$\d{2}\$[\.\/A-Za-z0-9]{53}$/', $pwd) || preg_match('/^\$argon2/', $pwd)) {
            // considered hashed
            continue;
        }
        $report['to_update'][] = $uid;
        if ($apply) {
            $new = password_hash($pwd, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET password = ? WHERE user_id = ?");
            $stmt->bind_param('si', $new, $uid);
            $ok = $stmt->execute();
            $stmt->close();
            $report['updated'][] = ['user_id'=>$uid, 'ok'=>(bool)$ok];
        }
    }
}

header('Content-Type: application/json');
echo json_encode($report, JSON_PRETTY_PRINT);

$conn->close();
?>
