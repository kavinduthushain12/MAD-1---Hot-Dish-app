<?php
include 'db_connect.php';

$sql = "SHOW TABLES";
$result = $conn->query($sql);

if ($result->num_rows > 0) {
    while($row = $result->fetch_array()) {
        echo $row[0] . "\n";
    }
} else {
    echo "No tables found";
}
$conn->close();
?>
