<?php
// Count columns in the INSERT statement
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

echo "Number of columns in INSERT: " . count($insert_columns) . "\n";
echo "Columns: " . implode(', ', $insert_columns) . "\n";

// Count placeholders in VALUES
$placeholders = str_repeat('?, ', count($insert_columns) - 1) . '?';
$placeholder_count = substr_count($placeholders, '?');
echo "Number of placeholders: " . $placeholder_count . "\n";
echo "Placeholders: " . $placeholders . "\n";
?>
