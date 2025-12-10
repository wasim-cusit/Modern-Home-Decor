# Detailed Calculation Breakdown Feature

## ✅ Feature Added!

### Request
Add detailed calculation breakdowns to the quotation view page (`view_quotation_standalone.php`) showing all calculation details in collapsible sections, matching the format from the calculators.

### Solution

Implemented comprehensive detailed calculation breakdowns with collapsible sections for each calculation:

1. **Collapsible Cards**:
   - Each calculation displayed in its own collapsible card
   - Header shows window type, number, and total cost
   - Click to expand/collapse detailed breakdown
   - Smooth animations and visual feedback

2. **Detailed Sections**:
   - **Window Details**: Quantity, Height, Width, Total Area
   - **Main Materials**: Frame, Sash, Net Sash, Beading, Interlock (with lengths and costs)
   - **Material Requirements**: Steel, Net, Net Rubber, Burshi (with quantities and costs)
   - **Hardware Items**: All 13 hardware items (Locks, Dummy, Boofer, Stopper, Double Wheel, Net Wheel, Sada Screw, Fitting Screw, Self Screw, Rawal Plug, Silicon White, Hole Caps, Water Caps)
   - **Glass**: Glass type and area with cost
   - **Cost Summary**: Total Materials Cost, Total Hardware Cost, Glass Cost, Grand Total

3. **Data Source**:
   - Fetches all detailed fields from `window_calculation_details` table
   - Displays only items with quantity > 0 or cost > 0
   - Proper formatting for all numeric values

### Changes Made

**File: `Pages/view_quotation_standalone.php`**

1. **Enhanced Calculation Display** (lines 581-759):
   - Replaced simple calculation cards with detailed collapsible cards
   - Added comprehensive breakdown sections
   - Proper formatting for all materials and hardware items

2. **Added CSS Styles** (lines 233-380):
   - `.detailed-calculation-card`: Card container styling
   - `.calculation-header-collapsible`: Clickable header with hover effects
   - `.calculation-content-collapsible`: Collapsible content area
   - `.calc-section`: Section styling for each breakdown category
   - `.calc-materials-list`: Material and hardware item lists
   - `.calc-summary-section`: Cost summary styling
   - Responsive design for mobile devices

3. **Added JavaScript Function** (lines 855-867):
   - `toggleCalculation()`: Toggles expand/collapse of calculation details
   - Smooth icon rotation animation
   - Proper state management

4. **Print Styles** (lines 459-484):
   - All calculation details expanded in print mode
   - Proper page breaks
   - Clean formatting for printing

### Display Format

Each calculation shows:

**Header (Collapsible)**:
- Window Type #Number (e.g., "2PSL Window #1")
- Total Cost badge
- Chevron icon (rotates when expanded)

**Content (When Expanded)**:
- **Window Details**: Quantity, Height, Width, Total Area
- **Main Materials**: Frame, Sash, Net Sash, Beading, Interlock (lengths + costs)
- **Material Requirements**: Steel, Net, Net Rubber, Burshi (quantities + costs)
- **Hardware Items**: All hardware with quantities and costs
- **Glass**: Type, area, and cost
- **Cost Summary**: Breakdown and grand total

### Features

✅ **Collapsible Sections** - Click header to expand/collapse
✅ **Complete Breakdown** - All calculation details displayed
✅ **Proper Formatting** - Matches calculator output format
✅ **Data Accuracy** - Uses database values directly
✅ **Print Support** - All details expanded in print mode
✅ **Responsive Design** - Works on all screen sizes
✅ **Visual Feedback** - Hover effects and animations

### Status

✅ **COMPLETE - Detailed calculation breakdowns now available!**

- ✅ Collapsible cards for each calculation
- ✅ Complete material breakdown
- ✅ All hardware items displayed
- ✅ Cost summary with grand total
- ✅ Proper formatting and styling
- ✅ Print-friendly layout
- ✅ Smooth animations

---

**Date**: 2025
**Version**: 1.0
