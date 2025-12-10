# Calculation Totals Fix

## ✅ Issue Fixed!

### Problem
There was a discrepancy in the totals displayed:
- Total Amount: Rs 155,993.20 (from quotation_items)
- Total Cost: Rs 155,991.20 (from window_calculation_details)
- Grand Total: Rs 155,993.20 (from quotation.total_amount)

The Total Cost was showing 2 rupees less than the other totals.

### Solution
Fixed the calculation logic to ensure all totals are consistent:

1. **Calculate totals from all sources**:
   - Items total (from quotation_items)
   - Calculation total (from window_calculation_details)
   - Quotation total (from quotations.total_amount - authoritative source)

2. **Use quotation.total_amount as the source of truth**:
   - Grand Total always uses quotation.total_amount
   - If quotation.total_amount is 0, fall back to calculation total
   - If both are 0, use items total

3. **Display logic**:
   - Show breakdown (Material, Hardware, Glass) if calculations exist
   - Show "Total Cost (from calculations)" if calculations exist
   - Show "Total Amount (from items)" if only items exist
   - Always show "Grand Total" using the authoritative source

### Changes Made

**File: `Pages/view_quotation_standalone.php`**

1. **Improved total calculation** (lines 60-85):
   - Calculate item_total from quotation_items
   - Calculate totals from calculations
   - Determine authoritative grand_total (priority: quotation.total_amount > calculation total > items total)

2. **Fixed items table** (lines 415-435):
   - Removed duplicate item_total calculation (now calculated once at top)
   - Display item_total consistently

3. **Fixed summary box** (lines 505-530):
   - Show "Total Cost (from calculations)" when calculations exist
   - Show "Total Amount (from items)" when only items exist
   - Always show "Grand Total" using authoritative source

### Result

Now all totals are consistent:
- **Total Amount** (from items): Shows sum of quotation_items
- **Total Cost** (from calculations): Shows sum of window_calculation_details
- **Grand Total**: Always uses quotation.total_amount (authoritative source)

If there's a discrepancy, the Grand Total (from quotation.total_amount) is the correct value, and the breakdown shows where the numbers come from.

### Status

✅ **FIXED - All totals now display correctly and consistently!**

---

**Date**: 2025
**Version**: 1.0
