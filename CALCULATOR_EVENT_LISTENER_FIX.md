# Calculator Event Listener Duplication Fix

## ✅ Issue Fixed!

### Problem
When changing calculator types (e.g., from 2PSL to 3PSL), clicking "Add New" button would add multiple calculation sets instead of one. Each time you changed calculator types, the number of sets added would increase (1, then 2, then 3, etc.).

**Root Cause:**
- Each calculator file (2pslwindow.php, 3pslwindow.php, etc.) attaches event listeners to `document`
- When calculator type changes, new calculator HTML is loaded via AJAX
- New calculator's JavaScript runs and attaches new event listeners
- Old event listeners from previous calculators are NOT removed
- Result: Multiple listeners fire on single click

### Solution

Implemented proper event listener cleanup using global scope:

1. **Global Handler Storage** (`window.calculatorButtonHandler`):
   - Store event handler in global scope so it can be accessed across calculator loads
   - Allows proper cleanup before adding new listeners

2. **Cleanup Before Initialization**:
   - Always remove existing handler before attaching new one
   - Prevents duplicate listeners

3. **Event Propagation Control**:
   - Added `e.stopImmediatePropagation()` to prevent multiple handlers from firing
   - Added `e.calculatorHandled` flag to prevent duplicate processing

4. **Calculator Container Scoping**:
   - Handler only processes clicks within current calculator container
   - Uses `#calculatorDisplayArea .calculator-container` selector

### Changes Made

**File: `new_calculation.php`**
- Added cleanup of `window.calculatorButtonHandler` before loading new calculator
- Ensures old listeners are removed before new calculator loads

**All Calculator Files** (8 files):
- `Pages/2pslwindow.php`
- `Pages/3pslwindow.php`
- `Pages/fixwindow.php`
- `Pages/hungwindow.php`
- `Pages/full_door.php`
- `Pages/half_door.php`
- `Pages/openable_door.php`
- `Pages/glass_door.php`

**Changes in each:**
1. **`initializeEventListeners()` function**:
   - Clean up `window.calculatorButtonHandler` before adding new listener
   - Store handler in `window.calculatorButtonHandler` for cleanup

2. **`handleButtonClicks()` function**:
   - Check for `e.calculatorHandled` flag to prevent duplicate processing
   - Add `e.stopImmediatePropagation()` to stop event bubbling
   - Use scoped selector for calculator container

### Code Pattern

**Before:**
```javascript
if (documentClickListenerBound) {
  document.removeEventListener('click', handleButtonClicks);
  documentClickListenerBound = false;
}
document.addEventListener('click', handleButtonClicks);
documentClickListenerBound = true;
```

**After:**
```javascript
// Clean up any existing listeners first
if (window.calculatorButtonHandler) {
  document.removeEventListener('click', window.calculatorButtonHandler);
  delete window.calculatorButtonHandler;
}

// Store handler in global scope for cleanup
window.calculatorButtonHandler = handleButtonClicks;
document.addEventListener('click', window.calculatorButtonHandler);
```

**In handleButtonClicks:**
```javascript
// Prevent multiple handlers from firing
if (e.calculatorHandled) {
  return;
}
e.calculatorHandled = true;

// ... handle click ...
e.stopImmediatePropagation();
```

### Status

✅ **FIXED - "Add New" button now works correctly!**

- ✅ Event listeners properly cleaned up when calculator changes
- ✅ Only one calculation set added per click
- ✅ Works correctly when switching between calculator types
- ✅ No duplicate event listeners
- ✅ Proper event propagation control

---

**Date**: 2025
**Version**: 1.0
