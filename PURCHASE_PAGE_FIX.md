# Purchase Page Fix

## ✅ Issues Fixed!

### Problems Found
1. **No company_id filtering**: All queries fetched all suppliers and purchases regardless of company
2. **Missing company_id in save operations**: Purchases were saved without company_id
3. **No company selection UI**: Users couldn't select which company to work with
4. **Cross-company data leakage**: Suppliers and purchases from all companies were visible

### Solutions Implemented

1. **Added Company Selection UI** (`purchase.php`):
   - Added company dropdown at the top of the page
   - Allows users to select which company to work with
   - Updates session when changed

2. **Added Company Filtering to All Queries**:
   - `get_suppliers`: Now filters by company_id if column exists
   - `get_purchases`: Now filters by company_id if column exists
   - `get_invoice_no`: Now generates invoice numbers per company
   - `save`: Now saves purchases with company_id if column exists
   - `search` (suppliers): Now filters by company_id

3. **Backward Compatibility**:
   - All queries check if `company_id` column exists before using it
   - Falls back to old behavior if column doesn't exist
   - Works with both old and new database structures

### Files Modified

1. ✅ **`purchase.php`**
   - Added company selection dropdown
   - Added JavaScript function to set company

2. ✅ **`ajax/purchase_ajax.php`**
   - Added company_id detection and filtering
   - Updated all queries to filter by company
   - Added company_id to purchase saves

3. ✅ **`ajax/supplier_ajax.php`**
   - Added company_id detection and filtering
   - Updated all queries to filter by company
   - Added company_id to supplier saves

### Database Requirements

**Note**: For full functionality, the following columns should exist:
- `suppliers.company_id` (INT, foreign key to companies.id)
- `purchases.company_id` (INT, foreign key to companies.id)

If these columns don't exist, the system will work but won't filter by company. The code checks for column existence and adapts accordingly.

### Status

✅ **FIXED - Purchase page now properly filters by company!**

- ✅ Company selection UI added
- ✅ All queries filter by company_id
- ✅ Purchases saved with company_id
- ✅ Suppliers filtered by company_id
- ✅ Backward compatible with old database structure

---

**Date**: 2025
**Version**: 1.0
