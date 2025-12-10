<?php
include 'db.php';

echo "=== QUOTATIONS TABLE SCHEMA ===\n";
$result = mysqli_query($conn, 'DESCRIBE quotations');
while($row = mysqli_fetch_assoc($result)) {
    echo $row['Field'] . ' - ' . $row['Type'] . "\n";
}

echo "\n=== WINDOW_CALCULATION_DETAILS TABLE SCHEMA ===\n";
$result2 = mysqli_query($conn, 'DESCRIBE window_calculation_details');
while($row2 = mysqli_fetch_assoc($result2)) {
    echo $row2['Field'] . ' - ' . $row2['Type'] . "\n";
}

echo "\n=== SAMPLE QUOTATION RECORD ===\n";
$result3 = mysqli_query($conn, 'SELECT * FROM quotations LIMIT 1');
$row3 = mysqli_fetch_assoc($result3);
if ($row3) {
    foreach($row3 as $key => $value) {
        echo "$key: $value\n";
    }
}

echo "\n=== SAMPLE CALCULATION RECORD ===\n";
$result4 = mysqli_query($conn, 'SELECT * FROM window_calculation_details LIMIT 1');
$row4 = mysqli_fetch_assoc($result4);
if ($row4) {
    foreach($row4 as $key => $value) {
        echo "$key: $value\n";
    }
}
?>
