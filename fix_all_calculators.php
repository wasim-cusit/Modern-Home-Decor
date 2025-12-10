<?php
/**
 * Script to fix all calculator files
 * This updates all calculators to add to quotation session instead of saving directly to database
 */

$calculatorFiles = [
    'Pages/3pslwindow.php',
    'Pages/fixwindow.php',
    'Pages/hungwindow.php',
    'Pages/full_door.php',
    'Pages/half_door.php',
    'Pages/openable_door.php',
    'Pages/glass_door.php'
];

$fixes = [];

foreach ($calculatorFiles as $file) {
    if (!file_exists($file)) {
        $fixes[] = "❌ File not found: $file";
        continue;
    }
    
    $content = file_get_contents($file);
    $originalContent = $content;
    
    // Fix 1: Change "Save each calculation directly to the database" comment
    $content = str_replace(
        '// Save each calculation directly to the database',
        '// Add each calculation to quotation session (not database)',
        $content
    );
    
    // Fix 2: Change savePromises to addPromises
    $content = str_replace('let savePromises = [];', 'let addPromises = [];', $content);
    $content = str_replace('savePromises.push', 'addPromises.push', $content);
    $content = str_replace('Promise.all(savePromises)', 'Promise.all(addPromises)', $content);
    
    // Fix 3: Update client check message
    $content = str_replace(
        "if (!window.currentClientId) {\n          alert('Please select a client first');",
        "if (!window.currentClientId || !window.currentCompanyId) {\n          alert('Please select a client and company first. Go to New Calculation page to select.');",
        $content
    );
    
    // Fix 4: Replace the save logic with add to quotation logic
    // This is a complex replacement - we need to find the pattern and replace it
    // Pattern: fetch('Pages/save_window_calculation.php' with action: 'save_calculation'
    
    // Check if file needs fixing (has the old save logic)
    if (strpos($content, "fetch('Pages/save_window_calculation.php'") !== false || 
        strpos($content, 'saveFormData.append(\'action\', \'save_calculation\')') !== false) {
        
        // This file needs the full fix - we'll need to do it manually for each
        $fixes[] = "⚠️ File needs manual fix: $file (complex replacement required)";
        continue;
    }
    
    if ($content !== $originalContent) {
        file_put_contents($file, $content);
        $fixes[] = "✅ Fixed: $file";
    } else {
        $fixes[] = "✓ Already correct: $file";
    }
}

echo "<h2>Calculator Fix Results</h2>";
echo "<pre>";
foreach ($fixes as $fix) {
    echo $fix . "\n";
}
echo "</pre>";
echo "<p><strong>Note:</strong> Some files may need manual fixes. Please check each calculator file.</p>";
?>
