<?php
include 'db.php';

echo "=== ACTUAL TABLE COLUMNS ===\n";
$result = mysqli_query($conn, 'SELECT COLUMN_NAME FROM information_schema.columns WHERE table_name = "window_calculation_details" ORDER BY ORDINAL_POSITION');
$columns = [];
while($row = mysqli_fetch_assoc($result)) {
    $columns[] = $row['COLUMN_NAME'];
}

echo "Total columns: " . count($columns) . "\n";
echo "Columns:\n";
foreach($columns as $i => $col) {
    echo ($i+1) . ". $col\n";
}

echo "\n=== UNIQUE COLUMNS ===\n";
$unique_columns = array_unique($columns);
echo "Unique columns count: " . count($unique_columns) . "\n";
echo "Unique columns:\n";
foreach($unique_columns as $i => $col) {
    echo ($i+1) . ". $col\n";
}
?>
