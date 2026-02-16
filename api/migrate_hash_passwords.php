<?php
/**
 * Migrate existing plaintext passwords to secure hashed passwords.
 * Usage:
 *  - Dry run (preview): http://localhost/MAD%201%20Mobile%20App/api/migrate_hash_passwords.php
 *  - Apply via browser: add ?apply=1
 *  - Apply via CLI: php migrate_hash_passwords.php --apply
 */

include 'db_connect.php';

$apply = false;
// support GET param
if (isset($_GET['apply']) && $_GET['apply'] == '1') $apply = true;
// support CLI arg
if (PHP_SAPI === 'cli') {
    global $argv;
    if (in_array('--apply', $argv)) $apply = true;
}

$res = $conn->query("SELECT user_id, password FROM users");
$to_update = [];
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $uid = $row['user_id'];
        $pwd = $row['password'];
        $info = password_get_info($pwd);
        // password_get_info returns ['algo' => 0] for non-hashed strings
        if ($info['algo'] === 0) {
            $to_update[] = ['user_id' => $uid, 'password' => $pwd];
        }
    }
}

$report = ['found_plain' => count($to_update), 'updated' => []];

foreach ($to_update as $u) {
    $newHash = password_hash($u['password'], PASSWORD_DEFAULT);
    if ($apply) {
        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE user_id = ?");
        $stmt->bind_param('si', $newHash, $u['user_id']);
        $ok = $stmt->execute();
        $stmt->close();
        $report['updated'][] = ['user_id' => $u['user_id'], 'ok' => (bool)$ok];
    } else {
        $report['updated'][] = ['user_id' => $u['user_id'], 'ok' => false];
    }
}

header('Content-Type: application/json');
echo json_encode($report, JSON_PRETTY_PRINT);

$conn->close();
?>
