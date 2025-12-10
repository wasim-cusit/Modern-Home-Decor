# Modern Home Decor - Complete Project Documentation

## 📋 Table of Contents
1. [Project Overview](#project-overview)
2. [System Architecture](#system-architecture)
3. [Database Structure](#database-structure)
4. [Application Flow](#application-flow)
5. [Core Features](#core-features)
6. [File Structure](#file-structure)
7. [Detailed Component Explanation](#detailed-component-explanation)
8. [User Workflows](#user-workflows)
9. [Technical Stack](#technical-stack)

---

## 🎯 Project Overview

**Modern Home Decor** is a comprehensive **Windows & Doors Quotation Management System** designed for businesses that manufacture and sell windows and doors. The system helps manage:

- **Multi-company operations** (supporting multiple companies)
- **Client management** (per company)
- **Window/Door calculations** (8 different types)
- **Quotation generation** (professional PDF-ready documents)
- **Purchase management** (supplier management, purchase orders, ledger)
- **Expense tracking**
- **Material & Hardware inventory** (pricing management)
- **Comprehensive reporting** (quotations, invoices, expenses, materials, hardware, clients)

---

## 🏗️ System Architecture

### Architecture Pattern
- **MVC-like structure** (Model-View-Controller pattern)
- **Session-based authentication**
- **AJAX-powered dynamic content loading**
- **Single Page Application (SPA) approach** with routing via `index.php?page=`

### Technology Stack
- **Backend**: PHP 7.2+ (Procedural with some OOP)
- **Database**: MySQL/MariaDB
- **Frontend**: HTML5, CSS3, JavaScript (jQuery)
- **UI Framework**: Bootstrap 5.3
- **Icons**: Font Awesome 6.0
- **Server**: XAMPP (Apache + MySQL)

---

## 🗄️ Database Structure

### Core Tables

#### 1. **users**
- Stores system users (admin accounts)
- Fields: `id`, `username`, `password` (hashed), `created_at`

#### 2. **companies**
- Multi-company support
- Fields: `id`, `name`, `description`, `created_at`, `updated_at`

#### 3. **clients**
- Client information (linked to companies)
- Fields: `id`, `company_id`, `name`, `phone`, `address`, `created_at`, `updated_at`

#### 4. **materials**
- Material inventory with pricing (per company)
- Fields: `id`, `company_id`, `name`, `length`, `price_per_foot`, `bundle_quantity`, `bundle_price`, `created_at`

#### 5. **hardware**
- Hardware items with pricing (per company)
- Fields: `id`, `company_id`, `name`, `quantity`, `price`, `bundle_quantity`, `bundle_price`, `created_at`

#### 6. **quotations**
- Main quotation records
- Fields: `id`, `company_id`, `client_id`, `quotation_number` (unique), `date`, `total_amount`, `notes`, `terms`, `window_types`, `status`, `discount`, `created_at`, `updated_at`

#### 7. **quotation_items**
- Line items within quotations
- Fields: `id`, `quotation_id`, `description`, `unit`, `area`, `rate_per_sft`, `amount`, `quantity`, `height`, `width`, `window_type`, `created_at`, `updated_at`

#### 8. **window_calculation_details**
- Detailed calculation records for windows/doors
- Fields: `id`, `client_id`, `company_id`, `window_type`, `quotation_id`, `quotation_number`, `height`, `width`, `quantity`, `total_area`, `material_cost`, `hardware_cost`, `glass_cost`, `total_cost`, `created_at`, `updated_at`

#### 9. **calculation_records**
- Historical calculation data (JSON format)
- Fields: `id`, `client_id`, `company_id`, `window_type`, `height`, `width`, `quantity`, `total_area`, `total_cost`, `calculation_data` (JSON), `created_at`, `svg_data`

#### 10. **purchases**
- Purchase orders from suppliers
- Fields: `purchase_id`, `invoice_no` (unique), `supplier_id`, `purchase_date`, `total_amount`, `paid_amount`, `due_amount`, `created_at`

#### 11. **purchase_details**
- Line items in purchase orders
- Fields: `detail_id`, `purchase_id`, `product_name`, `quantity`, `unit_price`, `line_total`

#### 12. **suppliers**
- Supplier information
- Fields: `supplier_id`, `name`, `phone`, `address`, `email`, `created_at`

#### 13. **supplier_ledger**
- Financial ledger for suppliers
- Fields: `ledger_id`, `supplier_id`, `date`, `description`, `debit`, `credit`, `balance`, `related_purchase_id`, `created_at`

#### 14. **expenses**
- Company expenses
- Fields: `id`, `company_id`, `expense_date`, `description`, `total_amount`, `created_at`

#### 15. **expense_items**
- Expense line items
- Fields: `id`, `expense_id`, `item_name`, `amount`

---

## 🔄 Application Flow

### 1. **Authentication Flow**
```
User → login.php → Session Check → index.php (Dashboard)
```

**Process:**
- User enters credentials in `login.php`
- System verifies against `users` table
- Creates session: `$_SESSION['logged_in']`, `$_SESSION['user_id']`, `$_SESSION['username']`
- Redirects to `index.php` (dashboard)
- All pages check session via `index.php` (session check at top)

### 2. **Main Routing System**
```
index.php?page=<page_name>
```

**Routing Logic:**
- `index.php` acts as the main router
- Checks `$_GET['page']` parameter
- Includes appropriate PHP file based on page name
- Maintains consistent header/sidebar/footer across all pages

**Available Routes:**
- `page=welcome` → Dashboard
- `page=new_calculation` → Multi-product calculation interface
- `page=quotation` → View/Create quotations
- `page=report_quotation` → Quotation reports
- `page=purchase` → Purchase management
- `page=reports_*` → Various reports
- `page=settings_*` → Settings pages
- `page=2pslwindow`, `3pslwindow`, `fixwindow`, etc. → Window calculators

### 3. **Calculation Flow**

#### Step 1: Start New Calculation Session
```
User → New Calculation → Select Company → Select Product Type → Select Sub-Type → Select Client
```

#### Step 2: Calculator Interface
```
ajax_get_calculator.php → Loads appropriate calculator (2pslwindow.php, 3pslwindow.php, etc.)
```

#### Step 3: Calculate Costs
```
User enters dimensions → JavaScript calculates → Shows breakdown (materials, hardware, glass)
```

#### Step 4: Add to Quotation
```
"Add to Quotation" button → Stores in $_SESSION['quotation_items'] → Shows in quotation summary
```

#### Step 5: Save Quotation
```
Go to Quotation page → Review items → Save → Creates quotation record + items in database
```

### 4. **Quotation Generation Flow**
```
Session Items → Quotation Page → Client Selection → Item Review → Save → Database → Print/View
```

**Process:**
1. Items stored in `$_SESSION['quotation_items']`
2. User navigates to quotation page
3. Selects/creates client
4. Reviews all items
5. Can add manual items
6. Saves quotation → Creates:
   - Record in `quotations` table
   - Multiple records in `quotation_items` table
   - Updates `window_calculation_details` with quotation numbers
7. Clears session
8. Can print/view quotation

---

## 🎨 Core Features

### 1. **Dashboard** (`index.php?page=welcome`)
- **Statistics Cards:**
  - Total Quotations count
  - Companies count
  - Total Expenses (in PKR)
  - Total Clients count
- **Data Source:** `ajax_get_summary.php` (AJAX call)
- **Real-time Updates:** Statistics load on page load

### 2. **New Calculation** (`new_calculation.php`)
**Features:**
- **Multi-Product Support:** Can add multiple calculations to one quotation
- **Session Management:** Maintains calculation session
- **Client Search:** Searchable client dropdown
- **Dynamic Calculator Loading:** Loads appropriate calculator based on selection
- **Quotation Summary:** Shows running total and item count
- **Add/Remove Items:** Can add multiple calculations, remove items

**Workflow:**
1. Click "New Order Session" → Starts session
2. Select Company → Enables product type
3. Select Product Type (Window/Door) → Enables sub-type
4. Select Sub-Type (2PSL, 3PSL, Fixed, etc.) → Enables client selection
5. Select Client → Loads calculator via AJAX
6. Enter dimensions → Calculate → Add to Quotation
7. Repeat for multiple items
8. Go to Quotation → Review and save

### 3. **Window/Door Calculators**

#### Available Calculators:
1. **2PSL Window** (`2pslwindow.php`) - 2 Panel Sliding Window
2. **3PSL Window** (`3pslwindow.php`) - 3 Panel Sliding Window
3. **Fixed Window** (`fixwindow.php`) - Fixed (non-opening) Window
4. **Top Hung Window** (`hungwindow.php`) - Top-hung Opening Window
5. **Full Door** (`full_door.php`) - Full Panel Door
6. **Half Door** (`half_door.php`) - Half Panel Door
7. **Openable Door** (`openable_door.php`) - Openable Door
8. **Glass Door** (`glass_door.php`) - Glass Door

**Calculator Features:**
- **Input Fields:** Height, Width, Quantity
- **Automatic Calculations:**
  - Material costs (Frame, Sash, Beading, Panel, Steel)
  - Hardware costs (Screws, Hinges, Locks, etc.)
  - Glass costs (based on area)
  - Total cost
- **Price Sources:** Fetches from `materials` and `hardware` tables (company-specific)
- **Visual Display:** Shows breakdown with costs
- **Add to Quotation:** Button to add calculation to session

### 4. **Quotation Management** (`Pages/quotations.php`)

**Features:**
- **Client Selection:** Dropdown or create new client
- **Item Management:** 
  - Predefined items (Total Area, Glass Area, Installation, etc.)
  - Dynamic items from calculations
  - Manual item addition
- **Window Specifications Table:** Shows detailed window specs
- **Window Types Selection:** Visual selection of window types (for print)
- **Terms & Conditions:** Editable T&C section
- **Print Functionality:** Professional print layout
- **Save Quotation:** Saves to database with unique quotation number

**Quotation Number Format:** `QP-YYYYMMDDHHMMSS` (e.g., QP-20250720143025)

### 5. **Purchase Management** (`purchase.php`)

**Tabs:**
1. **Supplier Management:**
   - Add/Edit/Delete suppliers
   - View supplier list
   - AJAX-powered (`ajax/supplier_ajax.php`)

2. **Purchase Form:**
   - Create purchase orders
   - Select supplier
   - Add multiple items
   - Auto-generate invoice numbers
   - Calculate totals
   - Track paid/due amounts
   - AJAX-powered (`ajax/purchase_ajax.php`)

3. **Purchase Details:**
   - View all purchases
   - Search and filter
   - View purchase details
   - Edit/Delete purchases

4. **Supplier Ledger:**
   - Financial ledger per supplier
   - Shows debit, credit, balance
   - Linked to purchases
   - AJAX-powered (`ajax/ledger_ajax.php`)

**Invoice Number Format:** `INV-YYYY-XXX` (e.g., INV-2025-001)

### 6. **Reports**

#### a. **Quotation Report** (`Pages/view_quotation.php`)
- List all quotations
- Filter by company, date range, client name, quotation number
- Pagination support
- View individual quotations
- Delete quotations
- Print quotations

#### b. **Invoice Report** (`report_invoices.php`)
- Similar to quotation report
- Additional invoice-specific features

#### c. **Expense Report** (`reports_expenses.php`)
- View all expenses
- Filter by company, date range
- Total expense calculations

#### d. **Client Report** (`client_report.php`)
- List all clients
- Filter by company
- View client details
- View client's quotations

#### e. **Materials Report** (`reports_materials.php`)
- List all materials
- Filter by company
- View pricing information

#### f. **Hardware Report** (`reports_hardware.php`)
- List all hardware items
- Filter by company
- View pricing information

### 7. **Settings**

#### a. **Materials Management** (`Pages/settings_materials.php`)
- Add/Edit/Delete materials
- Set prices per foot
- Bundle pricing options
- Company-specific materials

#### b. **Hardware Management** (`Pages/settings_hardware.php`)
- Add/Edit/Delete hardware items
- Set unit prices
- Bundle pricing options
- Company-specific hardware

#### c. **Company Management** (`Pages/settings_companies.php`)
- Add/Edit/Delete companies
- Company descriptions
- Multi-company support

#### d. **Add Expense** (`add_expense.php`)
- Record company expenses
- Add multiple expense items
- Date tracking
- Total calculation

---

## 📁 File Structure

```
_invoice/
├── index.php                    # Main router & layout
├── login.php                    # Login page
├── logout.php                   # Logout handler
├── db.php                       # Database connection
│
├── new_calculation.php          # Multi-product calculation interface
├── select_window_type.php       # Window type selection (legacy)
│
├── Pages/
│   ├── quotations.php           # Quotation management
│   ├── view_quotation.php       # Quotation reports
│   ├── save_window_calculation.php  # Save calculation to DB
│   │
│   ├── 2pslwindow.php          # 2 Panel Sliding Window calculator
│   ├── 3pslwindow.php          # 3 Panel Sliding Window calculator
│   ├── fixwindow.php           # Fixed Window calculator
│   ├── hungwindow.php          # Top Hung Window calculator
│   ├── full_door.php           # Full Door calculator
│   ├── half_door.php           # Half Door calculator
│   ├── openable_door.php       # Openable Door calculator
│   ├── glass_door.php          # Glass Door calculator
│   │
│   ├── settings_materials.php  # Materials management
│   ├── settings_hardware.php   # Hardware management
│   ├── settings_companies.php  # Company management
│   ├── settings_add_company.php # Add company form
│   │
│   └── image/                  # Window/door type images
│
├── ajax/
│   ├── purchase_ajax.php       # Purchase AJAX handlers
│   ├── supplier_ajax.php       # Supplier AJAX handlers
│   └── ledger_ajax.php         # Ledger AJAX handlers
│
├── ajax_get_calculator.php     # Load calculator dynamically
├── ajax_get_clients.php        # Get clients for company
├── ajax_get_summary.php        # Dashboard statistics
├── ajax_add_client.php         # Add client via AJAX
├── ajax_set_client_session.php # Set client in session
│
├── purchase.php                # Purchase management page
├── clients.php                 # Client management (empty/legacy)
├── add_client.php              # Add client form
├── add_expense.php             # Add expense form
│
├── report_invoices.php         # Invoice reports
├── client_report.php           # Client reports
├── reports_expenses.php        # Expense reports
├── reports_materials.php       # Materials reports
├── reports_hardware.php        # Hardware reports
├── reports_views.php           # General reports view
├── worker_report.php           # Worker reports
│
├── set_selected_client.php     # Set client in session
├── set_selected_company.php    # Set company in session
├── change_password.php         # Change user password
│
├── includes/
│   ├── sidebar.php             # Sidebar navigation
│   ├── top_header.php          # Top header (if exists)
│   └── footer_scripts.php      # Footer scripts
│
├── js/
│   └── purchase.js             # Purchase page JavaScript
│
├── quotation.js                # Quotation JavaScript (legacy)
├── quotation_handler.php       # Quotation processing logic
│
└── logo/
    └── mod.jpg                 # Company logo
```

---

## 🔍 Detailed Component Explanation

### 1. **index.php** - Main Application Router

**Purpose:** Central routing and layout management

**Key Functions:**
- **Session Management:** Checks if user is logged in, redirects to login if not
- **Page Routing:** Uses `$_GET['page']` to determine which page to include
- **Layout Management:** Includes sidebar, header, and main content area
- **Dashboard Statistics:** Loads statistics via AJAX on dashboard page

**Routing Logic:**
```php
$page = $_GET['page'] ?? 'welcome';

if ($page === 'welcome') {
    // Dashboard
} elseif ($page === 'new_calculation') {
    include 'new_calculation.php';
} elseif ($page === 'quotation') {
    include 'Pages/quotations.php';
}
// ... more routes
```

### 2. **new_calculation.php** - Multi-Product Calculation Interface

**Purpose:** Central hub for creating multiple calculations and building quotations

**Key Features:**
- **Session-Based:** Uses `$_SESSION['quotation_items']` to store calculations
- **Dynamic Calculator Loading:** Loads calculators via AJAX based on selections
- **Client Search:** Searchable dropdown for client selection
- **Quotation Summary:** Real-time summary of added items
- **Multiple Calculations:** Can add multiple calculations to one quotation

**Session Variables:**
- `$_SESSION['calculation_started']` - Flag indicating session started
- `$_SESSION['current_order_id']` - Unique order ID
- `$_SESSION['quotation_items']` - Array of calculation items
- `$_SESSION['selected_client_id']` - Currently selected client
- `$_SESSION['selected_company_id']` - Currently selected company

**AJAX Endpoints:**
- `POST start_new_calculation` - Start new session
- `POST add_to_quotation` - Add calculation to quotation
- `POST remove_quotation_item` - Remove item from quotation
- `POST clear_quotation` - Clear all items
- `POST go_to_quotation` - Navigate to quotation page

### 3. **Window/Door Calculators** (e.g., `2pslwindow.php`)

**Purpose:** Calculate costs for specific window/door types

**Calculation Process:**
1. **Fetch Prices:** Gets material and hardware prices from database (company-specific)
2. **User Input:** Height, Width, Quantity
3. **Calculate Materials:**
   - Frame length = (height + width) × 2 × quantity
   - Sash length = (height + width) × 2 × quantity (for sliding windows)
   - Beading length = calculated based on window type
   - Panel length = calculated based on dimensions
   - Steel quantity = calculated based on dimensions
4. **Calculate Hardware:**
   - Fixed quantities per window type (screws, hinges, locks, etc.)
   - Multiplied by quantity
5. **Calculate Glass:**
   - Glass area = (height × width) × quantity
   - Glass cost = area × glass_price_per_sqft
6. **Total Cost:** Sum of materials + hardware + glass

**Output:**
- Detailed breakdown table
- Total cost
- "Add to Quotation" button

### 4. **Pages/quotations.php** - Quotation Management

**Purpose:** Create, view, and manage quotations

**Features:**
- **Client Management:** Select existing or create new client
- **Item Management:**
  - Predefined items (Total Area, Glass Area, Installation, Transportation, Quantity)
  - Dynamic items from session calculations
  - Manual item addition
- **Window Specifications:** Table showing all window details
- **Window Types Selection:** Visual selection for print display
- **Terms & Conditions:** Editable T&C section
- **Print Functionality:** Professional print layout with company logo
- **Save to Database:** Creates quotation and items records

**Save Process:**
1. Validates client selection
2. Generates unique quotation number
3. Creates quotation record
4. Creates quotation_items records
5. Updates window_calculation_details with quotation numbers
6. Clears session
7. Redirects to new calculation page

### 5. **Purchase Management System**

**Components:**
- **purchase.php:** Main interface with tabs
- **ajax/purchase_ajax.php:** Purchase CRUD operations
- **ajax/supplier_ajax.php:** Supplier CRUD operations
- **ajax/ledger_ajax.php:** Ledger operations
- **js/purchase.js:** Frontend JavaScript

**Features:**
- **Supplier Management:** Full CRUD for suppliers
- **Purchase Orders:** Create with multiple items
- **Invoice Generation:** Auto-generated invoice numbers
- **Payment Tracking:** Paid/Due amounts
- **Ledger System:** Automatic ledger entries on purchase creation
- **Balance Calculation:** Running balance per supplier

### 6. **Session Management**

**Key Session Variables:**
- `$_SESSION['logged_in']` - Authentication status
- `$_SESSION['user_id']` - Current user ID
- `$_SESSION['username']` - Current username
- `$_SESSION['selected_company_id']` - Selected company
- `$_SESSION['selected_client_id']` - Selected client
- `$_SESSION['quotation_items']` - Calculation items array
- `$_SESSION['calculation_started']` - Calculation session flag
- `$_SESSION['current_order_id']` - Current order ID

**Session Lifecycle:**
1. User logs in → Session created
2. User selects company → Stored in session
3. User selects client → Stored in session
4. User adds calculations → Stored in `quotation_items` array
5. User saves quotation → Session cleared
6. User logs out → Session destroyed

---

## 👤 User Workflows

### Workflow 1: Create a New Quotation

1. **Login** → Dashboard
2. **Navigate** → "New Calculation"
3. **Start Session** → Click "New Order Session"
4. **Select Company** → Choose from dropdown
5. **Select Product Type** → Window or Door
6. **Select Sub-Type** → 2PSL, 3PSL, Fixed, etc.
7. **Select Client** → Search and select or create new
8. **Enter Dimensions** → Height, Width, Quantity
9. **Calculate** → Review breakdown
10. **Add to Quotation** → Item added to session
11. **Repeat** → Add more calculations (optional)
12. **Go to Quotation** → Review all items
13. **Select Client** → If not already selected
14. **Review Items** → Check all calculations
15. **Add Manual Items** → If needed (optional)
16. **Review Terms** → Edit if needed
17. **Save Quotation** → Creates quotation in database
18. **Print** → Generate PDF-ready quotation

### Workflow 2: Manage Purchases

1. **Navigate** → "Purchase"
2. **Supplier Management Tab:**
   - Add new supplier
   - Edit existing supplier
   - Delete supplier
3. **Purchase Form Tab:**
   - Select supplier
   - Add purchase items
   - Enter quantities and prices
   - Set paid amount
   - Save purchase
   - Auto-creates ledger entry
4. **Purchase Details Tab:**
   - View all purchases
   - Search/filter purchases
   - View purchase details
   - Edit/Delete purchases
5. **Supplier Ledger Tab:**
   - View supplier balances
   - View transaction history
   - Track payments

### Workflow 3: View Reports

1. **Navigate** → "Reports" → Select report type
2. **Apply Filters:**
   - Company filter
   - Date range
   - Search terms
3. **View Results:**
   - Paginated list
   - Detailed information
4. **Actions:**
   - View details
   - Print
   - Delete (if applicable)

### Workflow 4: Manage Settings

1. **Navigate** → "Settings" → Select setting type
2. **Materials/Hardware:**
   - Add new items
   - Set prices
   - Edit existing items
   - Delete items
3. **Companies:**
   - Add new company
   - Edit company details
   - Delete company
4. **Expenses:**
   - Add expense
   - Add expense items
   - Save expense

---

## 🛠️ Technical Stack

### Backend
- **PHP 7.2+** (Procedural with some OOP)
- **MySQLi** for database operations
- **Session Management** for authentication and state
- **AJAX** for dynamic content loading

### Frontend
- **HTML5** - Structure
- **CSS3** - Styling (Custom + Bootstrap)
- **JavaScript (jQuery)** - Interactivity
- **Bootstrap 5.3** - UI Framework
- **Font Awesome 6.0** - Icons

### Database
- **MySQL/MariaDB**
- **InnoDB** engine
- **UTF8MB4** character set

### Server
- **XAMPP** (Apache + MySQL)
- **Local Development** environment

---

## 🔐 Security Features

1. **Session-Based Authentication:**
   - All pages check `$_SESSION['logged_in']`
   - Redirects to login if not authenticated

2. **Password Hashing:**
   - Uses `password_verify()` for password checking
   - Passwords stored as hashes in database

3. **SQL Injection Prevention:**
   - Uses prepared statements (`$stmt->prepare()`)
   - Parameter binding (`bind_param()`)

4. **Input Validation:**
   - Type casting for numeric inputs
   - `htmlspecialchars()` for output
   - Input sanitization

5. **Access Control:**
   - Company-based data isolation
   - Client-company relationship validation

---

## 📊 Data Flow Diagrams

### Calculation to Quotation Flow
```
User Input (Dimensions)
    ↓
Calculator (JavaScript)
    ↓
Calculate Costs (Materials + Hardware + Glass)
    ↓
Add to Session ($_SESSION['quotation_items'])
    ↓
Quotation Page (Review Items)
    ↓
Save to Database (quotations + quotation_items)
    ↓
Clear Session
    ↓
Print/View Quotation
```

### Purchase Flow
```
Create Purchase Order
    ↓
Add Items (Multiple)
    ↓
Calculate Totals
    ↓
Set Paid Amount
    ↓
Save Purchase (purchases + purchase_details)
    ↓
Create Ledger Entry (supplier_ledger)
    ↓
Update Supplier Balance
```

---

## 🎯 Key Business Logic

### 1. **Multi-Company Support**
- All data is company-specific
- Clients belong to companies
- Materials/Hardware are company-specific
- Quotations are company-specific
- Reports can filter by company

### 2. **Calculation Logic**
- Each window/door type has specific formulas
- Material costs based on linear feet
- Hardware costs based on fixed quantities
- Glass costs based on square feet
- All prices fetched from database (company-specific)

### 3. **Quotation Numbering**
- Format: `QP-YYYYMMDDHHMMSS`
- Unique per quotation
- Auto-generated on save

### 4. **Invoice Numbering**
- Format: `INV-YYYY-XXX`
- Year-based sequential numbering
- Auto-increments per year

### 5. **Ledger System**
- Automatic entry on purchase creation
- Debit = Purchase amount
- Credit = Payment amount
- Balance = Running balance
- Linked to purchase via `related_purchase_id`

---

## 🚀 Future Enhancement Suggestions

1. **PDF Generation:** Direct PDF export for quotations
2. **Email Integration:** Send quotations via email
3. **Inventory Management:** Track material/hardware stock levels
4. **User Roles:** Different permission levels
5. **Audit Logs:** Track all changes
6. **API Integration:** RESTful API for mobile apps
7. **Advanced Reporting:** Charts and graphs
8. **Multi-currency Support:** Support different currencies
9. **Tax Calculations:** GST/VAT calculations
10. **Backup System:** Automated database backups

---

## 📝 Notes

- The system uses session-based state management extensively
- AJAX is used for dynamic content loading without page refresh
- All database operations use prepared statements for security
- The system supports multiple companies with data isolation
- Window/door calculations are specific to each type with unique formulas
- The quotation system allows multiple calculations to be combined into one quotation
- Print functionality uses CSS media queries for print styling

---

## 🔧 Configuration

### Database Configuration (`db.php`)
```php
$host = "localhost";
$user = "root";
$password = "";
$dbname = "invoice";
```

### Session Configuration
- Session lifetime: Default PHP session settings
- Session storage: File-based (default)

### File Permissions
- Ensure `log.txt` is writable (if logging enabled)
- Ensure upload directories are writable (if file uploads added)

---

## 📞 Support & Maintenance

### Common Issues:
1. **Session not persisting:** Check PHP session configuration
2. **Database connection errors:** Verify `db.php` credentials
3. **AJAX not working:** Check browser console for errors
4. **Calculations incorrect:** Verify material/hardware prices in database

### Debugging:
- Enable error reporting: `error_reporting(E_ALL); ini_set('display_errors', 1);`
- Check browser console for JavaScript errors
- Check PHP error logs
- Use `var_dump()` or `print_r()` for debugging

---

**Document Version:** 1.0  
**Last Updated:** 2025  
**Project:** Modern Home Decor - Windows & Doors Quotation System
