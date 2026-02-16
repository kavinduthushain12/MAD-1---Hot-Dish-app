<?php
include 'db_connect.php';

$sql = "SELECT item_id as id, name, description, price, image, category FROM menu_items";
$result = $conn->query($sql);

$menu = [];

// Simple keyword->category hints for items missing a category
$categoryHints = [
    'burger' => 'Burgers',
    'pizza' => 'Pizza',
    'rice' => 'Rice & Noodles',
    'noodle' => 'Rice & Noodles',
    'fried' => 'Hot Dishes',
    'chicken' => 'Hot Dishes',
    'beef' => 'Hot Dishes',
    'veg' => 'Vegetarian',
    'salad' => 'Salads',
    'drink' => 'Drinks',
    'juice' => 'Drinks',
    'cake' => 'Dessert',
    'ice' => 'Dessert',
    'kebab' => 'Grill',
    'shawarma' => 'Grill',
];

if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        // Ensure description exists
        $desc = trim((string)$row['description']);
        if ($desc === '') {
            $desc = "Delicious " . $row['name'] . " prepared fresh to order.";
            // persist description back to DB when missing
            $updDesc = $conn->prepare("UPDATE menu_items SET description = ? WHERE item_id = ?");
            if ($updDesc) {
                $updDesc->bind_param("si", $desc, $row['id']);
                @$updDesc->execute();
                $updDesc->close();
            }
        }

        // Ensure category exists, infer from name when empty
        $cat = trim((string)$row['category']);
        if ($cat === '') {
            $lower = strtolower($row['name']);
            $found = '';
            foreach ($categoryHints as $kw => $hint) {
                if (strpos($lower, $kw) !== false) {
                    $found = $hint;
                    break;
                }
            }
            if ($found === '') {
                $found = 'Others';
            }
            $cat = $found;
            // Optionally persist inferred category back to DB
            $update = $conn->prepare("UPDATE menu_items SET category = ? WHERE item_id = ?");
            if ($update) {
                $update->bind_param("si", $cat, $row['id']);
                @$update->execute();
                $update->close();
            }
        }

        $menu[] = [
            'id' => $row['id'],
            'name' => $row['name'],
            'description' => $desc,
            'price' => $row['price'],
            'image' => $row['image'],
            'category' => $cat,
        ];
    }
}

echo json_encode($menu);

$conn->close();
?>
