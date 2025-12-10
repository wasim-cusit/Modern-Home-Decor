<?php
/**
 * Script to fix remaining calculator files
 * This will update all calculators to add to quotation session instead of saving directly
 */

$calculators = [
    'fixwindow' => ['type' => 'Fix', 'name' => 'Fix Window'],
    'hungwindow' => ['type' => 'Top Hung', 'name' => 'Top Hung Window'],
    'full_door' => ['type' => 'Full Door', 'name' => 'Full Door'],
    'half_door' => ['type' => 'Half Door', 'name' => 'Half Door'],
    'openable_door' => ['type' => 'Openable Door', 'name' => 'Openable Door'],
    'glass_door' => ['type' => 'Glass Door', 'name' => 'Glass Door']
];

$results = [];

foreach ($calculators as $file => $info) {
    $filePath = "Pages/{$file}.php";
    
    if (!file_exists($filePath)) {
        $results[] = "❌ File not found: $filePath";
        continue;
    }
    
    $content = file_get_contents($filePath);
    $original = $content;
    
    // Fix 1: Update client check
    $content = preg_replace(
        '/if \(!window\.currentClientId\) \{[^}]+alert\([\'"]Please select a client first[\'"]\);/',
        "if (!window.currentClientId || !window.currentCompanyId) {\n          alert('Please select a client and company first. Go to New Calculation page to select.');",
        $content
    );
    
    // Fix 2: Change savePromises to addPromises
    $content = str_replace('let savePromises = [];', 'let addPromises = [];', $content);
    $content = str_replace('savePromises.push', 'addPromises.push', $content);
    $content = str_replace('Promise.all(savePromises)', 'Promise.all(addPromises)', $content);
    
    // Fix 3: Change comment
    $content = str_replace(
        '// Save each calculation directly to the database',
        '// Add each calculation to quotation session (not database)',
        $content
    );
    
    // Fix 4: Find and replace the save logic
    // This is complex - we need to find the pattern where it creates FormData and sends to save_window_calculation.php
    // Pattern: const saveFormData = new FormData(); ... fetch('Pages/save_window_calculation.php'
    
    if (strpos($content, "fetch('Pages/save_window_calculation.php'") !== false) {
        // Find the section from "const saveFormData" to the fetch call
        $pattern = '/(const saveFormData = new FormData\(\);.*?saveFormData\.append\([\'"]action[\'"], [\'"]save_calculation[\'"]\);.*?saveFormData\.append\([\'"]window_type[\'"], [\'"])([^\'"]+)([\'"]\);.*?fetch\([\'"]Pages\/save_window_calculation\.php[\'"],\s*\{[^}]+\}\)\.then\(response => response\.json\(\)\)/s';
        
        if (preg_match($pattern, $content, $matches)) {
            $windowType = $matches[2];
            $windowTypeClean = str_replace(' Window', '', $windowType);
            $windowTypeClean = str_replace(' ', '', $windowTypeClean);
            
            // Create replacement
            $replacement = '// Prepare calculation data for quotation session
          const calculationData = {
            window_type: \'' . $windowTypeClean . '\',
            description: `' . $info['name'] . ' - ${widthFt.toFixed(2)}ft × ${heightFt.toFixed(2)}ft (Qty: ${input.quantity})`,
            amount: grandTotal,
            area: totalArea,
            rate: grandTotal / (totalArea || 1),
            quantity: input.quantity,
            width: widthFt,
            height: heightFt,
            client_id: window.currentClientId,
            company_id: window.currentCompanyId,
            unit: \'Sft\',
            material_cost: totalMaterialCost,
            hardware_cost: totalHardwareCost,
            glass_cost: glassCost,
            total_cost: grandTotal,
            materials: {
              // Material details will be included from calculation
            },
            hardware: {
              items: hardwareItems || {},
              costs: hardwareCosts || {},
              total: totalHardwareCost
            },
            totals: {
              materials: totalMaterialCost,
              hardware: totalHardwareCost,
              glass: glassCost,
              grandTotal: grandTotal
            }
          };
          
          // Add to quotation session via new_calculation.php
          addPromises.push(
            fetch(\'new_calculation.php\', {
              method: \'POST\',
              headers: {
                \'Content-Type\': \'application/x-www-form-urlencoded\',
              },
              body: new URLSearchParams({
                add_to_quotation: true,
                calculation_data: JSON.stringify(calculationData)
              })
            }).then(response => response.json())';
            
            $content = preg_replace($pattern, $replacement, $content);
        }
    }
    
    // Fix 5: Update success message
    $content = str_replace(
        'alert(`All ${successCount} calculations saved successfully!`);',
        'alert(`All ${successCount} calculations added to quotation successfully!`);',
        $content
    );
    
    $content = str_replace(
        'alert(`Saved ${successCount} out of ${results.length} calculations`);',
        'const failedCount = results.length - successCount;\n              alert(`Added ${successCount} out of ${results.length} calculations. ${failedCount} failed.`);',
        $content
    );
    
    // Remove reload and quotation number display
    $content = preg_replace(
        '/\/\/ Show quotation numbers if available.*?window\.location\.reload\(\);/s',
        'if (confirm(\'Calculations added to quotation! Go to quotation page to review and save?\')) {\n                window.location.href = \'index.php?page=quotation\';\n              }',
        $content
    );
    
    // Update error message
    $content = str_replace(
        'alert(\'Error saving calculations: \' + error.message);',
        'alert(\'Error adding calculations to quotation: \' + error.message);',
        $content
    );
    
    $content = str_replace(
        'console.error(\'Save error:\', error);',
        'console.error(\'Add to quotation error:\', error);',
        $content
    );
    
    if ($content !== $original) {
        file_put_contents($filePath, $content);
        $results[] = "✅ Fixed: $filePath";
    } else {
        $results[] = "✓ Already correct or needs manual fix: $filePath";
    }
}

echo "<h2>Calculator Fix Results</h2>";
echo "<pre>";
foreach ($results as $result) {
    echo $result . "\n";
}
echo "</pre>";
echo "<p><strong>Note:</strong> Some files may need manual review. Please test each calculator after fixes.</p>";
?>
