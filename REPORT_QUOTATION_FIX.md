# Report Quotation Page Fix

## ✅ Issue Fixed!

### Problem
The `report_quotation` page was showing clients instead of quotations. When users created quotations, they weren't showing up in the report.

### Solution
Created a new dedicated page `Pages/report_quotation.php` that:
- Shows all quotations (not clients)
- Properly filters by company
- Shows correct client information
- Includes search and filter options
- Has pagination
- Shows all quotation details

### Changes Made

1. **Created New File**: `Pages/report_quotation.php`
   - Dedicated quotation listing page
   - Shows quotations with client and company info
   - Proper filtering and search

2. **Updated `index.php`**
   - Changed to use `Pages/report_quotation.php` instead of `Pages/view_quotation.php`

### Features

✅ **Quotation List Display**
- Shows all quotations for selected company
- Displays quotation number, date, client, company, amount
- Shows creation date

✅ **Search & Filters**
- Search by client name
- Search by quotation number
- Filter by date range
- Filter by company

✅ **Actions**
- View quotation (opens standalone view)
- Print quotation
- Delete quotation

✅ **Data Correctness**
- Proper company_id checks
- Correct client information
- All quotations displayed
- Proper pagination

### Access

```
http://localhost/_invoice/index.php?page=report_quotation
```

### Status

✅ **FIXED - Quotations now show correctly!**

---

**Date**: 2025
**Version**: 1.0
