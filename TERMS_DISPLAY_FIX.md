# Terms & Conditions Display Fix

## ✅ Issue Fixed!

### Problem
The payment terms and general conditions were displaying with literal escape sequences like `\r\n` and `\'` instead of being properly formatted with line breaks and readable text.

**Example of the issue:**
```
Payment Terms:\r\n- Advance: 80%\r\n- After Delivery of Frames: 15%\r\n...
```

### Solution
Updated both `Pages/view_quotation_standalone.php` and `Pages/quotations.php` to properly process and display the terms and notes by:

1. **Removing escaped characters**: Using `stripslashes()` to remove escaped quotes and backslashes
2. **Converting escape sequences**: Converting literal `\r\n`, `\n`, `\r` to actual newline characters
3. **Formatting for HTML**: Using `nl2br()` to convert newlines to `<br>` tags for proper HTML display
4. **Security**: Still using `htmlspecialchars()` to prevent XSS attacks

### Files Modified

1. **`Pages/view_quotation_standalone.php`**
   - Updated Notes section to properly format text
   - Updated Terms & Conditions section to properly format text
   - Added proper line spacing and formatting

2. **`Pages/quotations.php`**
   - Updated print view terms display
   - Updated single quotation view terms display
   - Both now use database terms if available, with proper formatting

### Code Changes

**Before:**
```php
<p style="white-space: pre-wrap;"><?= htmlspecialchars($quotation['terms']) ?></p>
```

**After:**
```php
<?php
// Process terms: convert escape sequences to proper formatting
$terms = $quotation['terms'];
// Remove escaped quotes and backslashes
$terms = stripslashes($terms);
// Convert literal \r\n to actual newlines
$terms = str_replace(['\\r\\n', '\\n', '\\r'], "\n", $terms);
// Convert actual newlines to <br> for HTML display
$terms = nl2br(htmlspecialchars($terms, ENT_QUOTES, 'UTF-8'));
echo $terms;
?>
```

### Result

Now the terms display correctly as:

```
Payment Terms:
- Advance: 80%
- After Delivery of Frames: 15%
- After Installation: 5%

General Conditions:
1. The company is not responsible for any design changes after this agreement is signed.
2. Orders will be delivered within 25 days after final measurements are confirmed.
3. Gaps up to 5mm will be sealed with silicone by the company; larger gaps are the client's responsibility.
4. Provision of electricity and scaffolding is the client's responsibility.
5. Quoted prices are valid for 10 days from the date of this quotation.
```

### Status

✅ **FIXED - Terms and conditions now display correctly with proper formatting!**

---

**Date**: 2025
**Version**: 1.0
