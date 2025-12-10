# View Quotation Standalone Page

## ✅ New Standalone Quotation View Page Created!

### File Created
- `Pages/view_quotation_standalone.php` - Complete standalone quotation view page

### Features

1. **Complete Data Display** ✅
   - Shows all quotation details
   - Shows client information correctly
   - Shows company information
   - Shows all quotation items
   - Shows all calculation details
   - Shows summary totals

2. **Proper Data Validation** ✅
   - Validates quotation_id
   - Checks company_id matching
   - Ensures client belongs to company
   - Handles missing data gracefully

3. **Beautiful UI** ✅
   - Modern, clean design
   - Responsive layout
   - Print-friendly
   - Professional appearance

4. **Complete Information** ✅
   - Quotation header with logo
   - Client details card
   - Quotation details card
   - Items table
   - Calculation cards (one per window/door)
   - Summary box with totals
   - Notes and terms (if available)

### Usage

Access the page directly:
```
http://localhost/_invoice/Pages/view_quotation_standalone.php?quotation_id=138
```

Or from invoice report:
- Click "View Calculation" button
- Opens in new tab

### What It Shows

1. **Header Section**
   - Company logo and name
   - Quotation number
   - Date and creation time

2. **Info Cards**
   - Client: Name, Phone, Address
   - Quotation: Number, Date, Status, Window Types

3. **Quotation Items Table**
   - All items with description, unit, area, rate, quantity, amount
   - Total amount

4. **Calculation Details**
   - One card per window/door calculation
   - Shows all calculation fields
   - Material, hardware, glass costs
   - Total cost per calculation

5. **Summary Box**
   - Total Material Cost
   - Total Hardware Cost
   - Total Glass Cost
   - Grand Total

6. **Notes & Terms** (if available)
   - Notes section
   - Terms & Conditions section

7. **Action Buttons**
   - Print Quotation
   - Back to Invoices
   - Back to Quotations

### Data Correctness

✅ All queries use proper company_id checks
✅ Client data is correctly retrieved
✅ Quotation data is correctly retrieved
✅ Calculation data is correctly retrieved
✅ All totals are correctly calculated
✅ No missing data

### Status

✅ **Standalone page created and ready to use!**

---

**Date**: 2025
**Version**: 1.0
