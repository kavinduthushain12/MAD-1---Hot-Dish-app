<?php
/**
 * Scan Flutter assets folder and insert missing menu_items records.
 * Usage:
 *  - Preview only: open in browser http://localhost/MAD%201%20Mobile%20App/api/sync_assets_to_db.php
 *  - Apply inserts: add ?apply=1 to execute inserts.
 *
 * Note: This script uses simple heuristics to derive name/category/price from filenames.
 * Review generated inserts before applying.
 */

include 'db_connect.php';

// relative path from api/ to flutter assets folder
$assetsDir = __DIR__ . '/../hot_dish_mobile_app/assets';

function humanizeFileName($file) {
    $name = pathinfo($file, PATHINFO_FILENAME);
    // remove numeric prefixes and underscores/hyphens
    $name = preg_replace('/^[0-9_\-]+/', '', $name);
    $name = str_replace(['-', '_'], ' ', $name);
    $name = trim($name);
    $name = preg_replace('/\s+/', ' ', $name);
    return ucwords($name);
}

function guessCategory($file) {
    $f = strtolower($file);
    if (strpos($f, 'juice') !== false) return 'beverages';
    if (strpos($f, 'devilled') !== false || strpos($f, 'devil') !== false) return 'devilled';
    if (strpos($f, 'noodle') !== false) return 'noodles';
    if (strpos($f, 'fried') !== false || strpos($f, 'kottu') !== false) return 'fried-rice';
    if (strpos($f, 'rice') !== false || strpos($f, 'curry') !== false) return 'rice-curry';
    if (strpos($f, 'pasta') !== false) return 'pasta';
    if (strpos($f, 'vegetable') !== false || strpos($f, 'veggie') !== false) return 'veggie';
    return 'uncategorised';
}

// Collect asset image files
$files = [];
if (is_dir($assetsDir)) {
    $dir = new DirectoryIterator($assetsDir);
    foreach ($dir as $fileinfo) {
        if ($fileinfo->isFile()) {
            $ext = strtolower(pathinfo($fileinfo->getFilename(), PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg','jpeg','png','webp'])) {
                $files[] = $fileinfo->getFilename();
            }
        }
    }
} else {
    echo json_encode(['success'=>false,'message'=>'Assets directory not found: '.$assetsDir]);
    exit;
}

// Get existing images from DB
$existing = [];
$res = $conn->query("SELECT image FROM menu_items");
if ($res) {
    while ($r = $res->fetch_assoc()) {
        $existing[] = $r['image'];
    }
}

$missing = array_values(array_filter($files, function($f) use ($existing) {
    return !in_array($f, $existing) && !in_array('assets/'.$f, $existing);
}));

$apply = isset($_GET['apply']) && $_GET['apply'] == '1';

$report = ['found_assets'=>count($files), 'existing_count'=>count($existing), 'missing_count'=>count($missing), 'missing'=>[]];

foreach ($missing as $fname) {
    $name = humanizeFileName($fname);
    $category = guessCategory($fname);
    // price heuristics
    if (strpos(strtolower($fname),'juice') !== false) {
        $price = 350.00;
    } else if (strpos(strtolower($fname),'cheese') !== false) {
        $price = 900.00;
    } else {
        $price = 1150.00; // default
    }

    $imageValue = $fname; // store filename only (menu.php already returns filename)

    $report['missing'][] = [
        'name' => $name,
        'category' => $category,
        'price' => $price,
        'image' => $imageValue,
    ];

    if ($apply) {
        $stmt = $conn->prepare("INSERT INTO menu_items (name, description, price, category, image) VALUES (?, ?, ?, ?, ?)");
        $desc = '';
        $stmt->bind_param('ssdss', $name, $desc, $price, $category, $imageValue);
        $ok = $stmt->execute();
        $stmt->close();
        $report['applied'][] = ['image'=>$imageValue, 'ok'=>$ok];
    }
}

echo json_encode($report, JSON_PRETTY_PRINT);

$conn->close();
?>
