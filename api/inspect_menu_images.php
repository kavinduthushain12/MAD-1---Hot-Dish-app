<?php
/**
 * Inspect menu_items.image values and check corresponding asset file existence.
 * Outputs JSON with rows and fileExists flag.
 */
include 'db_connect.php';

$assetsDir = __DIR__ . '/../hot_dish_mobile_app/assets/';

$res = $conn->query("SELECT item_id, name, category, image FROM menu_items ORDER BY item_id");
$out = [];
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $img = $row['image'];
        // Normalize possible leading 'assets/'
        $filename = preg_replace('#^assets/#', '', $img);
        $filepath = $assetsDir . $filename;
        $exists = file_exists($filepath);
        $out[] = [
            'item_id' => $row['item_id'],
            'name' => $row['name'],
            'category' => $row['category'],
            'image_field' => $img,
            'filename_checked' => $filename,
            'file_path' => $filepath,
            'file_exists' => $exists,
        ];
    }
}

header('Content-Type: application/json');
echo json_encode($out, JSON_PRETTY_PRINT);

$conn->close();
?>
