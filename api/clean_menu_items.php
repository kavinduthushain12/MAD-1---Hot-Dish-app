<?php
/**
 * Preview and clean non-food menu_items entries.
 * - Preview mode (default): shows candidates
 * - Apply mode: ?apply=1 will perform deletions/updates
 */
include 'db_connect.php';

$apply = isset($_GET['apply']) && $_GET['apply'] == '1';

// Blacklist of names (non-food) to delete
$blacklist = [
    'Screenshot 2026 02 12 224734',
    'About Us',
    'Home Bg New',
    'Home Bg',
    'Logo',
    'Manager',
    'Head Chef',
    'Sous Chef'
];

// Mapping to correct categories for known items
$categoryMap = [
    'Nasi Goreng' => 'noodles',
];

$rows = [];
$res = $conn->query("SELECT item_id, name, category, image FROM menu_items ORDER BY item_id");
if ($res) {
    while ($r = $res->fetch_assoc()) {
        $action = null;
        if (in_array($r['name'], $blacklist)) {
            $action = 'delete';
        } elseif (array_key_exists($r['name'], $categoryMap) && $r['category'] !== $categoryMap[$r['name']]) {
            $action = 'update_category_to_' . $categoryMap[$r['name']];
        }
        if ($action !== null) {
            $rows[] = ['item_id'=>$r['item_id'],'name'=>$r['name'],'category'=>$r['category'],'image'=>$r['image'],'action'=>$action];
        }
    }
}

$report = ['preview_count'=>count($rows),'rows'=>$rows];

if ($apply && count($rows) > 0) {
    foreach ($rows as $row) {
        if ($row['action'] === 'delete') {
            $stmt = $conn->prepare("DELETE FROM menu_items WHERE item_id = ?");
            $stmt->bind_param('i', $row['item_id']);
            $stmt->execute();
            $stmt->close();
            $report['applied'][] = ['item_id'=>$row['item_id'],'action'=>'deleted'];
        } elseif (strpos($row['action'],'update_category_to_') === 0) {
            $newCat = substr($row['action'], strlen('update_category_to_'));
            $stmt = $conn->prepare("UPDATE menu_items SET category = ? WHERE item_id = ?");
            $stmt->bind_param('si', $newCat, $row['item_id']);
            $stmt->execute();
            $stmt->close();
            $report['applied'][] = ['item_id'=>$row['item_id'],'action'=>'updated_category','new'=>$newCat];
        }
    }
}

header('Content-Type: application/json');
echo json_encode($report, JSON_PRETTY_PRINT);

$conn->close();
?>
