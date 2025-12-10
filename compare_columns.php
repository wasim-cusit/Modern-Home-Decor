<?php
include 'db.php';

// Get actual table columns
$result = mysqli_query($conn, 'SELECT COLUMN_NAME FROM information_schema.columns WHERE table_name = "window_calculation_details" AND COLUMN_NAME NOT IN ("id", "created_at", "updated_at") ORDER BY ORDINAL_POSITION');
$actual_columns = [];
while($row = mysqli_fetch_assoc($result)) {
    $actual_columns[] = $row['COLUMN_NAME'];
}

// Current INSERT columns
$insert_columns = [
    'calculation_id', 'quotation_id', 'quotation_number', 'client_id', 'company_id', 'window_type',
    'height', 'width', 'quantity', 'total_area',
    'frame_length', 'sash_length', 'net_sash_length', 'beading_length', 'interlock_length',
    'steel_quantity', 'net_area', 'net_rubber_quantity', 'burshi_length',
    'locks', 'dummy', 'boofer', 'stopper', 'double_wheel', 'net_wheel',
    'sada_screw', 'fitting_screw', 'self_screw', 'rawal_plug', 'silicon_white', 'hole_caps', 'water_caps',
    'material_cost', 'hardware_cost', 'glass_cost', 'total_cost',
    'frame_cost', 'sash_cost', 'net_sash_cost', 'beading_cost', 'interlock_cost',
    'steel_cost', 'net_cost', 'net_rubber_cost', 'burshi_cost',
    'locks_cost', 'dummy_cost', 'boofer_cost', 'stopper_cost', 'double_wheel_cost', 'net_wheel_cost',
    'sada_screw_cost', 'fitting_screw_cost', 'self_screw_cost', 'rawal_plug_cost', 'silicon_white_cost', 'hole_caps_cost', 'water_caps_cost'
];

echo "Actual table columns count: " . count($actual_columns) . "\n";
echo "INSERT columns count: " . count($insert_columns) . "\n\n";

echo "Missing columns:\n";
$missing = array_diff($actual_columns, $insert_columns);
foreach($missing as $col) {
    echo "- $col\n";
}

echo "\nExtra columns in INSERT:\n";
$extra = array_diff($insert_columns, $actual_columns);
foreach($extra as $col) {
    echo "- $col\n";
}
?>
