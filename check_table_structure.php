<?php
include 'db.php';

echo "=== WINDOW_CALCULATION_DETAILS TABLE STRUCTURE ===\n";
$result = mysqli_query($conn, 'SHOW CREATE TABLE window_calculation_details');
$row = mysqli_fetch_assoc($result);
echo $row['Create Table'] . "\n";

echo "\n=== COUNTING UNIQUE COLUMNS ===\n";
$result2 = mysqli_query($conn, 'SELECT DISTINCT COLUMN_NAME FROM information_schema.columns WHERE table_name = "window_calculation_details" ORDER BY ORDINAL_POSITION');
$columns = [];
while($row2 = mysqli_fetch_assoc($result2)) {
    $columns[] = $row2['COLUMN_NAME'];
}
echo "Unique columns count: " . count($columns) . "\n";
echo "Columns: " . implode(', ', $columns) . "\n";
?>
