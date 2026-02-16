<?php
include 'db_connect.php';

function describeTable($tablename, $conn) {
    echo "Table: " . $tablename . "\n";
    $result = $conn->query("DESCRIBE " . $tablename);
    while($row = $result->fetch_assoc()) {
        echo $row['Field'] . " - " . $row['Type'] . "\n";
    }
    echo "\n";
}

describeTable('users', $conn);
describeTable('menu_items', $conn);
describeTable('cart_items', $conn);

$conn->close();
?>
