# How to Run Calculation Tests

## Quick Start

1. **Open your web browser**
2. **Navigate to:**
   ```
   http://localhost/_invoice/test_all_calculations.php
   ```

3. **View the results:**
   - The page will display all test results
   - Green = PASS ✅
   - Red = FAIL ❌
   - Yellow = WARNING ⚠️

## What You'll See

### Summary Cards
- Total number of tests
- Number of passed tests
- Number of failed tests
- Number of warnings

### Test Results
Each test shows:
- Test name
- Status (PASS/FAIL/WARNING)
- Message explaining the result
- Any relevant data
- Timestamp

### Filter Options
Use the buttons to filter:
- **All Tests** - Show everything
- **Passed** - Show only passing tests
- **Failed** - Show only failed tests
- **Warnings** - Show only warnings

## Expected Results

### ✅ Should PASS:
- Database Connection
- All required tables exist
- All calculator files exist
- Database schema columns
- Session management

### ⚠️ May Show WARNINGS:
- No quotations in database (if new installation)
- No calculations in database (if new installation)
- Missing materials/hardware data (if not set up yet)
- Window types field empty (if old data)

### ❌ Should NOT FAIL:
- Database connection
- Required tables
- Calculator files
- Database schema

## Troubleshooting

### If you see "Database connection failed":
1. Check that XAMPP MySQL is running
2. Verify database name in `db.php` is correct
3. Check database credentials in `db.php`

### If calculator files are missing:
1. Verify all calculator files exist in `Pages/` directory
2. Check file names match exactly

### If tables are missing:
1. Run database setup scripts
2. Check database name is correct
3. Verify you have the right database selected

## After Running Tests

1. **Review Failed Tests:**
   - Fix any critical issues immediately
   - Check error messages for guidance

2. **Review Warnings:**
   - Address data inconsistencies
   - Add missing materials/hardware if needed
   - Update old quotations if necessary

3. **Manual Testing:**
   - Test each calculator in the browser
   - Create a test quotation
   - Verify data displays correctly
   - Test print functionality

## Test Coverage

The test file checks:
- ✅ Database structure and connectivity
- ✅ File existence
- ✅ Data integrity
- ✅ Calculation accuracy
- ✅ Data relationships
- ✅ Session management

**Note:** Manual testing is still required for:
- UI functionality
- User interactions
- Real-time browser calculations
- Print formatting

## Next Steps

After reviewing test results:
1. Fix any FAILED tests
2. Address WARNINGS as needed
3. Manually test each calculator
4. Create test quotations
5. Verify data display in views
