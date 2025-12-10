# Calculation Test Guide

## Overview
This document explains the comprehensive test file (`test_all_calculations.php`) that validates all calculation functionality in the project.

## Test File Location
`test_all_calculations.php` - Run this file in your browser to see all test results.

## What the Test File Checks

### 1. Database Connection ✅
- Verifies database connection is working
- Checks connection parameters

### 2. Required Tables ✅
Tests for existence of all required database tables:
- `quotations` - Main quotation records
- `quotation_items` - Line items in quotations
- `window_calculation_details` - Detailed calculation data
- `clients` - Client information
- `companies` - Company information
- `materials` - Material pricing data
- `hardware` - Hardware pricing data

### 3. Calculator Files ✅
Verifies all 8 calculator files exist:
- `Pages/2pslwindow.php` - 2 Panel Sliding Window
- `Pages/3pslwindow.php` - 3 Panel Sliding Window
- `Pages/fixwindow.php` - Fixed Window
- `Pages/hungwindow.php` - Top Hung Window
- `Pages/full_door.php` - Full Door
- `Pages/half_door.php` - Half Door
- `Pages/openable_door.php` - Openable Door
- `Pages/glass_door.php` - Glass Door

### 4. Database Schema ✅
Checks that `window_calculation_details` table has all required columns:
- Basic fields: `id`, `client_id`, `company_id`, `window_type`, `quotation_id`, `quotation_number`
- Dimension fields: `height`, `width`, `quantity`, `total_area`
- Cost fields: `material_cost`, `hardware_cost`, `glass_cost`, `total_cost`
- Detailed material fields: `frame_length`, `sash_length`, `net_sash_length`, etc.
- Detailed hardware fields: `locks`, `dummy`, `boofer`, etc.

### 5. Calculation Data Structure ✅
Tests calculation logic for all 8 calculator types:
- Area calculation: `height × width × quantity`
- Material cost calculations
- Hardware cost calculations
- Glass cost calculations (where applicable)
- Total cost: `material_cost + hardware_cost + glass_cost`

### 6. Sample Quotation Data Integrity ✅
For recent quotations, checks:
- All required fields are present
- Total amount matches sum of items/calculations
- Window types field is populated correctly
- Links between quotations and items/calculations are valid

### 7. Calculation Details Integrity ✅
For recent calculations, verifies:
- All required fields are present
- Area calculation is correct: `height × width × quantity`
- Total cost calculation is correct: `material_cost + hardware_cost + glass_cost`
- Calculations are properly linked to quotations

### 8. Session Management ✅
- Verifies session is active
- Checks session ID

### 9. Materials and Hardware Data ✅
- Checks if materials exist in database
- Checks if hardware items exist in database
- Warns if no pricing data is available

### 10. Orphaned Records ✅
Checks for:
- Calculations linked to non-existent quotations
- Items linked to non-existent quotations
- Data integrity issues

## How to Run the Tests

1. **Access the test file:**
   ```
   http://localhost/_invoice/test_all_calculations.php
   ```

2. **View Results:**
   - Green (PASS) - Test passed successfully
   - Red (FAIL) - Test failed, needs attention
   - Yellow (WARNING) - Test passed but with warnings

3. **Filter Results:**
   - Click buttons to filter by status (All, Passed, Failed, Warnings)

## Test Results Interpretation

### ✅ PASS
- Everything is working correctly
- No action needed

### ❌ FAIL
- Critical issue found
- System may not work correctly
- **Action Required:** Fix the issue immediately

### ⚠️ WARNING
- Non-critical issue
- System works but may have data inconsistencies
- **Action Recommended:** Review and fix when possible

## Common Issues and Fixes

### Issue: Missing Calculator Files
**Fix:** Ensure all calculator files exist in the `Pages/` directory

### Issue: Missing Database Columns
**Fix:** Run database migration scripts or check schema

### Issue: Calculation Total Mismatch
**Fix:** Check calculation formulas in calculator files
- Verify: `total_cost = material_cost + hardware_cost + glass_cost`

### Issue: Area Calculation Wrong
**Fix:** Verify area calculation: `area = height × width × quantity`

### Issue: Orphaned Records
**Fix:** Clean up orphaned records:
```sql
DELETE FROM window_calculation_details 
WHERE quotation_id IS NOT NULL 
AND quotation_id NOT IN (SELECT id FROM quotations);
```

### Issue: Missing Materials/Hardware
**Fix:** Add materials and hardware items through the settings pages

## Calculation Flow Verification

The test verifies the complete calculation flow:

1. **Calculator Input** → User enters dimensions
2. **Calculation** → JavaScript calculates costs
3. **Session Storage** → Data added to `$_SESSION['quotation_items']`
4. **Quotation Save** → Data saved to database
5. **Database Storage** → 
   - `quotations` table (main record)
   - `quotation_items` table (line items)
   - `window_calculation_details` table (detailed calculations)
6. **Display** → Data retrieved and displayed correctly

## Expected Calculation Structure

Each calculation should have:

```javascript
{
  window_type: '2PSL',           // Window type identifier
  description: '2PSL Window...',  // Human-readable description
  amount: 15000.00,              // Total cost
  area: 20.00,                   // Total area in sqft
  rate: 750.00,                  // Rate per sqft
  quantity: 1,                   // Quantity
  width: 4.0,                    // Width in feet
  height: 5.0,                   // Height in feet
  client_id: 1,                  // Client ID
  company_id: 1,                 // Company ID
  unit: 'Sft',                   // Unit of measurement
  material_cost: 8000.00,        // Total material cost
  hardware_cost: 4000.00,        // Total hardware cost
  glass_cost: 3000.00,           // Total glass cost
  total_cost: 15000.00,          // Grand total
  materials: {                   // Detailed material breakdown
    frame: { length: 18, cost: 2000 },
    sash: { length: 27, cost: 3000 },
    // ... more materials
  },
  hardware: {                    // Detailed hardware breakdown
    items: {
      'Locks': 1,
      'Dummy': 2,
      // ... more hardware
    },
    costs: {
      'Locks': 500,
      'Dummy': 300,
      // ... more costs
    }
  }
}
```

## Regular Testing Recommendations

1. **Run tests after:**
   - Database schema changes
   - Calculator code updates
   - Adding new calculator types
   - Major code refactoring

2. **Before deployment:**
   - Run all tests
   - Fix all FAILED tests
   - Review all WARNINGS
   - Verify calculations manually

3. **Weekly checks:**
   - Run tests to catch data integrity issues
   - Check for orphaned records
   - Verify calculation accuracy

## Support

If tests fail:
1. Check the error message in the test result
2. Review the related code section
3. Check database schema
4. Verify calculation formulas
5. Check session management

## Test Coverage

The test file covers:
- ✅ Database structure
- ✅ File existence
- ✅ Data integrity
- ✅ Calculation accuracy
- ✅ Data relationships
- ✅ Session management
- ⚠️ Manual testing still required for:
  - UI functionality
  - User interactions
  - Print functionality
  - Real-time calculations in browser

## Next Steps

After running tests:
1. Fix all FAILED tests
2. Address WARNINGS
3. Manually test each calculator
4. Verify data display in quotation views
5. Test print functionality
6. Verify window types display correctly
