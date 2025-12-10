# Calculator Fixes - Complete Guide

## Issues Found

### Problem 1: Calculators Saving Directly to Database
- **Issue**: When "Add to Quotation" is clicked, calculators were saving directly to database, creating quotations immediately
- **Expected**: Calculators should add to session first, then save when quotation is saved
- **Status**: ✅ FIXED

### Problem 2: Quotation Save Not Creating Calculation Records
- **Issue**: Quotation save was trying to UPDATE non-existent records in `window_calculation_details`
- **Expected**: Should INSERT new calculation records when quotation is saved
- **Status**: ✅ FIXED

## Files Fixed

### 1. `Pages/2pslwindow.php` ✅
- Changed from saving to database → adding to session
- Updated to send data to `new_calculation.php` instead of `save_window_calculation.php`
- Fixed data format to match session structure

### 2. `Pages/3pslwindow.php` ✅
- Same fixes as 2pslwindow.php
- Updated calculation data structure

### 3. `Pages/quotations.php` ✅
- Changed from UPDATE to INSERT for `window_calculation_details`
- Now properly creates calculation records when quotation is saved
- Fixed to handle all calculation data from session

## Remaining Calculators to Fix

The following calculators still need the same fix:
- `Pages/fixwindow.php`
- `Pages/hungwindow.php`
- `Pages/full_door.php`
- `Pages/half_door.php`
- `Pages/openable_door.php`
- `Pages/glass_door.php`

## How to Fix Remaining Calculators

For each calculator file, find the "Add to Quotation" button click handler and:

1. **Change the check:**
   ```javascript
   // OLD:
   if (!window.currentClientId) {
     alert('Please select a client first');
     return;
   }
   
   // NEW:
   if (!window.currentClientId || !window.currentCompanyId) {
     alert('Please select a client and company first. Go to New Calculation page to select.');
     return;
   }
   ```

2. **Change variable name:**
   ```javascript
   // OLD:
   let savePromises = [];
   
   // NEW:
   let addPromises = [];
   ```

3. **Replace the save logic:**
   Instead of:
   ```javascript
   const saveFormData = new FormData();
   saveFormData.append('action', 'save_calculation');
   // ... all the fields ...
   savePromises.push(
     fetch('Pages/save_window_calculation.php', {
       method: 'POST',
       body: saveFormData
     }).then(response => response.json())
   );
   ```
   
   Use:
   ```javascript
   const calculationData = {
     window_type: 'WindowType', // e.g., 'Fix', 'Top Hung', 'Full Door', etc.
     description: `Window Type - ${widthFt.toFixed(2)}ft × ${heightFt.toFixed(2)}ft (Qty: ${input.quantity})`,
     amount: grandTotal,
     area: totalArea,
     rate: grandTotal / (totalArea || 1),
     quantity: input.quantity,
     width: widthFt,
     height: heightFt,
     client_id: window.currentClientId,
     company_id: window.currentCompanyId,
     unit: 'Sft',
     material_cost: totalMaterialCost,
     hardware_cost: totalHardwareCost,
     glass_cost: glassCost,
     total_cost: grandTotal,
     materials: { /* material details */ },
     hardware: { /* hardware details */ },
     totals: { /* totals */ }
   };
   
   addPromises.push(
     fetch('new_calculation.php', {
       method: 'POST',
       headers: {
         'Content-Type': 'application/x-www-form-urlencoded',
       },
       body: new URLSearchParams({
         add_to_quotation: true,
         calculation_data: JSON.stringify(calculationData)
       })
     }).then(response => response.json())
   );
   ```

4. **Update the Promise.all:**
   ```javascript
   // OLD:
   Promise.all(savePromises)
     .then(results => {
       alert(`All ${results.length} calculations saved successfully!`);
       window.location.reload();
     });
   
   // NEW:
   Promise.all(addPromises)
     .then(results => {
       const successCount = results.filter(r => r.success).length;
       if (successCount === results.length) {
         alert(`All ${successCount} calculations added to quotation successfully!`);
         if (confirm('Calculations added to quotation! Go to quotation page to review and save?')) {
           window.location.href = 'index.php?page=quotation';
         }
       } else {
         alert(`Added ${successCount} out of ${results.length} calculations.`);
       }
     });
   ```

## Testing

After fixing calculators, test:

1. ✅ Go to New Calculation page
2. ✅ Select company, product type, sub-type, and client
3. ✅ Calculator loads
4. ✅ Enter dimensions and calculate
5. ✅ Click "Add to Quotation"
6. ✅ Should show success message
7. ✅ Go to quotation page
8. ✅ Verify items are in quotation
9. ✅ Save quotation
10. ✅ Verify data is saved to database correctly
11. ✅ Check `window_calculation_details` table has records
12. ✅ Check `quotation_items` table has records
13. ✅ Check `quotations` table has record

## Current Status

- ✅ 2PSL Window Calculator - FIXED
- ✅ 3PSL Window Calculator - FIXED
- ✅ Quotation Save Process - FIXED
- ⚠️ Fix Window Calculator - NEEDS FIX
- ⚠️ Top Hung Window Calculator - NEEDS FIX
- ⚠️ Full Door Calculator - NEEDS FIX
- ⚠️ Half Door Calculator - NEEDS FIX
- ⚠️ Openable Door Calculator - NEEDS FIX
- ⚠️ Glass Door Calculator - NEEDS FIX

## Quick Fix Script

Run this to see which calculators still need fixing:
```bash
grep -l "save_window_calculation.php" Pages/*.php
```

Any file that shows up needs to be fixed.
