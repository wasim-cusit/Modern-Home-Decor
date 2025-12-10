<?php
include 'db.php';

$result = mysqli_query($conn, 'SELECT COUNT(*) as count FROM information_schema.columns WHERE table_name = "window_calculation_details"');
$row = mysqli_fetch_assoc($result);
echo 'Number of columns in window_calculation_details: ' . $row['count'] . PHP_EOL;

// Also get the column names
$result2 = mysqli_query($conn, 'SELECT COLUMN_NAME FROM information_schema.columns WHERE table_name = "window_calculation_details" ORDER BY ORDINAL_POSITION');
echo "Column names:\n";
while($row2 = mysqli_fetch_assoc($result2)) {
    echo "- " . $row2['COLUMN_NAME'] . "\n";
}
?>
